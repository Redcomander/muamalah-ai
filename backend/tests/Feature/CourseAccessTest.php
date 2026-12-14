<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Academic\Course;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class CourseAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_course_membership_scopes_details_and_lecturer_roster(): void
    {
        $course = Course::create(['slug' => 'akad', 'title' => 'Akad', 'description' => 'Dasar akad']);
        $other = Course::create(['slug' => 'other', 'title' => 'Other', 'description' => 'Other course']);
        $student = User::factory()->create();
        $lecturer = User::factory()->create();
        $outsider = User::factory()->create();
        $this->artisan('courses:assign', ['course' => 'akad', 'email' => $student->email])
            ->assertSuccessful();
        $course->members()->attach($lecturer, ['role' => Course::LECTURER]);
        $other->members()->attach($outsider, ['role' => Course::STUDENT]);
        $base = '/api/v1/courses';

        $this->getJson($base)->assertUnauthorized();
        $this->actingAs($student, 'web');
        $this->getJson($base)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.slug', 'akad');
        $this->getJson("$base/akad")->assertOk()->assertJsonPath('data.role', 'student');
        $this->getJson("$base/akad/roster")->assertNotFound();
        $this->getJson("$base/other")->assertNotFound();

        auth()->forgetGuards();
        $this->actingAs($lecturer, 'web');
        $this->getJson("$base/akad/roster")->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', $student->name)->assertJsonMissingPath('data.0.email');
        $this->getJson("$base/other/roster")->assertNotFound();

        auth()->forgetGuards();
        $this->actingAs($outsider, 'web');
        $this->getJson("$base/akad")->assertNotFound();
    }
}
