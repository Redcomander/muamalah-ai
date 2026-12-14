<?php

namespace App\Modules\Academic;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class CourseLesson extends Model
{
    protected $fillable = ['slug', 'title', 'position', 'sections', 'published_at'];

    protected function casts(): array
    {
        return ['sections' => 'array', 'published_at' => 'immutable_datetime'];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('published_at', '<=', now());
    }

    public function completions(): HasMany
    {
        return $this->hasMany(LessonCompletion::class);
    }
}
