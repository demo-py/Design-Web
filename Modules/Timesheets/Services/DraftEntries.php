<?php

namespace Modules\Timesheets\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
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

    public function create(int $user, array $data): void
    {
        $day = $data['day'];
        $start = $this->minutes($data['start']);
        $end = $this->minutes($data['end']);
        if ($end <= $start) {
            throw ValidationException::withMessages(['end' => 'Giờ kết thúc phải sau giờ bắt đầu trong cùng ngày.']);
        }

        DB::transaction(function () use ($user, $data, $day, $start, $end) {
            // Lock a stable row even when this user has no entries yet.
            DB::table('users')->where('id', $user)->lockForUpdate()->firstOrFail();
            $assignment = $this->assignments($user, $day)->where('id', $data['assignment_id'])
                ->lockForUpdate()->first();
            abort_unless($assignment, 403, 'Bạn không được ghi giờ cho công việc này.');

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

            // Half-open intervals allow 09:00–10:00 followed by 10:00–10:45.
            if ($this->forDay($user, $day)->where('start_minute', '<', $end)
                ->where('end_minute', '>', $start)->lockForUpdate()->first()) {
                throw ValidationException::withMessages(['start' => 'Khoảng giờ trùng với một dòng đã ghi. Hãy chọn giờ khác.']);
            }

            $now = now();
            $id = DB::table('tsh_entries')->insertGetId($fields + [
                'period_id' => $periods->first()->id, 'period_version' => $periods->first()->version,
                'timezone' => config('app.timezone'), 'status' => 'draft', 'version' => 1,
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
