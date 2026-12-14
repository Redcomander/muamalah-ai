<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class StarterDiagnosticTest extends TestCase
{
    use RefreshDatabase;

    public function test_diagnostic_scores_on_server_and_progress_is_private_and_replay_safe(): void
    {
        $path = '/api/v1/learning/starter-diagnostic';
        $this->getJson($path)->assertUnauthorized();

        $this->actingAs(User::factory()->create(), 'web');
        $this->getJson($path)->assertOk()->assertJsonPath('data.passed', false)
            ->assertJsonMissingPath('data.question.correct');

        $answer = ['submissionId' => (string) Str::uuid(), 'questionKey' => 'starter-akad-v1', 'option' => 'B'];
        $this->postJson($path, [...$answer, 'option' => 'Z'])->assertUnprocessable();
        $this->postJson($path, [...$answer, 'questionKey' => 'obsolete'])->assertUnprocessable();
        $this->postJson($path, [...$answer, 'correct' => true])->assertCreated()->assertJsonPath('data.correct', false);
        $this->postJson($path, $answer)->assertOk()->assertJsonPath('data.correct', false);
        $this->postJson($path, [...$answer, 'option' => 'A'])->assertConflict();
        $this->assertDatabaseCount('diagnostic_attempts', 1);

        $this->postJson($path, [...$answer, 'submissionId' => (string) Str::uuid(), 'option' => 'A'])
            ->assertCreated()->assertJsonPath('data.correct', true);
        $this->postJson($path, [...$answer, 'submissionId' => (string) Str::uuid()])->assertCreated();
        $this->getJson($path)->assertJsonPath('data.passed', true)->assertJsonPath('data.recommendation', 'dasar-akad');

        auth()->forgetGuards();
        $this->actingAs(User::factory()->create(), 'web');
        $this->getJson($path)->assertJsonPath('data.passed', false)->assertJsonPath('data.recommendation', null);
    }
}
