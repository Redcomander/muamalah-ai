<?php

namespace App\Modules\Academic;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class CourseCurriculumController
{
    public function __invoke(Request $request, string $course): JsonResponse
    {
        $memberCourse = Course::forMember($request->user())->where('courses.slug', $course)->firstOrFail();
        $curriculum = config('fiqh_curriculum');
        abort_unless($curriculum['course'] === $course, 404);

        $mappings = $curriculum['publishedLessonMappings'];
        $published = $memberCourse->lessons()->published()
            ->whereIn('slug', array_merge(...array_values($mappings)))->pluck('slug')->all();
        $units = [];
        foreach ($curriculum['units'] as $unit) {
            $modules = [];
            foreach ($unit['topics'] as $id => $title) {
                $modules[] = [
                    'id' => $id,
                    'title' => $title,
                    'publicationStatus' => 'draft',
                    'publishedLessonSlugs' => array_values(array_intersect($mappings[$id] ?? [], $published)),
                ];
            }
            $units[] = ['id' => $unit['id'], 'title' => $unit['title'], 'modules' => $modules];
        }

        return response()->json(['data' => [
            'id' => $curriculum['id'],
            'version' => $curriculum['version'],
            'title' => $curriculum['title'],
            'units' => $units,
        ]])->header('Cache-Control', 'private, no-store');
    }
}
