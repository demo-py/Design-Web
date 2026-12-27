<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tsh_source_states', function (Blueprint $table) {
            $table->string('company_ref', 64)->primary();
            $table->longText('state');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tsh_source_states');
    }
};
