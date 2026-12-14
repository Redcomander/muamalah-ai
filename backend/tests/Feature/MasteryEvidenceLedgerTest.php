<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Academic\Course;
use App\Modules\Adaptive\BayesianKnowledgeTracing;
use App\Modules\Adaptive\MasteryEvidenceLedger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use LogicException;
use Tests\TestCase;

final class MasteryEvidenceLedgerTest extends TestCase
{
    use RefreshDatabase;

    public function test_evidence_is_replay_safe_scoped_and_carries_forward_the_previous_estimate(): void
    {
        $course = Course::create(['slug' => 'akad', 'title' => 'Akad', 'description' => 'Fixture']);
        $student = User::factory()->create();
        $peer = User::factory()->create();
        $course->members()->attach($student, ['role' => Course::STUDENT]);
        $course->members()->attach($peer, ['role' => Course::STUDENT]);
        $ledger = new MasteryEvidenceLedger;
        $answer = (string) Str::uuid();

        $first = $ledger->record($course->id, $student->id, 'akad', $answer, 'assessment-v1', 'item-1', true);
        $replay = $ledger->record($course->id, $student->id, 'akad', strtoupper($answer), 'assessment-v1', 'item-1', true);
        self::assertSame($first->id, $replay->id);
        self::assertSame(BayesianKnowledgeTracing::STARTER_VERSION, $replay->parameter_version);
        self::assertSame('assessment-v1', $replay->assessment_revision);
        self::assertSame('item-1', $replay->item_key);
        self::assertEqualsWithDelta(0.5764705882, (float) $first->next_prior, 1e-10);

        try {
            $ledger->record($course->id, $student->id, 'akad', $answer, 'assessment-v1', 'item-1', false);
            self::fail('A conflicting replay must not change history.');
        } catch (LogicException $error) {
            self::assertSame('Conflicting evidence for the same answer.', $error->getMessage());
        }

        $next = $ledger->record($course->id, $student->id, 'akad', (string) Str::uuid(), 'assessment-v2', 'item-2', false);
        self::assertSame((float) $first->next_prior, (float) $next->prior);

        $otherCompetency = $ledger->record($course->id, $student->id, 'harga', $answer, 'assessment-v1', 'item-1', true);
        $otherStudent = $ledger->record($course->id, $peer->id, 'akad', (string) Str::uuid(), 'assessment-v1', 'item-1', true);
        self::assertSame(0.20, (float) $otherCompetency->prior);
        self::assertSame(0.20, (float) $otherStudent->prior);
        $this->assertDatabaseCount('mastery_events', 4);
    }

    public function test_lecturer_membership_cannot_receive_student_evidence(): void
    {
        $course = Course::create(['slug' => 'akad', 'title' => 'Akad', 'description' => 'Fixture']);
        $lecturer = User::factory()->create();
        $course->members()->attach($lecturer, ['role' => Course::LECTURER]);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Mastery evidence requires a student enrollment.');

        (new MasteryEvidenceLedger)->record($course->id, $lecturer->id, 'akad', (string) Str::uuid(), 'assessment-v1', 'item-1', true);
    }
}
