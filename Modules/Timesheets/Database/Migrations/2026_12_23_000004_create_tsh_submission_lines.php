<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tsh_submission_lines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('submission_id')->constrained('tsh_submissions');
            $t->foreignId('entry_id')->constrained('tsh_entries');
            $t->unsignedInteger('entry_version');
            $t->string('company_ref', 64);
            $t->string('project_ref', 64);
            $t->unsignedInteger('minutes');
            $t->boolean('billable');
            $t->string('status', 24)->default('pending');
            $t->foreignId('reviewer_id')->nullable()->constrained('users');
            $t->dateTime('decided_at')->nullable();
            $t->string('reason', 500)->nullable();
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();

            $t->unique(['submission_id', 'entry_id'], 'tsh_submission_lines_uq1');
            $t->unique(['entry_id', 'entry_version'], 'tsh_submission_lines_uq2');
            $t->index(['company_ref', 'project_ref', 'status'], 'tsh_submission_lines_ix3');
            $t->index(['reviewer_id', 'status'], 'tsh_submission_lines_ix4');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tsh_submission_lines');
    }
};
