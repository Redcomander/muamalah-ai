<?php

namespace App\Modules\Assessment;

use App\Modules\Academic\Course;
use App\Modules\Academic\CourseLesson;
use App\Modules\Adaptive\BayesianKnowledgeTracing;
use App\Modules\Adaptive\MasteryEvidenceLedger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Ramsey\Uuid\Uuid;

final class CourseQuizController
{
    public function show(Request $request, string $course, string $lesson): JsonResponse
    {
        [$record, $quiz] = $this->resolveQuiz($request, $course, $lesson);
        $unlocked = $record->completions()->where('user_id', $request->user()->getAuthIdentifier())->exists();
        $saved = $unlocked && $request->routeIs('course-competency.show')
            ? CourseQuizAttempt::query()->where([
                'course_lesson_id' => $record->id,
                'user_id' => $request->user()->getAuthIdentifier(),
                'revision' => $quiz['revision'],
            ])->first()?->result
            : null;

        return response()->json(['data' => [
            'revision' => $quiz['revision'],
            'unlocked' => $unlocked,
            'questions' => $unlocked && $saved === null ? array_map(
                fn (array $question) => Arr::only($question, ['prompt', 'choices']),
                $quiz['questions'],
            ) : [],
            ...($request->routeIs('course-competency.show') ? ['completedResult' => $saved] : []),
        ]]);
    }

    public function store(Request $request, string $course, string $lesson, MasteryEvidenceLedger $ledger): JsonResponse
    {
        return DB::transaction(function () use ($request, $course, $lesson, $ledger): JsonResponse {
            [$record, $quiz] = $this->resolveQuiz($request, $course, $lesson, lock: true);
            $userId = $request->user()->getAuthIdentifier();

            if (! $record->completions()->where('user_id', $userId)->exists()) {
                return response()->json(['message' => 'Tandai bacaan selesai sebelum memulai latihan.'], 409);
            }

            $rules = [
                'submissionId' => ['required', 'uuid'],
                'revision' => ['required', 'string', 'max:80'],
                'answers' => ['required', 'array'],
            ];
            $input = $request->validate($rules);
            $identity = [
                'course_lesson_id' => $record->id,
                'user_id' => $userId,
                'submission_id' => strtolower($input['submissionId']),
            ];
            $existing = CourseQuizAttempt::query()->where($identity)->first();
            $isCheck = $request->routeIs('course-competency.*');

            if ($existing) {
                if (isset($existing->result['masteryEvidence']) !== $isCheck) {
                    return response()->json(['message' => 'ID pengiriman sudah digunakan.'], 409);
                }
                return $this->respond($existing, $input);
            }

            if ($input['revision'] !== $quiz['revision']) {
                return response()->json(['message' => 'Latihan telah diperbarui. Muat ulang soal.'], 409);
            }

            if ($isCheck && CourseQuizAttempt::query()->where([
                'course_lesson_id' => $record->id, 'user_id' => $userId, 'revision' => $quiz['revision'],
            ])->exists()) {
                return response()->json(['message' => 'Cek kompetensi untuk versi ini sudah selesai.'], 409);
            }

            $keys = array_keys($quiz['questions']);
            $rules['answers'][] = 'array:'.implode(',', $keys);
            foreach ($quiz['questions'] as $key => $question) {
                $rules['answers.'.$key] = ['required', Rule::in(array_keys($question['choices']))];
            }
            $input = $request->validate($rules);

            $feedback = [];
            $score = 0;
            foreach ($quiz['questions'] as $key => $question) {
                $correct = $input['answers'][$key] === $question['correct'];
                $score += (int) $correct;
                $feedback[$key] = ['correct' => $correct, 'explanation' => $question['explanation']];
            }

            $attempt = CourseQuizAttempt::query()->firstOrCreate($identity, [
                'revision' => $input['revision'],
                'answers' => $input['answers'],
                'result' => ['score' => $score, 'total' => count($keys), 'feedback' => $feedback],
            ]);

            if ($isCheck && $attempt->wasRecentlyCreated) {
                $result = $attempt->result;
                $result['masteryEvidence'] = [];
                foreach ($quiz['questions'] as $key => $question) {
                    $event = $ledger->record(
                        $record->course_id, $userId, $question['competency'],
                        Uuid::uuid5(Uuid::NAMESPACE_URL, "muamalah:course-quiz:{$attempt->id}:{$key}")->toString(),
                        $quiz['revision'], $key, $feedback[$key]['correct'],
                    );
                    $result['masteryEvidence'][$key] = [
                        'competency' => $event->competency,
                        'competencyLabel' => $question['competency_label'],
                        'parameterVersion' => $event->parameter_version,
                        'estimate' => (float) $event->next_prior,
                        'band' => BayesianKnowledgeTracing::starterBand((float) $event->next_prior),
                    ];
                }
                $attempt->update(['result' => $result]);
            }

            return $this->respond($attempt, $input);
        }, attempts: 3);
    }

    private function resolveQuiz(Request $request, string $course, string $lesson, bool $lock = false): array
    {
        $membership = Course::forMember($request->user())->wherePivot('role', Course::STUDENT)
            ->where('courses.slug', $course);
        if ($lock) {
            $membership->lockForUpdate();
        }

        /** @var CourseLesson $record */
        $record = $membership->firstOrFail()->lessons()->published()->where('slug', $lesson)->firstOrFail();
        $catalog = $request->routeIs('course-competency.*') ? 'course_competency_checks' : 'course_quizzes';
        $quiz = config($catalog)[$course][$lesson] ?? null;
        abort_unless($quiz, 404);

        $focus = $request->query('focus');
        if ($catalog === 'course_quizzes' && $focus !== null) {
            abort_unless(is_string($focus) && $focus !== '', 404);
            $quiz['questions'] = array_filter($quiz['questions'],
                fn (array $question) => ($question['competency'] ?? null) === $focus);
            abort_if($quiz['questions'] === [], 404);
            $quiz['revision'] = CourseQuizAttempt::focusedRevision($quiz['revision'], $focus);
        }

        return [$record, $quiz];
    }

    private function respond(CourseQuizAttempt $attempt, array $input): JsonResponse
    {
        $expected = $attempt->answers;
        $actual = $input['answers'];
        ksort($expected);
        ksort($actual);
        if ($attempt->revision !== $input['revision'] || $expected !== $actual) {
            return response()->json(['message' => 'Pengiriman ini sudah digunakan untuk jawaban lain.'], 409);
        }

        return response()->json(['data' => $attempt->result], $attempt->wasRecentlyCreated ? 201 : 200);
    }
}
