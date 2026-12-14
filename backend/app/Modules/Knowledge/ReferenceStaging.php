<?php

namespace App\Modules\Knowledge;

use Illuminate\Validation\Rule;

final class ReferenceStaging
{
    public static function rules(): array
    {
        return [
            'slug' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D'],
            'version' => ['required', 'string', 'max:50', 'regex:/^[a-zA-Z0-9][a-zA-Z0-9._-]*$/D'],
            'title' => ['required', 'string', 'max:255'],
            'attribution' => ['required', 'string', 'max:255'],
            'source_type' => ['required', 'string', 'max:50', 'regex:/^[a-z][a-z0-9_]*$/D'],
            'locator' => ['nullable', 'required_if:access_level,excerpt', 'string', 'max:255'],
            'rights_note' => ['required', 'string', 'max:255'],
            'provenance' => ['required', 'string', 'max:255'],
            'reference_tier' => ['required', Rule::in([CourseReference::PRIMARY_NORMATIVE, CourseReference::SECONDARY_STUDY])],
            'source_category' => ['nullable', Rule::in(CourseReference::CATEGORIES)],
            'authority_scope' => ['nullable', 'string', 'max:255'],
            'jurisdiction' => ['nullable', 'string', 'max:255'],
            'access_level' => ['required', Rule::in([CourseReference::METADATA_ONLY, CourseReference::EXCERPT])],
            'machine_translation_language' => ['nullable', 'prohibited_if:access_level,metadata_only', 'string', 'regex:/^(?!id(?:-|$))[a-z]{2,3}(?:-[A-Z]{2})?$/D'],
            'excerpt_id' => ['nullable', 'prohibited_if:access_level,metadata_only', 'string', 'max:8000'],
            'excerpt' => ['nullable', 'required_if:access_level,excerpt', 'prohibited_if:access_level,metadata_only', 'string', 'max:8000'],
        ];
    }

    public static function create(int $courseId, array $data): CourseReference
    {
        return CourseReference::firstOrCreate([
            'course_id' => $courseId, 'slug' => $data['slug'], 'version' => $data['version'],
        ], $data);
    }
}
