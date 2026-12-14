<?php

namespace App\Modules\Academic;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Course extends Model
{
    public const STUDENT = 'student';

    public const LECTURER = 'lecturer';

    protected $fillable = ['slug', 'title', 'description'];

    public function lessons(): HasMany
    {
        return $this->hasMany(CourseLesson::class);
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'course_memberships')
            ->withPivot('role')
            ->withTimestamps();
    }

    public static function forMember(User $user): BelongsToMany
    {
        return $user->belongsToMany(self::class, 'course_memberships')
            ->withPivot('role')
            ->withTimestamps()
            ->wherePivotIn('role', [self::STUDENT, self::LECTURER]);
    }

    public function allowsReferenceReview(User $user): bool
    {
        return $this->pivot?->role === self::LECTURER
            && in_array($user->getKey(), config('reference_review.reviewers', [])[$this->slug] ?? [], true);
    }
}
