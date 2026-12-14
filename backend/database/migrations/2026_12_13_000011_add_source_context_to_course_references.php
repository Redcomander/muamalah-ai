<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('course_references', function (Blueprint $table) {
            $table->string('source_category', 32)->nullable();
            $table->string('authority_scope')->nullable();
            $table->string('jurisdiction')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('course_references', function (Blueprint $table) {
            $table->dropColumn(['source_category', 'authority_scope', 'jurisdiction']);
        });
    }
};
