<?php

namespace App\Modules\Academic;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class CourseController
{
    public function index(Request $request): JsonResponse
    {
        $courses = Course::forMember($request->user())->orderBy('courses.title')->orderBy('courses.id')
            ->get()->map($this->summary(...));

        return response()->json(['data' => $courses]);
    }

    public function show(Request $request, string $course): JsonResponse
    {
        $membership = Course::forMember($request->user())->where('courses.slug', $course)->firstOrFail();

        return response()->json(['data' => [
            ...$this->summary($membership),
            'canReviewReferences' => $membership->allowsReferenceReview($request->user()),
        ]])->header('Cache-Control', 'private, no-store');
    }

    public function roster(Request $request, string $course): JsonResponse
    {
        $membership = Course::forMember($request->user())->wherePivot('role', Course::LECTURER)
            ->where('courses.slug', $course)->firstOrFail();
        $students = $membership->members()->wherePivot('role', Course::STUDENT)
            ->orderBy('users.name')->orderBy('users.id')->cursorPaginate(30, ['users.id', 'users.name']);

        return response()->json([
            'data' => $students->getCollection()->map(fn ($student) => ['name' => $student->name]),
            'meta' => ['nextCursor' => $students->nextCursor()?->encode()],
        ]);
    }

    private function summary(Course $course): array
    {
        return [
            'slug' => $course->slug,
            'title' => $course->title,
            'description' => $course->description,
            'role' => $course->pivot->role,
        ];
    }
}
