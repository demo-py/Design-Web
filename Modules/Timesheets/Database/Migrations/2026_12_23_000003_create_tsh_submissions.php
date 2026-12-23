<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tsh_submissions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users');
            $t->foreignId('period_id')->constrained('tsh_periods');
            $t->unsignedInteger('period_version');
            $t->uuid('request_id');
            $t->dateTime('submitted_at');
            $t->string('status', 24)->default('pending');
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();

            $t->unique(['user_id', 'request_id'], 'tsh_submissions_uq1');
            $t->index(['period_id', 'user_id', 'status'], 'tsh_submissions_ix2');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tsh_submissions');
    }
};
