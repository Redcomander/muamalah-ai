<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('course_quiz_attempts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('course_lesson_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('submission_id');
            $table->string('revision', 80);
            $table->json('answers');
            $table->json('result');
            $table->timestamps();
            $table->unique(['course_lesson_id', 'user_id', 'submission_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_quiz_attempts');
    }
};
