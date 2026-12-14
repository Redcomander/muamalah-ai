<?php

namespace App\Modules\Knowledge;

use App\Modules\Academic\Course;
use App\Modules\Intelligence\LocalReferenceTranslator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class CourseReferenceController
{
    public function index(Request $request, string $course): JsonResponse
    {
        $query = $this->visible($request, $course);
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'type' => ['nullable', 'string', 'max:50'],
            'accessLevel' => ['nullable', Rule::in([CourseReference::METADATA_ONLY, CourseReference::EXCERPT])],
            'referenceTier' => ['nullable', Rule::in([CourseReference::PRIMARY_NORMATIVE, CourseReference::SECONDARY_STUDY])],
        ]);

        if (filled($filters['q'] ?? null)) {
            $pattern = '%'.strtr(trim($filters['q']), ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->where(fn (Builder $metadata) => $metadata
                ->whereRaw("title LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("attribution LIKE ? ESCAPE '!'", [$pattern]));
        }
        foreach (['type' => 'source_type', 'accessLevel' => 'access_level', 'referenceTier' => 'reference_tier'] as $filter => $column) {
            if (filled($filters[$filter] ?? null)) {
                $query->where($column, $filters[$filter]);
            }
        }

        $references = $query
            ->orderBy('title')->orderBy('id')->cursorPaginate(30, [
                'id', 'slug', 'title', 'attribution', 'source_type', 'version',
                'locator', 'rights_note', 'provenance', 'access_level', 'reference_tier',
                'source_category', 'authority_scope', 'jurisdiction',
            ]);

        return response()->json([
            'data' => $references->getCollection()->map($this->metadata(...)),
            'meta' => ['nextCursor' => $references->nextCursor()?->encode()],
        ])->header('Cache-Control', 'private, no-store');
    }

    public function show(Request $request, string $course, string $reference, string $version, LocalReferenceTranslator $translator): JsonResponse
    {
        $record = $this->visible($request, $course)->where('slug', $reference)
            ->where('version', $version)->firstOrFail();

        $reviewed = $record->access_level === CourseReference::EXCERPT && filled($record->excerpt_id)
            ? $record->excerpt_id : null;
        $machine = $reviewed === null ? $translator->translate($record) : null;
        if ($machine !== null && ! $this->visible($request, $course)->whereKey($record->id)
            ->where('access_level', CourseReference::EXCERPT)->exists()) {
            abort(404);
        }

        return response()->json(['data' => [
            ...$this->metadata($record),
            'excerpt' => $record->access_level === CourseReference::EXCERPT ? $record->excerpt : null,
            'indonesianTranslation' => $reviewed ?? $machine,
            'translationKind' => $machine !== null ? 'machine' : ($reviewed !== null ? 'reviewed' : null),
        ]])->header('Cache-Control', 'private, no-store');
    }

    public function withdrawn(Request $request, string $course, string $reference, string $version): JsonResponse
    {
        $record = $this->courseReferences($request, $course)
            ->where('slug', $reference)->where('version', $version)
            ->where('published_at', '<=', now())->where('withdrawn_at', '<=', now())
            ->firstOrFail(['slug', 'version', 'title', 'attribution', 'locator', 'withdrawn_at']);

        return response()->json(['data' => [
            'slug' => $record->slug,
            'version' => $record->version,
            'title' => $record->title,
            'attribution' => $record->attribution,
            'locator' => $record->locator,
            'status' => 'withdrawn',
            'withdrawnAt' => $record->withdrawn_at,
        ]])->header('Cache-Control', 'private, no-store');
    }

    private function visible(Request $request, string $course): Builder
    {
        return $this->courseReferences($request, $course)->visible();
    }

    private function courseReferences(Request $request, string $course): Builder
    {
        $membership = Course::forMember($request->user())->where('courses.slug', $course)->firstOrFail();

        return CourseReference::query()->where('course_id', $membership->id);
    }

    private function metadata(CourseReference $reference): array
    {
        return [
            'slug' => $reference->slug,
            'version' => $reference->version,
            'title' => $reference->title,
            'attribution' => $reference->attribution,
            'type' => $reference->source_type,
            'locator' => $reference->locator,
            'rightsNote' => $reference->rights_note,
            'provenance' => $reference->provenance,
            'accessLevel' => $reference->access_level,
            'referenceTier' => $reference->reference_tier,
            ...$reference->sourceContext(),
        ];
    }
}
