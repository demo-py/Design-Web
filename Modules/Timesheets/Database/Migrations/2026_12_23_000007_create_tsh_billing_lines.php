<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tsh_billing_lines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('batch_id')->constrained('tsh_billing_batches');
            $t->foreignId('submission_line_id')->constrained('tsh_submission_lines');
            $t->uuid('allocation_id');
            $t->unsignedInteger('offset_minutes');
            $t->unsignedInteger('minutes');
            $t->string('rate_version', 64);
            $t->decimal('hourly_rate', 18, 4);
            $t->string('invoice_line_ref', 100)->nullable();
            $t->string('status', 24)->default('reserved');
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();

            $t->unique(['allocation_id'], 'tsh_billing_lines_uq1');
            $t->unique(['submission_line_id', 'offset_minutes'], 'tsh_billing_lines_uq2');
            $t->index(['batch_id', 'status'], 'tsh_billing_lines_ix3');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tsh_billing_lines');
    }
};
