<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tsh_corrections', function (Blueprint $t) {
            $t->id();
            $t->foreignId('entry_id')->constrained('tsh_entries');
            $t->unsignedInteger('entry_version');
            $t->foreignId('requested_by')->constrained('users');
            $t->foreignId('reviewer_id')->nullable()->constrained('users');
            $t->uuid('request_id');
            $t->unsignedInteger('original_minutes');
            $t->integer('delta_minutes');
            $t->string('reason', 500);
            $t->string('invoice_ref', 100)->nullable();
            $t->string('status', 24)->default('pending');
            $t->dateTime('decided_at')->nullable();
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();

            $t->unique(['requested_by', 'request_id'], 'tsh_corrections_uq1');
            $t->index(['entry_id', 'entry_version'], 'tsh_corrections_ix2');
            $t->index(['reviewer_id', 'status'], 'tsh_corrections_ix3');
            $t->index(['invoice_ref'], 'tsh_corrections_ix4');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tsh_corrections');
    }
};
