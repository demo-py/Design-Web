<?php

namespace Modules\Timesheets\Services;

use DateTimeImmutable;
use DateTimeZone;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Source projection. The caller must authenticate the source and tenant.
 * State is persisted by SourceBridge inside the same transaction as assignment changes.
 */
final class SourceProjection
{
    private array $events = [];
    private array $versions = [];
    private array $employees = [];
    private array $assignments = [];
    private array $managers = [];
    private array $schedules = [];

    public function __construct(array $state = [])
    {
        foreach (['events', 'versions', 'employees', 'assignments', 'managers', 'schedules'] as $key) {
            $this->$key = $state[$key] ?? [];
        }
    }

    public function state(): array
    {
        return ['events' => $this->events, 'versions' => $this->versions,
            'employees' => $this->employees, 'assignments' => $this->assignments,
            'managers' => $this->managers, 'schedules' => $this->schedules];
    }

    public function assignmentIds(string $company): array
    {
        return array_values(array_map(fn ($item) => $item['id'], array_filter(
            $this->assignments, fn ($item) => $item['company'] === $company
        )));
    }

    public function timezoneForAssignment(string $company, int $assignmentId): ?string
    {
        foreach ($this->assignments as $item) {
            if ($item['company'] === $company && (int) $item['id'] === $assignmentId) {
                return $this->employees[$company.'/'.$item['payload']['employee_ref']]['timezone'] ?? null;
            }
        }
        return null;
    }

    public function assessEntry(string $company, int $assignmentId, string $day, int $start, int $end, string $timezone): array
    {
        foreach ($this->assignments as $item) {
            if ($item['company'] !== $company || (int) $item['id'] !== $assignmentId) {
                continue;
            }
            $ref = $item['payload']['employee_ref'];
            $employee = $this->employees[$company.'/'.$ref] ?? null;
            $schedule = $this->schedules[$company.'/'.$ref] ?? null;
            if (!$employee || !$employee['active'] || !$schedule || $employee['timezone'] !== $timezone
                || $schedule['timezone'] !== $timezone) {
                return ['status' => 'pending'];
            }
            $this->day($day);
            $this->require($start >= 0 && $end > $start && $end <= 2880, 'invalid work interval');
            $midnight = new DateTimeImmutable($day.' 00:00:00', new DateTimeZone($timezone));
            $lastDay = $midnight->modify('+'.($end - 1).' minutes')->format('Y-m-d');
            if (!isset($schedule['coverage_from'], $schedule['coverage_until'])
                || $day < $schedule['coverage_from'] || $lastDay > $schedule['coverage_until']) {
                return ['status' => 'pending'];
            }
            $a = $midnight->modify("+$start minutes")->format('Y-m-d\TH:i:sP');
            $b = $midnight->modify("+$end minutes")->format('Y-m-d\TH:i:sP');
            return ['status' => $this->assessSchedule($company, $ref, $a, $b),
                'employee_ref' => $ref, 'schedule_version' => $this->versions[$company.'/schedule.published/'.$ref] ?? null,
                'timezone' => $timezone];
        }
        return ['status' => 'pending'];
    }
    private function require(bool $condition, string $message): void
    {
        if (!$condition) {
            throw new DomainException($message);
        }
    }

    private function ref(mixed $value): string
    {
        $this->require(is_string($value) && preg_match('/\A[A-Za-z0-9_.-]{1,64}\z/', $value) === 1, 'invalid reference');
        return $value;
    }

    private function day(mixed $value): string
    {
        $this->require(is_string($value), 'invalid date');
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $this->require($date !== false && $date->format('Y-m-d') === $value, 'invalid date');
        return $value;
    }

    private function range(array $p, string $start, string $end): void
    {
        $this->require($this->day($p[$start] ?? null) <= $this->day($p[$end] ?? null), 'invalid effective range');
    }

    private function zone(mixed $value): string
    {
        $this->require(is_string($value) && in_array($value, DateTimeZone::listIdentifiers(), true), 'invalid timezone');
        return $value;
    }

    private function instant(mixed $value): int
    {
        $this->require(is_string($value) && preg_match('/\A\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:Z|[+-]\d{2}:\d{2})\z/', $value) === 1,
            'timezone offset required');
        try {
            $date = new DateTimeImmutable($value);
            $errors = DateTimeImmutable::getLastErrors();
            $this->require($errors === false || (!$errors['warning_count'] && !$errors['error_count']), 'invalid instant');
            return $date->getTimestamp();
        } catch (\Exception $e) {
            throw new DomainException('invalid instant', 0, $e);
        }
    }

