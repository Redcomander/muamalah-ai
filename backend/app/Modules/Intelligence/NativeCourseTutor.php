<?php

namespace App\Modules\Intelligence;

use App\Modules\Knowledge\CourseReference;
use Illuminate\Support\Str;

final class NativeCourseTutor
{
    private const COMMON = [
        'apa', 'apakah', 'bagaimana', 'berapa', 'bisa', 'dalam', 'dari', 'dan', 'dengan',
        'di', 'ini', 'itu', 'jelaskan', 'kapan', 'ke', 'mana', 'menurut', 'mengapa', 'pada',
        'saja', 'saya', 'sebutkan', 'tentang', 'tolong', 'untuk', 'yang',
        'about', 'and', 'are', 'can', 'does', 'explain', 'how', 'the', 'this', 'what', 'when', 'where',
    ];

    /** @return list<CourseReference> */
    public function evidence(int $courseId, string $question, bool $primaryOnly = false): array
    {
        $terms = array_values(array_diff($this->tokens($question), self::COMMON));
        if ($terms === []) {
            return [];
        }

        $evidence = [];
        $candidates = CourseReference::query()
            ->where('course_id', $courseId)->visible()
            ->where('access_level', CourseReference::EXCERPT)->whereNotNull('excerpt')
            ->when($primaryOnly, fn ($query) => $query->where('reference_tier', CourseReference::PRIMARY_NORMATIVE))
            ->orderByDesc('published_at')->orderByDesc('id')->limit(200)->get();

        foreach ($candidates as $reference) {
            $matchesOriginal = array_diff($terms, $this->tokens($reference->excerpt)) === [];
            $matchesTranslation = array_diff($terms, $this->tokens($reference->excerpt_id ?? '')) === [];
            if (blank($reference->locator) || (! $matchesOriginal && ! $matchesTranslation)) {
                continue;
            }
            $evidence[] = $reference;
            if (count($evidence) === 3) {
                break;
            }
        }

        return $evidence;
    }

    /** @return list<string> */
    private function tokens(string $text): array
    {
        $normalized = preg_replace('/\p{M}+/u', '', Str::lower(\Normalizer::normalize($text, \Normalizer::FORM_KD) ?: $text));
        preg_match_all('/[\p{L}\p{N}]+/u', $normalized ?? '', $matches);

        return array_values(array_unique($matches[0]));
    }
}
