<?php

namespace App\Modules\Adaptive;

use App\Modules\Academic\Course;
use App\Modules\Academic\CourseLesson;
use App\Modules\Assessment\CourseQuizAttempt;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class CoursePathController
{
    public function __invoke(Request $request, string $course): JsonResponse
    {
        $student = $request->user();
        $memberCourse = Course::forMember($student)->where('courses.slug', $course)
            ->wherePivot('role', Course::STUDENT)->firstOrFail();

        $lessons = $memberCourse->lessons()->published()
            ->withExists(['completions as completed' => fn ($query) => $query->where('user_id', $student->id)])
            ->orderBy('position')->orderBy('id')->get();
        $checks = config('course_competency_checks')[$course] ?? [];
        $practice = config('course_quizzes')[$course] ?? [];
        $attempts = CourseQuizAttempt::query()
            ->where('user_id', $student->id)
            ->whereIn('course_lesson_id', $lessons->modelKeys())
            ->whereIn('revision', array_column($checks, 'revision'))
            ->get()->groupBy('course_lesson_id');

        $review = null;
        $reinforced = null;
        foreach ($lessons as $lesson) {
            if (! $lesson->completed) {
                return $this->result($lesson, 'read_lesson', 'reading_incomplete');
            }

            $revision = $checks[$lesson->slug]['revision'] ?? null;
            if ($revision === null) {
                continue;
            }

            $attempt = $attempts->get($lesson->id)?->firstWhere('revision', $revision);
            $evidence = $attempt?->result['masteryEvidence'] ?? [];
            if ($evidence === []) {
                return $this->result($lesson, 'take_competency_check', 'not_assessed');
            }

            $foundation = collect($evidence)->where('band', 'foundation')->sortBy([
                ['estimate', 'asc'], ['competency', 'asc'],
            ]);
            $quiz = $practice[$lesson->slug] ?? null;
            $mapped = array_column($quiz['questions'] ?? [], 'competency');
            foreach ($foundation as $item) {
                $hasFocusedPractice = in_array($item['competency'], $mapped, true);
                if ($hasFocusedPractice) {
                    $focusRevision = CourseQuizAttempt::focusedRevision($quiz['revision'], $item['competency']);
                    $passed = CourseQuizAttempt::query()->where('course_lesson_id', $lesson->id)
                        ->where('user_id', $student->id)->where('revision', $focusRevision)
                        ->where('id', '>', $attempt->id)->lazyById()->contains(
                            fn (CourseQuizAttempt $practiceAttempt) =>
                                $practiceAttempt->result['score'] === $practiceAttempt->result['total'],
                        );
                    if ($passed) {
                        $reinforced ??= $lesson;
                        continue;
                    }
                }
                return $this->result(
                    $lesson, $hasFocusedPractice ? 'practice' : 'read_lesson',
                    'provisional_foundation', $this->evidence($item, $revision),
                );
            }

            $review = $lesson;
        }

        if ($reinforced) {
            return $this->result($reinforced, 'review_result', 'focused_practice_completed');
        }

        return $review
            ? $this->result($review, 'review_result', 'available_checks_completed')
            : response()->json(['data' => ['recommendation' => null]])->header('Cache-Control', 'private, no-store');
    }

    private function evidence(array $item, string $revision): array
    {
        return [
            'competency' => $item['competency'],
            'competencyLabel' => $item['competencyLabel'] ?? $item['competency'],
            'band' => $item['band'],
            'assessmentRevision' => $revision,
            'parameterVersion' => $item['parameterVersion'],
        ];
    }

    private function result(CourseLesson $lesson, string $action, string $reason, ?array $evidence = null): JsonResponse
    {
        return response()->json(['data' => ['recommendation' => [
            'action' => $action,
            'reason' => $reason,
            'lesson' => ['slug' => $lesson->slug, 'title' => $lesson->title],
            'evidence' => $evidence,
        ]]])->header('Cache-Control', 'private, no-store');
    }
}
