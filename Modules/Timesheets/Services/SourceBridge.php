<?php

namespace Modules\Timesheets\Services;

use DomainException;
use Illuminate\Support\Facades\DB;

final class SourceBridge
{
    private const FIELDS = [
        'employee.changed' => ['employee_ref', 'user_id', 'active', 'effective_from', 'effective_to', 'timezone'],
        'assignment.changed' => ['assignment_ref', 'employee_ref', 'project_ref', 'task_ref', 'project_name', 'task_name', 'active', 'valid_from', 'valid_until'],
        'manager.changed' => ['company_ref', 'user_id', 'project_ref', 'active', 'valid_from', 'valid_until'],
        'schedule.published' => ['employee_ref', 'timezone', 'absence', 'intervals', 'coverage_from', 'coverage_until'],
    ];

    public function receive(string $source, string $company, array $event): string
    {
        $fields = self::FIELDS[$event['type'] ?? ''] ?? null;
        if (!$fields || !is_array($event['payload'] ?? null)
            || array_diff(array_keys($event['payload']), $fields)) {
            throw new DomainException('Unsupported event fields.');
        }
        if (!preg_match('/\A[A-Za-z0-9_.-]{1,64}\z/', $company)) {
            throw new DomainException('Invalid company.');
        }
        return DB::transaction(function () use ($source, $company, $event) {
            DB::table('tsh_source_states')->insertOrIgnore(['company_ref' => $company, 'state' => '{}']);
            $row = DB::table('tsh_source_states')->where('company_ref', $company)->lockForUpdate()->first();
            $projection = new SourceProjection(json_decode($row->state, true, 512, JSON_THROW_ON_ERROR));
            $result = $projection->receive($source, $company, $event);
            DB::table('tsh_source_states')->where('company_ref', $company)->update([
                'state' => json_encode($projection->state(), JSON_THROW_ON_ERROR),
            ]);
            return $result;
        }, 3);
    }

    public function projection(string $company, bool $lock = false): ?SourceProjection
    {
        $query = DB::table('tsh_source_states')->where('company_ref', $company);
        if ($lock) {
            $query->lockForUpdate();
        }
        $state = $query->value('state');
        return $state === null ? null : new SourceProjection(json_decode($state, true, 512, JSON_THROW_ON_ERROR));
    }
}
