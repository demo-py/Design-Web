<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tsh_assignments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained();
            $t->string('company_ref', 64);
            $t->string('project_ref', 64);
            $t->string('task_ref', 64);
            $t->string('project_name');
            $t->string('task_name');
            $t->date('valid_from');
            $t->date('valid_until');
            $t->boolean('active')->default(true);
            $t->unsignedInteger('version')->default(1);
            $t->index(['user_id', 'active', 'valid_from']);
        });

        Schema::create('tsh_periods', function (Blueprint $t) {
            $t->id();
            $t->string('company_ref', 64);
            $t->date('starts_on');
            $t->date('ends_on');
            $t->string('status', 24);
            $t->unsignedInteger('version')->default(1);
            $t->unique(['company_ref', 'starts_on', 'ends_on']);
        });

        Schema::create('tsh_entries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained();
            $t->foreignId('assignment_id')->constrained('tsh_assignments');
            $t->foreignId('period_id')->constrained('tsh_periods');
            $t->unsignedInteger('assignment_version');
            $t->unsignedInteger('period_version');
            $t->date('work_date');
            $t->string('timezone', 64);
            $t->unsignedSmallInteger('start_minute');
            $t->unsignedSmallInteger('end_minute');
            $t->boolean('billable');
            $t->string('description', 500);
            $t->string('status', 24);
            $t->unsignedInteger('version');
            $t->uuid('request_id');
            $t->timestamps();
            $t->unique(['user_id', 'request_id']);
            $t->index(['user_id', 'work_date', 'start_minute']);
        });

        Schema::create('tsh_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('entry_id')->constrained('tsh_entries');
            $t->foreignId('actor_id')->constrained('users');
            $t->string('action', 32);
            $t->unsignedInteger('version');
            $t->timestamp('created_at');
            $t->unique(['entry_id', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tsh_events');
        Schema::dropIfExists('tsh_entries');
        Schema::dropIfExists('tsh_periods');
        Schema::dropIfExists('tsh_assignments');
    }
};
