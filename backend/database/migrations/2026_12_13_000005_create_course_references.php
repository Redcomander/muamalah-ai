<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('course_references', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->string('slug', 100);
            $table->string('title');
            $table->string('attribution');
            $table->string('source_type', 50);
            $table->string('version', 50);
            $table->string('locator')->nullable();
            $table->string('rights_note');
            $table->string('provenance');
            $table->string('access_level', 30);
            $table->text('excerpt')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('withdrawn_at')->nullable();
            $table->timestamps();
            $table->unique(['course_id', 'slug', 'version']);
            $table->index(['course_id', 'published_at', 'withdrawn_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_references');
    }
};
