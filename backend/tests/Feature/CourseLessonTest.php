<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Academic\Course;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class CourseLessonTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_assigned_members_read_published_lessons_and_only_students_save_own_completion(): void
    {
        $student = User::factory()->create();
        $peer = User::factory()->create();
        $lecturer = User::factory()->create();
        $course = Course::create(['slug' => 'akad', 'title' => 'Akad', 'description' => 'Dasar akad']);
        $other = Course::create(['slug' => 'other', 'title' => 'Other', 'description' => 'Other course']);
        $course->members()->attach($student, ['role' => Course::STUDENT]);
        $course->members()->attach($peer, ['role' => Course::STUDENT]);
        $course->members()->attach($lecturer, ['role' => Course::LECTURER]);
        $other->members()->attach($student, ['role' => Course::STUDENT]);
        $sections = [['heading' => 'Tujuan', 'paragraphs' => ['Contoh bacaan.']]];
        foreach (['published' => now(), 'draft' => null, 'scheduled' => now()->addDay()] as $slug => $date) {
            $course->lessons()->create([
                'slug' => $slug, 'title' => $slug, 'position' => $course->lessons()->count() + 1,
                'sections' => $sections, 'published_at' => $date,
            ]);
        }

        $list = '/api/v1/courses/akad/lessons';
        $detail = "$list/published";
        $this->getJson($list)->assertUnauthorized();

        $this->actingAs($student, 'web');
        $this->getJson($list)->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.completed', false)->assertJsonMissingPath('data.0.sections');
        $this->getJson($detail)->assertOk()->assertJsonPath('data.sections', $sections);
        $this->getJson("$list/scheduled")->assertNotFound();
        $this->putJson("$list/draft/completion")->assertNotFound();
        $this->getJson('/api/v1/courses/other/lessons/published')->assertNotFound();

        $first = $this->putJson("$detail/completion", ['userId' => $peer->id])->assertOk();
        $this->travel(1)->hours();
        $this->putJson("$detail/completion")->assertOk()
            ->assertExactJson($first->json());
        $this->assertDatabaseCount('lesson_completions', 1);
        $this->assertDatabaseHas('lesson_completions', ['user_id' => $student->id]);
        $this->getJson($list)->assertJsonPath('data.0.completed', true);

        auth()->forgetGuards();
        $this->actingAs($peer, 'web');
        $this->getJson($detail)->assertJsonPath('data.completed', false);

        auth()->forgetGuards();
        $this->actingAs($lecturer, 'web');
        $this->getJson($detail)->assertOk()->assertJsonPath('data.completed', false);
        $this->putJson("$detail/completion")->assertNotFound();

        auth()->forgetGuards();
        $this->actingAs(User::factory()->create(), 'web');
        $this->getJson($list)->assertNotFound();
        $this->getJson($detail)->assertNotFound();
        $this->putJson("$detail/completion")->assertNotFound();
    }
}
