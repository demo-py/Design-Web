<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tsh_billing_batches', function (Blueprint $t) {
            $t->id();
            $t->string('company_ref', 64);
            $t->foreignId('period_id')->constrained('tsh_periods');
            $t->foreignId('created_by')->constrained('users');
            $t->uuid('request_id');
            $t->string('contract_ref', 64);
            $t->string('currency', 3);
            $t->string('status', 24)->default('draft');
            $t->string('invoice_ref', 100)->nullable();
            $t->dateTime('sent_at')->nullable();
            $t->dateTime('confirmed_at')->nullable();
            $t->string('error_code', 64)->nullable();
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();

            $t->unique(['company_ref', 'request_id'], 'tsh_billing_batches_uq1');
            $t->index(['period_id', 'status'], 'tsh_billing_batches_ix2');
            $t->index(['created_by'], 'tsh_billing_batches_ix3');
            $t->index(['invoice_ref'], 'tsh_billing_batches_ix4');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tsh_billing_batches');
    }
};
