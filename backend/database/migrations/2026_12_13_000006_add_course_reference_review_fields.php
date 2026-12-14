<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('course_references', function (Blueprint $table): void {
            $table->string('reviewed_by')->nullable();
            $table->string('review_note')->nullable();
            $table->string('withdrawn_by')->nullable();
            $table->string('withdrawal_reason')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('course_references', function (Blueprint $table): void {
            $table->dropColumn(['reviewed_by', 'review_note', 'withdrawn_by', 'withdrawal_reason']);
        });
    }
};
