<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('course_references', function (Blueprint $table): void {
            $table->string('reference_tier', 24)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('course_references', function (Blueprint $table): void {
            $table->dropColumn('reference_tier');
        });
    }
};
