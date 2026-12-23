<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $connection = Schema::getConnection();
        $sqlServer = $connection->getDriverName() === 'sqlsrv';
        Schema::create('tsh_timer_runs', function (Blueprint $t) use ($sqlServer) {
            $t->id();
            $t->uuid('run_id');
            $t->foreignId('user_id')->constrained('users');
            $t->foreignId('assignment_id')->constrained('tsh_assignments');
            $t->unsignedInteger('assignment_version');
            $t->dateTime('started_at');
            $t->dateTime('stopped_at')->nullable();
            $t->date('work_date');
            $t->string('timezone', 64);
            $t->string('slot', 40)->default('running');
            $t->string('status', 24)->default('running');
            $t->unsignedInteger('rounded_minutes')->nullable();
            $t->foreignId('entry_id')->nullable()->constrained('tsh_entries');
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();

            $t->unique(['run_id'], 'tsh_timer_runs_uq1');
            $t->unique(['user_id', 'slot'], 'tsh_timer_runs_uq2');
            if (!$sqlServer) {
                $t->unique(['entry_id'], 'tsh_timer_runs_uq3');
            }
            $t->index(['assignment_id', 'work_date'], 'tsh_timer_runs_ix4');
        });

        // SQL Server normally allows only one NULL in a unique index.
        if ($sqlServer) {
            $table = $connection->getQueryGrammar()->wrapTable('tsh_timer_runs');
            $connection->statement("CREATE UNIQUE INDEX tsh_timer_runs_uq3 ON {$table} (entry_id) WHERE entry_id IS NOT NULL");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tsh_timer_runs');
    }
};