    private function canonical(array $value): array
    {
        if (!array_is_list($value)) {
            ksort($value);
        }
        foreach ($value as &$part) {
            if (is_array($part)) {
                $part = $this->canonical($part);
            }
        }
        return $value;
    }

    public function receive(string $source, string $company, array $event): string
    {
        $owners = ['employee.changed' => 'Employees', 'assignment.changed' => 'Project',
            'manager.changed' => 'Project', 'schedule.published' => 'Planning'];
        $kind = $event['type'] ?? '';
        $this->require(is_string($kind) && isset($owners[$kind]) && $owners[$kind] === $source, 'untrusted source');
        $this->ref($company);
        $this->require(($event['schema_version'] ?? null) === 1 && ($event['company_ref'] ?? null) === $company, 'tenant or schema mismatch');
        $this->require(is_string($event['event_id'] ?? null) && Str::isUuid($event['event_id']), 'invalid event id');
        $this->instant($event['occurred_at'] ?? null);
        $this->ref($event['correlation_id'] ?? null);
        $ref = $this->ref($event['source_ref'] ?? null);
        $version = $event['source_version'] ?? null;
        $this->require(is_int($version) && $version > 0 && is_array($event['payload'] ?? null), 'invalid event');
        $eventKey = $company.'/'.$event['event_id'];
        $key = $company.'/'.$kind.'/'.$ref;
        $fingerprint = hash('sha256', json_encode($this->canonical($event), JSON_THROW_ON_ERROR));
        if (isset($this->events[$eventKey])) {
            $this->require(hash_equals($this->events[$eventKey], $fingerprint), 'event id conflict');
            return 'duplicate';
        }
        $this->require($version === ($this->versions[$key] ?? 0) + 1, 'source version requires reconciliation');
        $p = $event['payload'];

        if ($kind === 'employee.changed') {
            $this->require($this->ref($p['employee_ref'] ?? null) === $ref, 'employee reference mismatch');
            $this->require(is_int($p['user_id'] ?? null) && DB::table('users')->where('id', $p['user_id'])->exists(), 'unknown account');
            $this->require(is_bool($p['active'] ?? null), 'invalid active flag');
            $existing = $this->employees[$company.'/'.$ref] ?? null;
            $this->require($existing === null || $existing['user_id'] === $p['user_id'], 'account remapping requires reconciliation');
            $this->range($p, 'effective_from', 'effective_to');
            $this->zone($p['timezone'] ?? null);
            foreach ($this->employees as $employeeKey => $employee) {
                $this->require($employeeKey === $company.'/'.$ref || !str_starts_with($employeeKey, $company.'/')
                    || !$p['active'] || !$employee['active'] || $employee['user_id'] !== $p['user_id'], 'ambiguous account');
            }
            // Refresh dependent simulated assignments when employment changes.
            DB::transaction(function () use ($company, $ref, $p) {
                foreach ($this->assignments as $item) {
                    if ($item['company'] === $company && $item['payload']['employee_ref'] === $ref) {
                        $this->writeAssignment($item['id'], $company, $item['payload'], $p);
                    }
                }
            });
            $this->employees[$company.'/'.$ref] = $p;
        } elseif ($kind === 'assignment.changed') {
            $this->require($this->ref($p['assignment_ref'] ?? null) === $ref, 'assignment reference mismatch');
            $employee = $this->employees[$company.'/'.$this->ref($p['employee_ref'] ?? null)] ?? null;
            $this->require($employee !== null, 'employee mapping missing');
            $this->ref($p['project_ref'] ?? null);
            $this->ref($p['task_ref'] ?? null);
            $this->require(is_bool($p['active'] ?? null) && is_string($p['project_name'] ?? null)
                && trim($p['project_name']) !== '' && is_string($p['task_name'] ?? null)
                && trim($p['task_name']) !== '', 'invalid assignment');
            $this->range($p, 'valid_from', 'valid_until');
            $existing = $this->assignments[$company.'/'.$ref]['payload'] ?? null;
            $this->require($existing === null || ($existing['employee_ref'] === $p['employee_ref']
                && $existing['project_ref'] === $p['project_ref'] && $existing['task_ref'] === $p['task_ref']),
                'assignment remapping requires reconciliation');
            $id = DB::transaction(fn () => $this->writeAssignment($this->assignments[$company.'/'.$ref]['id'] ?? null, $company, $p, $employee));
            $this->assignments[$company.'/'.$ref] = compact('id', 'company') + ['payload' => $p];
        } elseif ($kind === 'manager.changed') {
            $this->require(($p['company_ref'] ?? null) === $company && is_int($p['user_id'] ?? null)
                && is_bool($p['active'] ?? null), 'invalid manager scope');
            $this->ref($p['project_ref'] ?? null);
            $this->range($p, 'valid_from', 'valid_until');
            $this->managers[$company.'/'.$ref] = $p;
        } else {
            $this->require($this->ref($p['employee_ref'] ?? null) === $ref
                && isset($this->employees[$company.'/'.$ref]), 'schedule employee missing');
            $this->zone($p['timezone'] ?? null);
            if (isset($p['coverage_from']) || isset($p['coverage_until'])) {
                $this->range($p, 'coverage_from', 'coverage_until');
            }
            $this->require(is_bool($p['absence'] ?? null) && is_array($p['intervals'] ?? null), 'invalid schedule');
            $previous = null;
            foreach ($p['intervals'] as $interval) {
                $start = $this->instant($interval['start'] ?? null);
                $end = $this->instant($interval['end'] ?? null);
                $this->require($end > $start && ($previous === null || $start >= $previous), 'overlapping schedule');
                $previous = $end;
            }
            $this->schedules[$company.'/'.$ref] = $p;
        }
        $this->versions[$key] = $version;
        $this->events[$eventKey] = $fingerprint;
        return 'applied';
    }

