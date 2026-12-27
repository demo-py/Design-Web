<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tsh_corrections', function (Blueprint $table) {
            $table->string('decision_reason', 500)->nullable();
        });
        Schema::table('tsh_billing_batches', function (Blueprint $table) {
            $table->string('request_fingerprint', 64)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tsh_billing_batches', function (Blueprint $table) {
            $table->dropColumn('request_fingerprint');
        });
        Schema::table('tsh_corrections', function (Blueprint $table) {
            $table->dropColumn('decision_reason');
        });
    }
};
