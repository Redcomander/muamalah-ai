<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mastery_events', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('course_id');
            $table->unsignedBigInteger('user_id');
            $table->string('competency', 80);
            $table->uuid('answer_id');
            $table->string('assessment_revision', 80);
            $table->string('item_key', 80);
            $table->boolean('correct');
            $table->string('parameter_version', 50);
            $table->double('prior');
            $table->double('posterior');
            $table->double('next_prior');
            $table->timestamp('observed_at');
            $table->foreign(['course_id', 'user_id'])
                ->references(['course_id', 'user_id'])->on('course_memberships')->cascadeOnDelete();
            $table->unique(['course_id', 'user_id', 'competency', 'answer_id'], 'mastery_answer_once');
            $table->index(['course_id', 'user_id', 'competency', 'id'], 'mastery_latest_event');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mastery_events');
    }
};
