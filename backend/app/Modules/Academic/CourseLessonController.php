<?php

namespace App\Modules\Academic;

use App\Models\User;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class CourseLessonController
{
    public function index(Request $request, string $course): JsonResponse
    {
        $user = $request->user();
        $membership = Course::forMember($user)->where('courses.slug', $course)->firstOrFail();

        $lessons = $this->visibleLessons($membership, $user)
            ->orderBy('position')->get()->map($this->summary(...));

        return response()->json(['data' => $lessons]);
    }

    public function show(Request $request, string $course, string $lesson): JsonResponse
    {
        $user = $request->user();
        $membership = Course::forMember($user)->where('courses.slug', $course)->firstOrFail();
        $record = $this->visibleLessons($membership, $user)->where('slug', $lesson)->firstOrFail();

        return response()->json(['data' => [
            ...$this->summary($record),
            'sections' => $record->sections,
            'quizAvailable' => $membership->pivot->role === Course::STUDENT
                && isset(config('course_quizzes')[$course][$lesson]),
            'competencyCheckAvailable' => $membership->pivot->role === Course::STUDENT
                && isset(config('course_competency_checks')[$course][$lesson]),
        ]]);
    }

    public function complete(Request $request, string $course, string $lesson): JsonResponse
    {
        $user = $request->user();

        $completion = DB::transaction(function () use ($course, $lesson, $user): LessonCompletion {
            $membership = Course::forMember($user)->wherePivot('role', Course::STUDENT)
                ->where('courses.slug', $course)->lockForUpdate()->firstOrFail();

            $record = $membership->lessons()->published()->where('slug', $lesson)->firstOrFail();

            return $record->completions()->firstOrCreate(
                ['user_id' => $user->getAuthIdentifier()],
                ['completed_at' => now()],
            );
        }, attempts: 3);

        return response()->json(['data' => [
            'completed' => true,
            'completedAt' => $completion->completed_at->toISOString(),
        ]]);
    }

    private function visibleLessons(Course $course, User $user): HasMany
    {
        return $course->lessons()->published()->withExists([
            'completions as completed' => fn ($query) => $query->where('user_id', $user->getAuthIdentifier()),
        ]);
    }

    private function summary(CourseLesson $lesson): array
    {
        return [
            'slug' => $lesson->slug,
            'title' => $lesson->title,
            'position' => $lesson->position,
            'completed' => $lesson->completed,
        ];
    }
}