    private function writeAssignment(?int $id, string $company, array $p, array $employee): int
    {
        $from = max($p['valid_from'], $employee['effective_from']);
        $until = min($p['valid_until'], $employee['effective_to']);
        $fields = ['company_ref' => $company, 'user_id' => $employee['user_id'], 'project_ref' => $p['project_ref'],
            'task_ref' => $p['task_ref'], 'project_name' => $p['project_name'], 'task_name' => $p['task_name'],
            'valid_from' => $from, 'valid_until' => max($from, $until),
            'active' => $p['active'] && $employee['active'] && $from <= $until];
        if ($id === null) {
            return (int) DB::table('tsh_assignments')->insertGetId($fields + ['version' => 1]);
        }
        $row = DB::table('tsh_assignments')->where('id', $id)->first();
        $this->require($row !== null, 'assignment mapping missing');
        DB::table('tsh_assignments')->where('id', $id)->update($fields + ['version' => $row->version + 1]);
        return $id;
    }

    public function assignmentId(string $company, string $ref): int
    {
        $this->require(isset($this->assignments[$company.'/'.$ref]), 'assignment mapping missing');
        return $this->assignments[$company.'/'.$ref]['id'];
    }

    public function canApprove(string $company, int $user, string $project, string $day): bool
    {
        $this->day($day);
        $active = false;
        foreach ($this->employees as $key => $employee) {
            if (str_starts_with($key, $company.'/') && $employee['user_id'] === $user && $employee['active']
                && $employee['effective_from'] <= $day && $employee['effective_to'] >= $day) {
                $active = true;
            }
        }
        foreach ($this->managers as $key => $manager) {
            if ($active && str_starts_with($key, $company.'/') && $manager['user_id'] === $user
                && $manager['project_ref'] === $project && $manager['active']
                && $manager['valid_from'] <= $day && $manager['valid_until'] >= $day) {
                return true;
            }
        }
        return false;
    }

    public function assessSchedule(string $company, string $employee, string $start, string $end): string
    {
        $from = $this->instant($start);
        $until = $this->instant($end);
        $this->require($from < $until, 'invalid work interval');
        $schedule = $this->schedules[$company.'/'.$employee] ?? null;
        if (!$schedule) {
            return 'pending';
        }
        if ($schedule['absence']) {
            return 'outside';
        }
        $cursor = $from;
        foreach ($schedule['intervals'] as $interval) {
            $a = $this->instant($interval['start']);
            $b = $this->instant($interval['end']);
            if ($a <= $cursor && $b > $cursor) {
                $cursor = $b;
                if ($cursor >= $until) {
                    return 'within';
                }
            }
        }
        return 'outside';
    }
}
