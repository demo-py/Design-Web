<?php

namespace Modules\Timesheets\Services;

use Illuminate\Support\Facades\DB;

final class SubmissionService
{
    public function submit(int $user, string $company, int $periodId, string $requestId, array $items): array
    {
        $items = array_map(fn ($item) => ['id' => (int) $item['id'], 'version' => (int) $item['version'],
            'reason' => trim($item['reason'] ?? '')], $items);
        usort($items, fn ($a, $b) => $a['id'] <=> $b['id']);
        abort_unless(count($items) > 0 && count(array_unique(array_column($items, 'id'))) === count($items), 422);
        $fingerprint = hash('sha256', json_encode([$company, $periodId, $items], JSON_THROW_ON_ERROR));
        return DB::transaction(function () use ($user, $company, $periodId, $requestId, $items, $fingerprint) {
            // Source updates acquire this lock before changing projected assignments.
            $state = DB::table('tsh_source_states')->where('company_ref', $company)->lockForUpdate()->first();
            abort_unless($state, 409, 'Chưa có nguồn Planning và phân công đã đồng bộ.');
            $projection = new SourceProjection(json_decode($state->state, true, 512, JSON_THROW_ON_ERROR));
            DB::table('users')->where('id', $user)->lockForUpdate()->firstOrFail();
            $previous = DB::table('tsh_submissions')->where('user_id', $user)->where('request_id', $requestId)->first();
            if ($previous) {
                abort_unless($previous->request_fingerprint === $fingerprint, 409, 'Mã yêu cầu đã dùng cho nội dung khác.');
                return ['submission_id' => (int) $previous->id, 'status' => $previous->status];
            }
            $period = DB::table('tsh_periods')->where('id', $periodId)->lockForUpdate()->first();
            abort_unless($period && $period->company_ref === $company && $period->status === 'open', 409, 'Kỳ không còn mở.');
            $prepared = [];
            foreach ($items as $item) {
                $entry = DB::table('tsh_entries')->where('id', $item['id'])->lockForUpdate()->first();
                abort_unless($entry && (int) $entry->user_id === $user && (int) $entry->period_id === $periodId
                    && $entry->status === 'draft' && (int) $entry->version === (int) $item['version']
                    && (int) $entry->period_version === (int) $period->version, 409, 'Dòng giờ hoặc kỳ đã thay đổi.');
                $assignment = DB::table('tsh_assignments')->where('id', $entry->assignment_id)->lockForUpdate()->first();
                abort_unless($assignment && $assignment->company_ref === $company && (int) $assignment->user_id === $user
                    && $assignment->active && (int) $assignment->version === (int) $entry->assignment_version
                    && $assignment->valid_from <= $entry->work_date && $assignment->valid_until >= $entry->work_date,
                    403, 'Phân công đã hết quyền hoặc thay đổi.');
                $review = $projection->assessEntry($company, (int) $assignment->id, $entry->work_date,
                    (int) $entry->start_minute, (int) $entry->end_minute, $entry->timezone);
                abort_unless($review['status'] !== 'pending', 409, 'Chưa có lịch công bố bao phủ thời gian ghi giờ.');
                $reason = trim($item['reason'] ?? '');
                abort_unless($review['status'] !== 'outside' || $reason !== '', 422, 'Cần giải trình giờ ngoài lịch.');
                $prepared[] = [$entry, $assignment, $review + ['reason' => $reason ?: null]];
            }
            $now = now();
            $id = DB::table('tsh_submissions')->insertGetId([
                'user_id' => $user, 'period_id' => $periodId, 'period_version' => $period->version,
                'request_id' => $requestId, 'request_fingerprint' => $fingerprint, 'submitted_at' => $now,
                'status' => 'pending', 'version' => 1, 'created_at' => $now, 'updated_at' => $now,
            ]);
            foreach ($prepared as [$entry, $assignment, $review]) {
                $version = (int) $entry->version + 1;
                DB::table('tsh_entries')->where('id', $entry->id)->update([
                    'status' => 'submitted', 'version' => $version, 'updated_at' => $now,
                ]);
                DB::table('tsh_submission_lines')->insert([
                    'submission_id' => $id, 'entry_id' => $entry->id, 'entry_version' => $version,
                    'company_ref' => $company, 'project_ref' => $assignment->project_ref,
                    'minutes' => $entry->end_minute - $entry->start_minute, 'billable' => $entry->billable,
                    'status' => 'pending', 'version' => 1, 'planning_review' => json_encode($review, JSON_THROW_ON_ERROR),
                    'created_at' => $now, 'updated_at' => $now,
                ]);
                DB::table('tsh_events')->insert(['entry_id' => $entry->id, 'actor_id' => $user,
                    'action' => 'entry.submitted', 'version' => $version, 'created_at' => $now]);
            }
            return ['submission_id' => (int) $id, 'status' => 'pending'];
        }, 3);
    }
}
