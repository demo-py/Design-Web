<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tsh_billing_batches', function (Blueprint $table) {
            $table->unsignedInteger('invoice_version')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tsh_billing_batches', function (Blueprint $table) {
            $table->dropColumn('invoice_version');
        });
    }
};
