<?php

namespace App\Modules\Knowledge;

use App\Modules\Academic\Course;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

final class CourseReferenceReviewController
{
    public function stage(Request $request, string $course): JsonResponse
    {
        $membership = $this->reviewCourse($request, $course);
        $record = ReferenceStaging::create($membership->id, $request->validate(ReferenceStaging::rules()));
        abort_unless($record->wasRecentlyCreated, 409, 'That version already exists. Use a new version for changes.');

        return response()->json(['data' => [
            'slug' => $record->slug,
            'version' => $record->version,
            'status' => 'staged',
        ]], 201)->header('Cache-Control', 'private, no-store');
    }

    public function index(Request $request, string $course): JsonResponse
    {
        $membership = $this->reviewCourse($request, $course);
        $filters = $request->validate(['status' => ['sometimes', Rule::in(['staged', 'published', 'withdrawn'])]]);
        $now = now();
        $query = CourseReference::query()->where('course_id', $membership->id);
        match ($filters['status'] ?? 'staged') {
            'staged' => $query->whereNull('withdrawn_at')->where(fn ($query) => $query
                ->whereNull('published_at')->orWhere('published_at', '>', $now)),
            'published' => $query->whereNull('withdrawn_at')->where('published_at', '<=', $now),
            'withdrawn' => $query->whereNotNull('withdrawn_at'),
        };
        $versions = $query->orderBy('title')->orderBy('id')->cursorPaginate(30, [
            'id', 'slug', 'version', 'title', 'reference_tier', 'source_category', 'authority_scope', 'jurisdiction',
        ]);

        return response()->json([
            'data' => $versions->getCollection()->map(fn (CourseReference $record) => [
                'slug' => $record->slug,
                'version' => $record->version,
                'title' => $record->title,
                'referenceTier' => $record->reference_tier,
                ...$record->sourceContext(),
            ]),
            'meta' => ['nextCursor' => $versions->nextCursor()?->encode()],
        ])->header('Cache-Control', 'private, no-store');
    }

    public function show(Request $request, string $course, string $reference, string $version): JsonResponse
    {
        $record = $this->reviewVersion($request, $course, $reference, $version);
        $canInspect = $record->withdrawn_at === null && $record->access_level === CourseReference::EXCERPT;

        return response()->json(['data' => [
            'slug' => $record->slug,
            'version' => $record->version,
            'title' => $record->title,
            'attribution' => $record->attribution,
            'referenceTier' => $record->reference_tier,
            ...$record->sourceContext(),
            'provenance' => $record->provenance,
            'rightsNote' => $record->rights_note,
            'accessLevel' => $record->access_level,
            'locator' => $record->locator,
            'publishedAt' => $record->published_at,
            'withdrawnAt' => $record->withdrawn_at,
            'excerpt' => $canInspect ? $record->excerpt : null,
            'indonesianTranslation' => $canInspect ? $record->excerpt_id : null,
        ]])->header('Cache-Control', 'private, no-store');
    }

    public function __invoke(Request $request, string $course, string $reference, string $version): Response
    {
        $record = $this->reviewVersion($request, $course, $reference, $version);

        $input = $request->validate([
            'decision' => ['required', Rule::in(['publish', 'withdraw'])],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        abort_unless($record->recordReview($input['decision'], 'account:'.$request->user()->getKey(), $input['reason']),
            409, 'This version is not eligible for that transition.');

        return response()->noContent()->header('Cache-Control', 'private, no-store');
    }

    private function reviewVersion(Request $request, string $course, string $reference, string $version): CourseReference
    {
        $membership = $this->reviewCourse($request, $course);

        return CourseReference::query()->where('course_id', $membership->id)
            ->where('slug', $reference)->where('version', $version)->firstOrFail();
    }

    private function reviewCourse(Request $request, string $course): Course
    {
        $reviewer = $request->user();
        $membership = Course::forMember($reviewer)->where('courses.slug', $course)
            ->wherePivot('role', Course::LECTURER)->firstOrFail();
        abort_unless($membership->allowsReferenceReview($reviewer), 404);

        return $membership;
    }
}
