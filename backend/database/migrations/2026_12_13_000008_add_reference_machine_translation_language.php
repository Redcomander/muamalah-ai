<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('course_references', function (Blueprint $table): void {
            $table->string('machine_translation_language', 12)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('course_references', function (Blueprint $table): void {
            $table->dropColumn('machine_translation_language');
        });
    }
};
