<?php

namespace App\Modules\Assessment;

use Illuminate\Database\Eloquent\Model;

final class DiagnosticAttempt extends Model
{
    protected $fillable = ['user_id', 'submission_id', 'question_key', 'option', 'correct'];

    protected function casts(): array
    {
        return ['correct' => 'boolean'];
    }
}
