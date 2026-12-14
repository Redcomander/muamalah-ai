<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Academic\Course;
use App\Modules\Knowledge\CourseReference;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class CourseReferenceReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_appointed_reviewer_can_stage_a_version_but_cannot_publish_it_via_import_data(): void
    {
        $course = Course::create(['slug' => 'akad', 'title' => 'Akad', 'description' => 'Fixture']);
        $reviewer = User::factory()->create();
        $course->members()->attach($reviewer, ['role' => Course::LECTURER]);
        $path = '/api/v1/courses/akad/reference-review';
        $record = [
            'slug' => 'candidate', 'version' => 'v1', 'title' => 'Synthetic candidate',
            'attribution' => 'Fixture', 'source_type' => 'teaching_note',
            'provenance' => 'Synthetic data', 'rights_note' => 'Fixture only',
            'reference_tier' => 'secondary_study', 'access_level' => 'metadata_only',
            'published_at' => now()->toISOString(), 'reviewed_by' => 'spoofed',
        ];

        $this->postJson($path, $record)->assertUnauthorized();
        $this->actingAs($reviewer, 'web')->postJson($path, $record)->assertNotFound();
        config(['reference_review.reviewers.akad' => [$reviewer->id]]);
        $this->postJson($path, [...$record, 'excerpt' => 'Not permitted'])->assertUnprocessable();
        $this->postJson($path, $record)->assertCreated()->assertJsonPath('data.status', 'staged');
        $this->postJson($path, [...$record, 'title' => 'Replacement'])->assertConflict();
        $this->getJson($path)->assertJsonPath('data.0.title', 'Synthetic candidate');
        $this->getJson('/api/v1/courses/akad/references')->assertJsonCount(0, 'data');
        $this->assertDatabaseHas('course_references', [
            'slug' => 'candidate', 'published_at' => null, 'reviewed_by' => null, 'excerpt' => null,
        ]);
    }

    public function test_only_the_appointed_course_lecturer_can_review_with_account_attribution(): void
    {
        $course = Course::create(['slug' => 'akad', 'title' => 'Akad', 'description' => 'Fixture']);
        $lecturer = User::factory()->create();
        $student = User::factory()->create();
        $outsider = User::factory()->create();
        $course->members()->attach($lecturer, ['role' => Course::LECTURER]);
        $course->members()->attach($student, ['role' => Course::STUDENT]);
        $reference = CourseReference::create([
            'course_id' => $course->id, 'slug' => 'note', 'version' => 'v1',
            'title' => 'Synthetic note', 'attribution' => 'Fixture', 'source_type' => 'practice_note',
            'rights_note' => 'Fixture', 'provenance' => 'Fixture', 'access_level' => 'excerpt',
            'locator' => 'Section 1', 'excerpt' => 'Synthetic excerpt.',
        ]);
        $path = '/api/v1/courses/akad/references/note/v1/review';
        $queue = '/api/v1/courses/akad/reference-review';
        $detail = "$queue/note/v1";
        $publish = ['decision' => 'publish', 'reason' => 'Fixture checked', 'reviewer' => 'spoofed'];

        $this->postJson($path, $publish)->assertUnauthorized();
        $this->actingAs($lecturer, 'web')->postJson($path, $publish)->assertNotFound();
        config(['reference_review.reviewers.akad' => [$lecturer->id, $student->id, $outsider->id]]);
        foreach ([$student, $outsider] as $user) {
            auth()->forgetGuards();
            $this->actingAs($user, 'web')->postJson($path, $publish)->assertNotFound();
            $this->getJson($queue)->assertNotFound();
            $this->getJson($detail)->assertNotFound();
        }
        $this->assertNull($reference->fresh()->published_at);

        auth()->forgetGuards();
        $this->actingAs($lecturer, 'web')->postJson($path, ['decision' => 'publish'])->assertUnprocessable();
        $this->getJson($queue)->assertOk()->assertJsonPath('data.0.slug', 'note')
            ->assertJsonMissingPath('data.0.excerpt');
        $this->getJson($detail)->assertOk()->assertJsonPath('data.excerpt', 'Synthetic excerpt.');
        $this->postJson($path, $publish)->assertNoContent();
        $this->getJson($queue)->assertJsonCount(0, 'data');
        $this->getJson("$queue?status=published")->assertJsonPath('data.0.version', 'v1');
        $this->assertSame('account:'.$lecturer->id, $reference->fresh()->reviewed_by);
        $this->postJson($path, [...$publish, 'reason' => 'Replay'])->assertConflict();
        $this->assertSame('Fixture checked', $reference->fresh()->review_note);
        $this->postJson($path, ['decision' => 'withdraw', 'reason' => 'Fixture retired'])->assertNoContent();
        $this->getJson("$queue?status=published")->assertJsonCount(0, 'data');
        $this->getJson("$queue?status=withdrawn")->assertJsonPath('data.0.slug', 'note');
        $this->getJson($detail)->assertJsonPath('data.excerpt', null);
        $this->assertSame('account:'.$lecturer->id, $reference->fresh()->withdrawn_by);
        $this->postJson($path, $publish)->assertConflict();
    }

    public function test_operator_can_stage_publish_and_withdraw_an_immutable_reference_version(): void
    {
        $course = Course::create(['slug' => 'akad', 'title' => 'Akad', 'description' => 'Fixture']);
        $course->members()->attach($member = User::factory()->create(), ['role' => Course::STUDENT]);
        $this->actingAs($member, 'web');
        $path = '/api/v1/courses/akad';
        $history = "$path/reference-history/note/v1";
        $record = [
            'slug' => 'note', 'version' => 'v1', 'title' => 'Course note', 'attribution' => 'Fixture',
            'source_type' => 'practice_note', 'locator' => 'Section 1',
            'reference_tier' => CourseReference::SECONDARY_STUDY,
            'source_category' => 'educational_material',
            'authority_scope' => 'Course example only',
            'rights_note' => 'Original fixture', 'provenance' => 'Test fixture',
            'access_level' => 'excerpt', 'excerpt' => 'A settlement date is agreed in the example.',
            'excerpt_id' => 'Tanggal pelunasan disepakati dalam contoh.',
            'published_at' => now(), // The importer must ignore client-supplied lifecycle fields.
        ];
        $file = tempnam(sys_get_temp_dir(), 'reference-review-');
        try {
            file_put_contents($file, json_encode([...$record, 'access_level' => 'metadata_only']));
            $this->artisan('references:stage', ['course' => 'akad', 'file' => $file])->assertExitCode(1);
            $this->assertDatabaseCount('course_references', 0);

            file_put_contents($file, json_encode([...$record, 'source_category' => 'unrecognized']));
            $this->artisan('references:stage', ['course' => 'akad', 'file' => $file])->assertExitCode(1);
            $this->assertDatabaseCount('course_references', 0);

            file_put_contents($file, json_encode($record));
            $this->artisan('references:stage', ['course' => 'akad', 'file' => $file])->assertSuccessful();
            $this->assertNull(CourseReference::sole()->published_at);
            $this->getJson("$path/references")->assertJsonCount(0, 'data');
            $this->getJson($history)->assertNotFound();

            file_put_contents($file, json_encode([...$record, 'title' => 'Replacement']));
            $this->artisan('references:stage', ['course' => 'akad', 'file' => $file])->assertExitCode(1);
            $this->assertSame('Course note', CourseReference::sole()->title);
        } finally {
            unlink($file);
        }

        $review = ['course' => 'akad', 'slug' => 'note', 'version' => 'v1', '--reviewer' => 'reviewer-a'];
        $this->artisan('references:review', [...$review, 'decision' => 'publish'])->assertExitCode(1);
        $this->artisan('references:review', [...$review, 'decision' => 'publish', '--reason' => 'Rights checked'])->assertSuccessful();
        $this->getJson("$path/references/note/v1")->assertOk()->assertJsonPath('data.excerpt', $record['excerpt']);
        $this->getJson($history)->assertNotFound();
        $this->getJson("$path/references")->assertJsonPath('data.0.sourceCategory', 'educational_material');
        $this->getJson("$path/references/note/v1")->assertJsonPath('data.authorityScope', 'Course example only');
        $this->postJson("$path/tutor/answers", ['question' => 'settlement date'])
            ->assertJsonPath('data.citations.0.sourceCategory', 'educational_material');
        $this->postJson("$path/tutor/answers", ['question' => 'settlement date'])->assertJsonPath('data.status', 'answered');
        $this->postJson("$path/tutor/answers", ['question' => 'tanggal pelunasan'])
            ->assertJsonPath('data.claims.0.text', $record['excerpt'])
            ->assertJsonPath('data.claims.0.indonesianTranslation', $record['excerpt_id']);
        $this->getJson("$path/references/note/v1")->assertJsonPath('data.indonesianTranslation', $record['excerpt_id']);

        $this->artisan('references:review', [...$review, 'decision' => 'withdraw', '--reason' => 'Source superseded'])->assertSuccessful();
        $this->artisan('references:review', [...$review, 'decision' => 'publish', '--reason' => 'Replay'])->assertExitCode(1);
        $this->getJson("$path/references/note/v1")->assertNotFound();
        $this->getJson($history)->assertOk()
            ->assertJsonPath('data.status', 'withdrawn')
            ->assertJsonPath('data.version', 'v1')
            ->assertJsonPath('data.locator', 'Section 1')
            ->assertJsonMissingPath('data.excerpt')
            ->assertJsonMissingPath('data.indonesianTranslation')
            ->assertJsonMissingPath('data.withdrawalReason');
        $this->getJson("$path/references")->assertJsonCount(0, 'data');
        $this->postJson("$path/tutor/answers", ['question' => 'settlement date'])->assertJsonPath('data.status', 'insufficient_evidence');
        $this->assertDatabaseHas('course_references', [
            'reviewed_by' => 'reviewer-a', 'review_note' => 'Rights checked',
            'withdrawn_by' => 'reviewer-a', 'withdrawal_reason' => 'Source superseded',
        ]);
        auth()->forgetGuards();
        $this->actingAs(User::factory()->create(), 'web')->getJson($history)->assertNotFound();
    }
}
