<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Academic\Course;
use Database\Seeders\StarterCourseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class CourseQuizTest extends TestCase
{
    use RefreshDatabase;

    public function test_quiz_is_course_scoped_gated_scored_and_replay_safe(): void
    {
        $this->seed(StarterCourseSeeder::class);
        $course = Course::sole();
        $student = User::factory()->create();
        $peer = User::factory()->create();
        $lecturer = User::factory()->create();
        $course->members()->attach($student, ['role' => Course::STUDENT]);
        $course->members()->attach($peer, ['role' => Course::STUDENT]);
        $course->members()->attach($lecturer, ['role' => Course::LECTURER]);
        $lesson = '/api/v1/courses/dasar-fiqh-muamalah/lessons/mengenali-unsur-akad';
        $quiz = "$lesson/quiz";
        $payload = [
            'submissionId' => (string) Str::uuid(),
            'revision' => 'unsur-akad-v1',
            'answers' => ['ketentuan' => 'C', 'klarifikasi' => 'B'],
        ];

        $this->getJson($quiz)->assertUnauthorized();
        $this->actingAs($student, 'web');
        $this->getJson($lesson)->assertOk()->assertJsonPath('data.quizAvailable', true)
            ->assertJsonPath('data.completed', false);
        $this->getJson($quiz)->assertOk()->assertJsonPath('data.unlocked', false)->assertJsonCount(0, 'data.questions');
        $this->postJson($quiz, $payload)->assertConflict();
        $this->putJson("$lesson/completion")->assertOk();
        $this->getJson($quiz)->assertJsonPath('data.unlocked', true)->assertJsonCount(2, 'data.questions')
            ->assertJsonMissingPath('data.questions.ketentuan.correct')
            ->assertJsonMissingPath('data.questions.ketentuan.explanation');
        $this->postJson($quiz, [...$payload, 'revision' => 'obsolete'])->assertConflict();
        $this->postJson($quiz, [...$payload, 'answers' => ['ketentuan' => 'C']])->assertUnprocessable();
        $this->postJson($quiz, [...$payload, 'answers' => [...$payload['answers'], 'extra' => 'A']])->assertUnprocessable();
        $result = $this->postJson($quiz, [...$payload, 'score' => 2])->assertCreated()
            ->assertJsonPath('data.score', 1)->assertJsonPath('data.total', 2)
            ->assertJsonPath('data.feedback.ketentuan.correct', true)
            ->assertJsonPath('data.feedback.klarifikasi.correct', false);
        $this->postJson($quiz, [...$payload, 'answers' => array_reverse($payload['answers'], true)])
            ->assertOk()->assertExactJson($result->json());
        $this->postJson($quiz, [...$payload, 'answers' => ['ketentuan' => 'C', 'klarifikasi' => 'A']])->assertConflict();
        $this->assertDatabaseCount('course_quiz_attempts', 1);
        $this->assertDatabaseCount('mastery_events', 0);

        auth()->forgetGuards();
        $this->actingAs($peer, 'web');
        $this->getJson($quiz)->assertJsonPath('data.unlocked', false);
        $this->postJson($quiz, $payload)->assertConflict();

        auth()->forgetGuards();
        $this->actingAs($lecturer, 'web');
        $this->getJson($lesson)->assertOk()->assertJsonPath('data.quizAvailable', false)
            ->assertJsonPath('data.competencyCheckAvailable', false);
        $this->getJson($quiz)->assertNotFound();
        $this->postJson($quiz, $payload)->assertNotFound();

        auth()->forgetGuards();
        $this->actingAs(User::factory()->create(), 'web');
        $this->getJson($quiz)->assertNotFound();
        $this->postJson($quiz, $payload)->assertNotFound();
    }

    public function test_competency_check_records_evidence_once_and_only_for_its_student(): void
    {
        $this->seed(StarterCourseSeeder::class);
        $course = Course::sole();
        $student = User::factory()->create();
        $peer = User::factory()->create();
        $course->members()->attach($student, ['role' => Course::STUDENT]);
        $course->members()->attach($peer, ['role' => Course::STUDENT]);
        $lesson = '/api/v1/courses/dasar-fiqh-muamalah/lessons/mengenali-unsur-akad';
        $check = "$lesson/competency-check";
        $path = '/api/v1/courses/dasar-fiqh-muamalah/path';
        $payload = [
            'submissionId' => (string) Str::uuid(),
            'revision' => 'competency-unsur-akad-v1',
            'answers' => ['ketentuan' => 'B', 'klarifikasi' => 'A'],
        ];

        $this->getJson($check)->assertUnauthorized();
        $this->getJson($path)->assertUnauthorized();
        $curriculum = '/api/v1/courses/dasar-fiqh-muamalah/curriculum';
        $this->getJson($curriculum)->assertUnauthorized();
        $this->actingAs($student, 'web');
        $outline = $this->getJson($curriculum)->assertOk()
            ->assertJsonCount(4, 'data.units')
            ->assertJsonPath('data.units.0.modules.0.title', 'Hak dan Pembagiannya')
            ->assertJsonPath('data.units.0.modules.2.publishedLessonSlugs.0', 'mengenali-unsur-akad');
        $modules = collect($outline->json('data.units'))->pluck('modules')->collapse();
        $this->assertSame(array_map(fn ($n) => sprintf('FM-%02d', $n), range(1, 12)), $modules->pluck('id')->all());
        $this->assertSame(['draft'], $modules->pluck('publicationStatus')->unique()->values()->all());
        $this->getJson($path)->assertOk()->assertJsonPath('data.recommendation.reason', 'reading_incomplete')
            ->assertJsonPath('data.recommendation.evidence', null);
        $this->getJson($lesson)->assertOk()->assertJsonPath('data.competencyCheckAvailable', true);
        $this->getJson($check)->assertOk()->assertJsonCount(0, 'data.questions');
        $this->postJson($check, $payload)->assertConflict();
        $this->putJson("$lesson/completion")->assertOk();
        $this->getJson($path)->assertJsonPath('data.recommendation.action', 'take_competency_check')
            ->assertJsonPath('data.recommendation.reason', 'not_assessed');
        $this->getJson($check)->assertJsonCount(2, 'data.questions')
            ->assertJsonMissingPath('data.questions.ketentuan.correct');
        $this->postJson("$lesson/quiz", $payload)->assertConflict();
        $result = $this->postJson($check, [...$payload, 'correct' => true])->assertCreated()
            ->assertJsonPath('data.score', 1)
            ->assertJsonPath('data.masteryEvidence.ketentuan.band', 'developing')
            ->assertJsonPath('data.masteryEvidence.ketentuan.competencyLabel', 'Mengenali ketentuan akad')
            ->assertJsonPath('data.masteryEvidence.klarifikasi.band', 'foundation');
        $this->postJson($check, $payload)->assertOk()->assertExactJson($result->json());
        $this->postJson("$lesson/quiz", $payload)->assertConflict();
        $this->postJson($check, [...$payload, 'submissionId' => (string) Str::uuid()])->assertConflict();
        $this->getJson($check)->assertJsonPath('data.completedResult.score', 1)->assertJsonCount(0, 'data.questions');
        $this->getJson($path)->assertJsonPath('data.recommendation.action', 'practice')
            ->assertJsonPath('data.recommendation.reason', 'provisional_foundation')
            ->assertJsonPath('data.recommendation.evidence.competency', 'memperjelas-ketentuan-akad')
            ->assertJsonPath('data.recommendation.evidence.assessmentRevision', $payload['revision']);
        $this->assertDatabaseCount('mastery_events', 2);
        $focused = "$lesson/quiz?focus=memperjelas-ketentuan-akad";
        $focusedQuiz = $this->getJson($focused)->assertOk()
            ->assertJsonCount(1, 'data.questions')
            ->assertJsonMissingPath('data.questions.ketentuan')
            ->assertJsonMissingPath('data.questions.klarifikasi.correct');
        $practicePayload = [
            'submissionId' => (string) Str::uuid(),
            'revision' => $focusedQuiz->json('data.revision'),
            'answers' => ['klarifikasi' => 'A'],
        ];
        $this->postJson("$lesson/quiz", $practicePayload)->assertConflict();
        $this->postJson($focused, [
            ...$practicePayload, 'submissionId' => (string) Str::uuid(), 'answers' => ['klarifikasi' => 'B'],
        ])->assertCreated()->assertJsonPath('data.score', 0);
        $this->getJson($path)->assertJsonPath('data.recommendation.action', 'practice');
        $this->postJson($focused, $practicePayload)->assertCreated()
            ->assertJsonPath('data.score', 1)
            ->assertJsonMissingPath('data.masteryEvidence');
        $this->getJson($path)->assertJsonPath('data.recommendation.action', 'review_result')
            ->assertJsonPath('data.recommendation.reason', 'focused_practice_completed');
        $this->getJson("$lesson/quiz")->assertJsonCount(2, 'data.questions');
        $this->getJson("$lesson/quiz?focus=unknown")->assertNotFound();
        $this->assertDatabaseCount('mastery_events', 2);
        $this->assertDatabaseHas('mastery_events', [
            'user_id' => $student->id, 'item_key' => 'klarifikasi',
            'competency' => 'memperjelas-ketentuan-akad', 'correct' => false,
        ]);

        auth()->forgetGuards();
        $this->actingAs($peer, 'web');
        $this->getJson($check)->assertJsonPath('data.completedResult', null)->assertJsonCount(0, 'data.questions');
        $this->getJson($path)->assertJsonPath('data.recommendation.reason', 'reading_incomplete')
            ->assertJsonPath('data.recommendation.evidence', null);
        $this->putJson("$lesson/completion")->assertOk();
        $this->postJson($check, [...$payload, 'answers' => ['ketentuan' => 'B', 'klarifikasi' => 'C']])->assertCreated();
        $this->getJson($path)->assertJsonPath('data.recommendation.action', 'review_result')
            ->assertJsonPath('data.recommendation.reason', 'available_checks_completed')
            ->assertJsonPath('data.recommendation.evidence', null);

        auth()->forgetGuards();
        $this->actingAs(User::factory()->create(), 'web');
        $this->getJson($path)->assertNotFound();
    }
}
