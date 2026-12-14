<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('course_lessons', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->string('slug', 100);
            $table->string('title');
            $table->unsignedInteger('position');
            $table->json('sections');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->unique(['course_id', 'slug']);
            $table->unique(['course_id', 'position']);
        });

        Schema::create('lesson_completions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('course_lesson_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('completed_at');
            $table->unique(['course_lesson_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lesson_completions');
        Schema::dropIfExists('course_lessons');
    }
};
