<?php

namespace App\Modules\Assessment;

use Illuminate\Database\Eloquent\Model;

final class CourseQuizAttempt extends Model
{
    public static function focusedRevision(string $revision, string $competency): string
    {
        return $revision.'-'.substr(hash('sha256', $competency), 0, 16);
    }

    protected $fillable = ['course_lesson_id', 'user_id', 'submission_id', 'revision', 'answers', 'result'];

    protected function casts(): array
    {
        return ['answers' => 'array', 'result' => 'array'];
    }
}
