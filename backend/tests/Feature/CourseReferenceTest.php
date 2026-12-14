<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Academic\Course;
use App\Modules\Knowledge\CourseReference;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class CourseReferenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_registry_only_exposes_published_rights_permitted_versions_to_members(): void
    {
        $course = Course::create(['slug' => 'akad', 'title' => 'Akad', 'description' => 'Dasar akad']);
        $student = User::factory()->create();
        $course->members()->attach($student, ['role' => Course::STUDENT]);
        $base = [
            'course_id' => $course->id,
            'slug' => 'note',
            'title' => 'Catatan belajar',
            'attribution' => 'Muamalah AI',
            'source_type' => 'original_practice_note',
            'locator' => 'Contoh 1',
            'rights_note' => 'Fixture',
            'provenance' => 'Original test fixture',
            'access_level' => CourseReference::EXCERPT,
            'excerpt' => 'Approved excerpt',
            'published_at' => now(),
        ];
        CourseReference::create([...$base, 'version' => 'v1']);
        CourseReference::create([...$base, 'version' => 'v2', 'access_level' => CourseReference::METADATA_ONLY]);
        CourseReference::create([...$base, 'version' => 'v3', 'withdrawn_at' => now()]);
        CourseReference::create([...$base, 'version' => 'v4', 'published_at' => now()->addDay()]);
        CourseReference::create([...$base, 'version' => 'v5', 'published_at' => null]);
        CourseReference::create([...$base, 'version' => 'v6', 'access_level' => 'unknown']);

        $path = '/api/v1/courses/akad/references';
        $this->getJson($path)->assertUnauthorized();
        $this->actingAs($student, 'web');
        $this->getJson($path)->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonMissingPath('data.0.excerpt')->assertJsonMissingPath('data.1.excerpt');
        $this->getJson("$path?q=Muamalah&type=original_practice_note&accessLevel=metadata_only")
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.version', 'v2')
            ->assertJsonMissingPath('data.0.excerpt');
        $this->getJson("$path?q=Catatan&accessLevel=excerpt")->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.version', 'v1');
        $this->getJson("$path?q=Approved")->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("$path?q=%25_")->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("$path?accessLevel=unknown")->assertUnprocessable();

        foreach (range(1, 31) as $index) {
            CourseReference::create([
                ...$base, 'slug' => "catalog-$index", 'title' => 'Katalog', 'version' => 'v1',
            ]);
        }
        $catalog = "$path?q=Katalog&accessLevel=excerpt";
        $first = $this->getJson($catalog)->assertOk()->assertJsonCount(30, 'data');
        $cursor = rawurlencode($first->json('meta.nextCursor'));
        $this->getJson("$catalog&cursor=$cursor")->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'catalog-31')->assertJsonPath('meta.nextCursor', null)
            ->assertJsonMissingPath('data.0.excerpt');
        $this->getJson("$path/note/v1")->assertOk()->assertJsonPath('data.excerpt', 'Approved excerpt')
            ->assertJsonPath('data.locator', 'Contoh 1');
        $this->getJson("$path/note/v2")->assertOk()->assertJsonPath('data.excerpt', null);

        config(['reference_translation.local_model' => 'local-demo:latest']);
        Http::fake(['http://127.0.0.1:11434/api/generate' => Http::sequence()
            ->push(['response' => 'Kutipan yang disetujui', 'done_reason' => 'stop'])
            ->push(['error' => 'unavailable'], 503)]);
        CourseReference::where('slug', 'note')->whereIn('version', ['v1', 'v2'])
            ->update(['machine_translation_language' => 'en']);
        $this->getJson("$path/note/v2")->assertOk()->assertJsonPath('data.indonesianTranslation', null);
        Http::assertNothingSent();
        $this->getJson("$path/note/v1")->assertOk()
            ->assertJsonPath('data.excerpt', 'Approved excerpt')
            ->assertJsonPath('data.indonesianTranslation', 'Kutipan yang disetujui')
            ->assertJsonPath('data.translationKind', 'machine');
        $this->getJson("$path/note/v1")->assertOk()
            ->assertJsonPath('data.excerpt', 'Approved excerpt')
            ->assertJsonPath('data.indonesianTranslation', null);
        CourseReference::where('slug', 'note')->where('version', 'v1')
            ->update(['excerpt_id' => 'Terjemahan yang diperiksa']);
        $this->getJson("$path/note/v1")->assertOk()
            ->assertJsonPath('data.indonesianTranslation', 'Terjemahan yang diperiksa')
            ->assertJsonPath('data.translationKind', 'reviewed');
        Http::assertSentCount(2);
        foreach (['v3', 'v4', 'v5', 'v6'] as $version) {
            $this->getJson("$path/note/$version")->assertNotFound();
        }

        auth()->forgetGuards();
        $this->actingAs(User::factory()->create(), 'web');
        $this->getJson($path)->assertNotFound();
        $this->getJson("$path/note/v1")->assertNotFound();
    }
}
