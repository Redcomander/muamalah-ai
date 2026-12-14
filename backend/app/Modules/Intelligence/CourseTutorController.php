<?php

namespace App\Modules\Intelligence;

use App\Modules\Academic\Course;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

final class CourseTutorController
{
    public function __invoke(Request $request, string $course, NativeCourseTutor $tutor): JsonResponse
    {
        $membership = Course::forMember($request->user())->where('courses.slug', $course)->firstOrFail();
        $input = $request->validate([
            'question' => ['required', 'string', 'max:500'],
            'primaryOnly' => ['sometimes', 'boolean'],
        ]);
        $primaryOnly = (bool) ($input['primaryOnly'] ?? false);

        $claims = [];
        $citations = [];
        foreach ($tutor->evidence($membership->id, $input['question'], $primaryOnly) as $source) {
            $id = 'c'.(count($citations) + 1);
            $claims[] = [
                'kind' => 'textual_source', 'text' => $source->excerpt,
                'indonesianTranslation' => $source->excerpt_id, 'citationIds' => [$id],
            ];
            $citations[] = [
                'id' => $id,
                'slug' => $source->slug,
                'version' => $source->version,
                'title' => $source->title,
                'attribution' => $source->attribution,
                'locator' => $source->locator,
                'type' => $source->source_type,
                'provenance' => $source->provenance,
                'referenceTier' => $source->reference_tier,
                ...$source->sourceContext(),
                'detailPath' => route('courses.references.show', [
                    'course' => $course, 'reference' => $source->slug, 'version' => $source->version,
                ], false),
            ];
        }

        return response()->json(['data' => [
            'requestId' => (string) Str::uuid(),
            'status' => $claims === [] ? 'insufficient_evidence' : 'answered',
            'provider' => 'native',
            'mode' => 'extractive',
            'claims' => $claims,
            'citations' => $citations,
            'limitations' => [$claims === []
                ? ($primaryOnly ? 'Belum ada kutipan sumber hukum yang cukup cocok.' : 'Belum ada kutipan yang cukup cocok. Coba gunakan istilah dari bacaan kelas.')
                : 'Kutipan terkait dari materi kelas, bukan kesimpulan atau fatwa.'],
        ]])->header('Cache-Control', 'private, no-store');
    }
}
