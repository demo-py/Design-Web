<?php

namespace Modules\Timesheets\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

final class DraftEntries
{
    public function assignments(int $user, string $day): Builder
    {
        return DB::table('tsh_assignments')->where('user_id', $user)
            ->where('active', true)->where('valid_from', '<=', $day)->where('valid_until', '>=', $day);
    }

    public function forDay(int $user, string $day): Builder
    {
        return DB::table('tsh_entries')->where('user_id', $user)->where('work_date', $day);
    }

    public function minutesByDay(int $user, string $from, string $until): Collection
    {
        return DB::table('tsh_entries')->where('user_id', $user)
            ->whereBetween('work_date', [$from, $until])
            ->selectRaw('work_date, SUM(end_minute - start_minute) AS minutes')
            ->groupBy('work_date')->get()->pluck('minutes', 'work_date');
    }

    public function create(int $user, array $data): void
    {
        $day = $data['day'];
        $start = $this->minutes($data['start']);
        $end = $this->minutes($data['end']);
        if ($end < $start) {
            $end += 1440;
        }
        if ($end === $start || $end - $start > TimePolicy::DAILY_LIMIT) {
            throw ValidationException::withMessages(['end' => 'Thời lượng phải lớn hơn 0 và tối đa 12 giờ.']);
        }

        DB::transaction(function () use ($user, $data, $day, $start, $end) {
            // Lock a stable row even when this user has no entries yet.
            DB::table('users')->where('id', $user)->lockForUpdate()->firstOrFail();
            $assignment = $this->assignments($user, $day)->where('id', $data['assignment_id'])
                ->lockForUpdate()->first();
            abort_unless($assignment, 403, 'Bạn không được ghi giờ cho công việc này.');
            $projection = app(SourceBridge::class)->projection($assignment->company_ref);
            if ($projection !== null) {
                abort_unless(in_array((int) $assignment->id, $projection->assignmentIds($assignment->company_ref), true), 403);
            }

            $fields = [
                'user_id' => $user,
                'assignment_id' => $assignment->id,
                'assignment_version' => (int) $data['assignment_version'],
                'work_date' => $day,
                'start_minute' => $start,
                'end_minute' => $end,
                'billable' => (int) $data['billable'],
                'description' => $data['description'],
                'request_id' => strtolower($data['request_id']),
            ];
            $previous = DB::table('tsh_entries')->where('user_id', $user)
                ->where('request_id', $fields['request_id'])->lockForUpdate()->first();
            if ($previous) {
                foreach ($fields as $key => $value) {
                    $stored = is_int($value) ? (int) $previous->$key : $previous->$key;
                    abort_if($stored !== $value, 409, 'Mã yêu cầu đã dùng cho nội dung khác. Hãy tải lại bảng giờ.');
                }
                return;
            }

            abort_if((int) $assignment->version !== $fields['assignment_version'], 409,
                'Phân công đã thay đổi. Hãy tải lại bảng giờ.');
            $periods = DB::table('tsh_periods')->where('company_ref', $assignment->company_ref)
                ->where('starts_on', '<=', $day)->where('ends_on', '>=', $day)->lockForUpdate()->get();
            if ($periods->count() !== 1 || $periods->first()->status !== 'open') {
                throw ValidationException::withMessages(['day' => 'Kỳ đã khóa hoặc chưa xác định được kỳ mở duy nhất. Hãy kiểm tra lại ngày.']);
            }

            // Compare [start, end) on a common axis, even on either side of a week boundary.
            $previousDay = Carbon::parse($day)->subDay()->toDateString();
            $nextDay = Carbon::parse($day)->addDay()->toDateString();
            $nearby = DB::table('tsh_entries')->where('user_id', $user)
                ->whereBetween('work_date', [$previousDay, $nextDay])
                ->lockForUpdate()->get(['work_date', 'start_minute', 'end_minute']);
            $minutes = $end - $start;
            foreach ($nearby as $row) {
                $offset = match ($row->work_date) {
                    $previousDay => -1440,
                    $nextDay => 1440,
                    default => 0,
                };
                if ($row->start_minute + $offset < $end && $row->end_minute + $offset > $start) {
                    throw ValidationException::withMessages(['start' => 'Khoảng giờ trùng với một dòng đã ghi. Hãy chọn giờ khác.']);
                }
                if ($offset === 0) {
                    $minutes += $row->end_minute - $row->start_minute;
                }
            }
            if ($minutes > TimePolicy::DAILY_LIMIT) {
                throw ValidationException::withMessages(['end' => 'Tổng giờ của ngày bắt đầu không được vượt 12 giờ.']);
            }

            $now = now();
            $id = DB::table('tsh_entries')->insertGetId($fields + [
                'period_id' => $periods->first()->id, 'period_version' => $periods->first()->version,
                'timezone' => $projection?->timezoneForAssignment($assignment->company_ref, (int) $assignment->id)
                    ?? config('app.timezone'), 'status' => 'draft', 'version' => 1,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('tsh_events')->insert([
                'entry_id' => $id, 'actor_id' => $user, 'action' => 'draft.created',
                'version' => 1, 'created_at' => $now,
            ]);
        }, 3);
    }

    private function minutes(string $time): int
    {
        [$hour, $minute] = explode(':', $time);
        return (int) $hour * 60 + (int) $minute;
    }
}
