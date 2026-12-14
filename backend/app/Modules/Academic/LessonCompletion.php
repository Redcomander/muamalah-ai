<?php

namespace App\Modules\Academic;

use Illuminate\Database\Eloquent\Model;

final class LessonCompletion extends Model
{
    public $timestamps = false;

    protected $fillable = ['user_id', 'completed_at'];

    protected function casts(): array
    {
        return ['completed_at' => 'immutable_datetime'];
    }
}
