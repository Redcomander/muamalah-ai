<?php

namespace App\Modules\Knowledge;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class CourseReference extends Model
{
    public const METADATA_ONLY = 'metadata_only';

    public const EXCERPT = 'excerpt';

    public const PRIMARY_NORMATIVE = 'primary_normative';

    public const SECONDARY_STUDY = 'secondary_study';
    public const CATEGORIES = [
        'religious_evidence', 'jurisprudence', 'institutional_guidance',
        'legal_regulatory', 'academic_research', 'educational_material',
    ];

    protected $fillable = [
        'course_id', 'slug', 'title', 'attribution', 'source_type', 'version',
        'locator', 'rights_note', 'provenance', 'access_level', 'excerpt', 'excerpt_id', 'machine_translation_language',
        'published_at', 'withdrawn_at', 'reference_tier',
        'source_category', 'authority_scope', 'jurisdiction',
    ];

    public function sourceContext(): array
    {
        return [
            'sourceCategory' => $this->source_category,
            'authorityScope' => $this->authority_scope,
            'jurisdiction' => $this->jurisdiction,
        ];
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('published_at', '<=', now())
            ->whereNull('withdrawn_at')
            ->whereIn('access_level', [self::METADATA_ONLY, self::EXCERPT]);
    }

    public function recordReview(string $decision, string $actor, string $reason): bool
    {
        $query = self::query()->whereKey($this->getKey())->whereNull('withdrawn_at');
        $now = now();

        return match ($decision) {
            'publish' => $query->whereNull('published_at')->update([
                'published_at' => $now, 'reviewed_by' => $actor, 'review_note' => $reason,
            ]) === 1,
            'withdraw' => $query->where('published_at', '<=', $now)->update([
                'withdrawn_at' => $now, 'withdrawn_by' => $actor, 'withdrawal_reason' => $reason,
            ]) === 1,
        };
    }
}
