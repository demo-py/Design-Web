<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tsh_submission_lines', function (Blueprint $table) {
            $table->text('planning_review')->nullable();
        });
        Schema::table('tsh_submissions', function (Blueprint $table) {
            $table->string('request_fingerprint', 64)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tsh_submission_lines', function (Blueprint $table) {
            $table->dropColumn('planning_review');
        });
        Schema::table('tsh_submissions', function (Blueprint $table) {
            $table->dropColumn('request_fingerprint');
        });
    }
};
