<?php

namespace Modules\Timesheets\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Timesheets\Services\SourceBridge;

final class ApproveLineController
{
    public function __invoke(Request $request, int $line): JsonResponse
    {
        $actor = $request->user();
        $version = (int) $request->validate(['version' => ['required', 'integer', 'min:1']])['version'];

        return DB::transaction(function () use ($line, $actor, $version) {
            $lines = DB::table('tsh_submission_lines');
            $snapshot = (clone $lines)->where('id', $line)->first();
            abort_unless($snapshot, 404);
            foreach ([$snapshot->company_ref, $snapshot->project_ref] as $code) {
                abort_unless(preg_match('/\A[A-Za-z0-9_.-]+\z/', $code), 403);
            }
            $permission = "approve Timesheets {$snapshot->company_ref}/{$snapshot->project_ref}";
            abort_unless($actor->getAllPermissions()->contains(
                fn ($p) => $p->guard_name === 'web' && $p->name === $permission
            ), 403);
            $projection = app(SourceBridge::class)->projection($snapshot->company_ref, true);

            // Serialize reviewers at the parent before changing any line.
            $batch = DB::table('tsh_submissions')->lockForUpdate()->find($snapshot->submission_id);
            $item = (clone $lines)->lockForUpdate()->find($line);
            abort_unless($batch && $item && $item->submission_id === $batch->id
                && $item->company_ref === $snapshot->company_ref && $item->project_ref === $snapshot->project_ref, 409);
            $entry = DB::table('tsh_entries')->lockForUpdate()->find($item->entry_id);
            abort_unless($entry && $batch->user_id === $entry->user_id && $entry->user_id !== $actor->id, 403);

            $assignment = DB::table('tsh_assignments')->lockForUpdate()->find($entry->assignment_id);
            abort_unless($assignment && $assignment->active && $assignment->user_id === $entry->user_id
                && $assignment->company_ref === $item->company_ref && $assignment->project_ref === $item->project_ref
                && $assignment->valid_from <= $entry->work_date && $assignment->valid_until >= $entry->work_date, 403);
            if ($projection !== null) {
                abort_unless(in_array((int) $assignment->id, $projection->assignmentIds($item->company_ref), true)
                    && $projection->canApprove($item->company_ref, (int) $actor->id, $item->project_ref, $entry->work_date), 403);
                $stored = $item->planning_review ? json_decode($item->planning_review, true, 512, JSON_THROW_ON_ERROR) : null;
                $review = $projection->assessEntry($item->company_ref, (int) $assignment->id, $entry->work_date,
                    (int) $entry->start_minute, (int) $entry->end_minute, $entry->timezone);
                abort_unless($stored && $review['status'] !== 'pending'
                    && array_intersect_key($stored, $review) === $review, 409, 'Lịch Planning đã thay đổi. Cần đối soát lại.');
            }
            $period = DB::table('tsh_periods')->lockForUpdate()->find($batch->period_id);
            abort_unless($period && $period->company_ref === $item->company_ref
                && $period->id === $entry->period_id && $period->version === $batch->period_version
                && $entry->period_version === $batch->period_version
                && $period->starts_on <= $entry->work_date && $period->ends_on >= $entry->work_date
                && in_array($period->status, ['open', 'pending'], true)
                && $assignment->version === $entry->assignment_version
                && $item->status === 'pending' && $batch->status === 'pending' && $entry->status === 'submitted'
                && (int) $item->version === $version && $entry->version === $item->entry_version
                && $entry->end_minute - $entry->start_minute === (int) $item->minutes
                && (bool) $item->billable === (bool) $entry->billable, 409);

            $now = now();
            $decision = ['status' => 'approved', 'updated_at' => $now];
            $count = (clone $lines)->where('id', $line)->where('version', $version)->update($decision + [
                'reviewer_id' => $actor->id, 'decided_at' => $now, 'version' => $version + 1,
            ]);
            abort_unless($count === 1, 409);
            $next = $entry->version + 1;
            $count = DB::table('tsh_entries')->where('id', $entry->id)->where('version', $entry->version)
                ->update($decision + ['version' => $next]);
            abort_unless($count === 1, 409);
            DB::table('tsh_events')->insert([
                'entry_id' => $entry->id, 'actor_id' => $actor->id, 'version' => $next,
                'action' => 'entry.approved', 'created_at' => $now,
            ]);
            $siblings = $lines->where('submission_id', $batch->id);
            if (!(clone $siblings)->where('status', 'pending')->exists()) {
                $status = $siblings->where('status', 'returned')->exists() ? 'returned' : 'approved';
                DB::table('tsh_submissions')->where('id', $batch->id)->update([
                    'status' => $status, 'version' => $batch->version + 1, 'updated_at' => $now,
                ]);
            }

            return response()->json(['line' => $line, 'status' => 'approved', 'version' => $version + 1]);
        }, 3);
    }
}
