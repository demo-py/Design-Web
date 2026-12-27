<?php
// Isolated SQLite integration checks. Run from ERP.Core with the Timesheets module installed.
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Modules\Timesheets\Services\BillingReconciliationService;
use Modules\Timesheets\Services\InvoicingClient;
use Modules\Timesheets\Services\DraftEntries;
use Spatie\Permission\Models\Permission;

require __DIR__.'/bootstrap.php';

$reviewer = $other;
foreach (['approve', 'export', 'report', 'reconcile'] as $action) {
    $reviewer->givePermissionTo(Permission::findOrCreate("$action Timesheets C1/P1", 'web'));
}
$batch = DB::table('tsh_submissions')->insertGetId([
    'user_id' => $owner->id, 'period_id' => $period, 'period_version' => 1,
    'request_id' => (string) Str::uuid(), 'submitted_at' => now(), 'status' => 'approved',
]);
$entries = [];
foreach ([['09:00', '11:00', true], ['11:00', '12:00', false]] as [$start, $end, $billable]) {
    $uuid = (string) Str::uuid();
    app(DraftEntries::class)->create($owner->id, [
        'assignment_id' => 1, 'assignment_version' => 1, 'day' => '2026-12-23',
        'start' => $start, 'end' => $end, 'billable' => $billable,
        'description' => 'Fixture', 'request_id' => $uuid,
    ]);
    $id = DB::table('tsh_entries')->where('request_id', $uuid)->value('id');
    DB::table('tsh_entries')->where('id', $id)->update(['status' => 'approved', 'version' => 3]);
    $entries[] = $id;
    DB::table('tsh_submission_lines')->insert([
        'submission_id' => $batch, 'entry_id' => $id, 'entry_version' => 2,
        'company_ref' => 'C1', 'project_ref' => 'P1', 'minutes' => $billable ? 120 : 60,
        'billable' => $billable, 'status' => 'approved',
    ]);
}
$service = new BillingReconciliationService();
$contract = ['ref' => 'H1', 'version' => 'v1', 'rate' => 120000, 'currency' => 'VND'];
$request = (string) Str::uuid();
try {
    $service->requestCorrection('C1', $entries[0], 3, $owner->id, 600, 'Vượt giới hạn', (string) Str::uuid());
    check(false, 'daily limit enforced');
} catch (RuntimeException $e) {
    check(str_contains($e->getMessage(), 'giới hạn'), 'daily limit enforced');
}
foreach ([-120, -121] as $delta) {
    try {
        $service->requestCorrection('C1', $entries[0], 3, $owner->id, $delta, 'Kiểm tra giới hạn', (string) Str::uuid());
        check(false, 'T011 zero or negative effective time blocked');
    } catch (RuntimeException $e) {
        check(str_contains($e->getMessage(), 'lớn hơn 0'), 'T011 zero or negative effective time blocked');
    }
}
$pending = $service->requestCorrection('C1', $entries[0], 3, $owner->id, -10, 'Kiểm tra lại', (string) Str::uuid());
$pendingSummary = $service->buildPeriodReportSummary('C1', 'P1', $period, $reviewer->id);
check($pendingSummary['original_minutes'] === 180 && $pendingSummary['applied_correction_minutes'] === 0
    && $pendingSummary['pending_correction_minutes'] === -10 && $pendingSummary['effective_minutes'] === 180,
    'T011 report separates original, applied, pending and effective minutes');
DB::table('tsh_corrections')->where('id', $pending['id'])->update(['delta_minutes' => -120]);
try {
    $service->approveCorrection('C1', $pending['id'], $reviewer->id, 1);
    check(false, 'T011 approval rechecks positive effective time');
} catch (RuntimeException $e) {
    check(str_contains($e->getMessage(), 'lớn hơn 0'), 'T011 approval rechecks positive effective time');
}
DB::table('tsh_corrections')->where('id', $pending['id'])->update(['delta_minutes' => -10]);
try {
    $service->handoffBillableHours($request, 'C1', 'P1', $period, $reviewer->id, $entries, $contract);
    check(false, 'handoff blocked while correction pending');
} catch (RuntimeException $e) {
    check(str_contains($e->getMessage(), '409'), 'handoff blocked while correction pending');
}
try {
    $service->rejectCorrection('C1', $pending['id'], $owner->id, 1, 'Từ chối');
    check(false, 'unauthorized correction rejection blocked');
} catch (RuntimeException $e) {
    check(str_contains($e->getMessage(), '403'), 'unauthorized correction rejection blocked');
}
try {
    $service->rejectCorrection('C1', $pending['id'], $reviewer->id, 1, '  ');
    check(false, 'rejection requires reason');
} catch (RuntimeException $e) {
    check(str_contains($e->getMessage(), 'lý do'), 'rejection requires reason');
}
$rejected = $service->rejectCorrection('C1', $pending['id'], $reviewer->id, 1, 'Đã đối chiếu, giờ đúng');
check($rejected['status'] === 'rejected' && $rejected['decision_reason'] === 'Đã đối chiếu, giờ đúng'
    && $rejected['reviewer_id'] === $reviewer->id, 'rejection records reason and reviewer');
try {
    $service->approveCorrection('C1', $pending['id'], $reviewer->id, 1);
    check(false, 'rejected correction cannot be approved');
} catch (RuntimeException $e) {
    check(str_contains($e->getMessage(), '409'), 'rejected correction cannot be approved');
}
try {
    $service->handoffBillableHours($request, 'C1', 'P1', $period, $owner->id, $entries, $contract);
    check(false, 'unauthorized export blocked');
} catch (RuntimeException $e) {
    check(str_contains($e->getMessage(), '403'), 'unauthorized export blocked');
}
try {
    $service->handoffBillableHours((string) Str::uuid(), 'C1', 'P1', $period, $reviewer->id, [$entries[0], 999999], $contract);
    check(false, 'out-of-scope entry rejected');
} catch (RuntimeException $e) {
    check(str_contains($e->getMessage(), '403'), 'out-of-scope entry rejected');
}
$handoff = $service->handoffBillableHours($request, 'C1', 'P1', $period, $reviewer->id, $entries, $contract);
check($handoff['total_minutes'] === 120, 'T014 excludes internal time');
$pendingReport = $service->buildPeriodReportSummary('C1', 'P1', $period, $reviewer->id);
check($pendingReport['reserved_minutes'] === 120 && $pendingReport['transferred_minutes'] === 0
    && $pendingReport['available_billable_minutes'] === 0, 'T015 separates pending reservations from confirmed hours');
try {
    $service->buildPeriodReportSummary('C1', 'P2', $period, $reviewer->id);
    check(false, 'cross-project report blocked');
} catch (RuntimeException $e) {
    check(str_contains($e->getMessage(), '403'), 'cross-project report blocked');
}
$retry = $service->handoffBillableHours($request, 'C1', 'P1', $period, $reviewer->id, $entries, $contract);
check($retry['idempotent_hit'] && $retry['batch_id'] === $handoff['batch_id'], 'T014 retry does not duplicate');
try {
    $service->handoffBillableHours($request, 'C1', 'P1', $period, $reviewer->id, $entries, array_merge($contract, ['rate' => 1]));
    check(false, 'changed payload rejected');
} catch (RuntimeException $e) {
    check(str_contains($e->getMessage(), '409'), 'changed payload rejected');
}
try {
    $service->handoffBillableHours($request, 'C1', 'P1', $period, $reviewer->id, [$entries[0]], $contract);
    check(false, 'changed selection rejected');
} catch (RuntimeException $e) {
    check(str_contains($e->getMessage(), '409'), 'changed selection rejected');
}
// HTTP contract test only. No external Invoicing system is contacted.
$client = new InvoicingClient($service);
config(['timesheets_invoicing.enabled' => false]);
try {
    $client->sendBatch('C1', 'P1', $handoff['batch_id'], $reviewer->id);
    check(false, 'disabled client blocked');
} catch (RuntimeException $e) {
    check(str_contains($e->getMessage(), 'cấu hình'), 'disabled client blocked');
}
config(['timesheets_invoicing' => ['enabled' => true, 'endpoint' => 'https://invoicing.example.test/batches',
    'token' => 'test-only-token', 'timeout_seconds' => 5]]);
$mode = 'mismatch';
$calls = [];
$invoiceRef = 'INV8';
Http::fake(function ($httpRequest) use (&$mode, &$calls, &$invoiceRef) {
    $body = json_decode($httpRequest->body(), true, 512, JSON_THROW_ON_ERROR);
    $calls[] = ['body' => $body, 'url' => $httpRequest->url(), 'idempotency' => $httpRequest->hasHeader('Idempotency-Key', $body['request_id']),
        'auth' => $httpRequest->hasHeader('Authorization', 'Bearer test-only-token')];
    if ($mode === 'timeout') {
        throw new \Illuminate\Http\Client\ConnectionException('Simulated timeout');
    }
    if ($mode === 'unavailable') {
        return Http::response([], 503);
    }
    $ack = ['request_id' => $body['request_id'], 'company_ref' => $body['company_ref'],
        'project_ref' => $body['project_ref'], 'status' => 'confirmed', 'invoice_ref' => $invoiceRef,
        'invoice_version' => 1, 'lines' => array_map(fn ($line) => [
            'allocation_id' => $line['allocation_id'], 'invoice_line_ref' => 'IL-'.$line['allocation_id'],
            'minutes' => $line['minutes'], 'entry_version' => $line['entry_version'],
            'rate_version' => $line['rate_version'],
        ], $body['lines'])];
    if ($mode === 'mismatch') {
        $ack['request_id'] = 'wrong';
    } elseif ($mode === 'pending') {
        $ack['status'] = 'pending_confirmation';
    } elseif ($mode === 'missing_lines') {
        $ack['lines'] = [];
    } elseif ($mode === 'wrong_minutes') {
        $ack['lines'][0]['minutes']++;
    } elseif ($mode === 'wrong_version') {
        $ack['lines'][0]['entry_version']++;
    } elseif ($mode === 'wrong_rate') {
        $ack['lines'][0]['rate_version'] = 'wrong';
    } elseif ($mode === 'missing_invoice_version') {
        unset($ack['invoice_version']);
    } elseif ($mode === 'missing_line_ref') {
        unset($ack['lines'][0]['invoice_line_ref']);
    }
    return Http::response($ack, 200);
});
try {
    $client->sendBatch('C1', 'P1', $handoff['batch_id'], $reviewer->id);
    check(false, 'mismatched acknowledgement rejected');
} catch (RuntimeException $e) {
    check(str_contains($e->getMessage(), 'không khớp')
        && DB::table('tsh_billing_batches')->find($handoff['batch_id'])->status === 'pending_confirmation',
        'mismatched acknowledgement rejected');
}
foreach (['timeout', 'unavailable', 'missing_lines', 'wrong_minutes', 'wrong_version', 'wrong_rate',
    'missing_invoice_version', 'missing_line_ref'] as $mode) {
    try {
        $client->sendBatch('C1', 'P1', $handoff['batch_id'], $reviewer->id);
        check(false, "$mode must be rejected");
    } catch (RuntimeException $e) {
        check(DB::table('tsh_billing_batches')->find($handoff['batch_id'])->status === 'pending_confirmation',
            "$mode keeps batch pending");
    }
}
$mode = 'pending';
check($client->sendBatch('C1', 'P1', $handoff['batch_id'], $reviewer->id)['status'] === 'pending_confirmation',
    'pending acknowledgement keeps reservation');
$mode = 'confirmed';
$result = $client->sendBatch('C1', 'P1', $handoff['batch_id'], $reviewer->id);
check($result['invoice_ref'] === 'INV8' && $result['status'] === 'confirmed', 'verified acknowledgement recorded');
check(DB::table('tsh_billing_batches')->find($handoff['batch_id'])->invoice_version == 1
    && DB::table('tsh_billing_lines')->where('batch_id', $handoff['batch_id'])->whereNotNull('invoice_line_ref')->exists(),
    'invoice version and line references stored');
check($calls[0]['idempotency'] && $calls[0]['auth'] && count($calls[0]['body']['lines']) === 1
    && $calls[0]['body']['lines'][0]['minutes'] === 120
    && $calls[0]['body']['lines'][0]['entry_id'] === $entries[0]
    && $calls[0]['body']['lines'][0]['entry_version'] === 2, 'client sends scoped source and billable payload with idempotency key');
$callCount = count($calls);
$client->sendBatch('C1', 'P1', $handoff['batch_id'], $reviewer->id);
check(count($calls) === $callCount, 'confirmed batch does not send again');
$correctionRequest = (string) Str::uuid();
$correction = $service->requestCorrection('C1', $entries[0], 3, $owner->id, -30, 'Trùng giờ', $correctionRequest);
$correctionRetry = $service->requestCorrection('C1', $entries[0], 3, $owner->id, -30, 'Trùng giờ', $correctionRequest);
check($correctionRetry['id'] === $correction['id'], 'T011 correction retry does not duplicate');
try {
    $service->requestCorrection('C1', $entries[0], 3, $owner->id, -15, 'Trùng giờ', $correctionRequest);
    check(false, 'changed correction payload rejected');
} catch (RuntimeException $e) {
    check(str_contains($e->getMessage(), '409'), 'changed correction payload rejected');
}
$approved = $service->approveCorrection('C1', $correction['id'], $reviewer->id, 1);
check($approved['status'] === 'reconciling' && $approved['invoice_ref'] === 'INV8', 'T013 invoice correction waits for reconciliation');
check((int) DB::table('tsh_submission_lines')->where('entry_id', $entries[0])->value('minutes') === 120, 'original snapshot unchanged');
$internalCorrection = $service->requestCorrection('C1', $entries[1], 3, $owner->id, -30, 'Sai thời lượng', (string) Str::uuid());
$internalApproved = $service->approveCorrection('C1', $internalCorrection['id'], $reviewer->id, 1);
check($internalApproved['status'] === 'applied', 'T013 applies unbilled correction');
$summary = $service->buildPeriodReportSummary('C1', 'P1', $period, $reviewer->id);
check($summary['approved_minutes'] === 150 && $summary['internal_approved_minutes'] === 30
    && $summary['billable_approved_minutes'] === 120 && $summary['transferred_minutes'] === 120,
    'T015 reports effective and transferred minutes separately');
check($summary['original_minutes'] === 180 && $summary['applied_correction_minutes'] === -30
    && $summary['pending_correction_minutes'] === -30 && $summary['effective_minutes'] === 150,
    'T011 report separates applied and reconciling corrections');

function billingVisit($user, string $method, string $path, array $data = [])
{
    global $kernel;
    Auth::forgetGuards();
    if ($user) {
        Auth::guard('web')->setUser($user);
    }
    return $kernel->handle(Request::create('http://localhost/modules/timesheets'.$path, $method, $data,
        [], [], ['HTTP_ACCEPT' => 'application/json']));
}
$reportPath = "/companies/C1/projects/P1/periods/$period/report";
check(billingVisit(null, 'GET', $reportPath)->getStatusCode() === 401, 'guest report denied');
check(billingVisit($owner, 'GET', $reportPath)->getStatusCode() === 403, 'report requires scoped permission');
$reviewer->givePermissionTo($permission);
$response = billingVisit($reviewer, 'GET', $reportPath);
check($response->getStatusCode() === 200 && $response->getData(true)['approved_minutes'] === 150
    && !str_contains($response->getContent(), 'Fixture'), 'report HTTP returns scoped aggregates without private notes');
$response = billingVisit($owner, 'POST', "/companies/C1/entries/{$entries[1]}/corrections", [
    'entry_version' => 3, 'delta_minutes' => -1, 'reason' => 'Kiểm tra', 'request_id' => (string) Str::uuid(),
]);
check($response->getStatusCode() === 200 && $response->getData(true)['status'] === 'pending', 'owner requests correction over HTTP');
$id = $response->getData(true)['id'];
$response = billingVisit($reviewer, 'POST', "/companies/C1/corrections/$id/reject", [
    'version' => 1, 'reason' => 'Giữ nguyên',
]);
check($response->getStatusCode() === 200 && $response->getData(true)['decision_reason'] === 'Giữ nguyên', 'reviewer rejects over HTTP with reason');

// T011 acceptance example: an invoiced eight-hour line is corrected to six hours.
$entryRequest = (string) Str::uuid();
app(DraftEntries::class)->create($owner->id, [
    'assignment_id' => 1, 'assignment_version' => 1, 'day' => '2026-12-24',
    'start' => '08:00', 'end' => '16:00', 'billable' => true,
    'description' => 'T011 fixture', 'request_id' => $entryRequest,
]);
$eight = DB::table('tsh_entries')->where('request_id', $entryRequest)->value('id');
DB::table('tsh_entries')->where('id', $eight)->update(['status' => 'approved', 'version' => 3]);
DB::table('tsh_submission_lines')->insert([
    'submission_id' => $batch, 'entry_id' => $eight, 'entry_version' => 2, 'company_ref' => 'C1',
    'project_ref' => 'P1', 'minutes' => 480, 'billable' => true, 'status' => 'approved',
]);
$eightBatch = $service->handoffBillableHours((string) Str::uuid(), 'C1', 'P1', $period, $reviewer->id, [$eight], $contract);
$sendPath = "/companies/C1/projects/P1/billing-batches/{$eightBatch['batch_id']}/send";
$before = count($calls);
check(billingVisit(null, 'POST', $sendPath)->getStatusCode() === 401, 'T012 send requires authentication');
check(billingVisit($owner, 'POST', $sendPath)->getStatusCode() === 403 && count($calls) === $before,
    'T012 unauthorized sender cannot call Invoicing');
check(billingVisit($reviewer, 'POST', str_replace('/P1/', '/P2/', $sendPath))->getStatusCode() === 403
    && count($calls) === $before, 'T012 cross-project send blocked');
config(['timesheets_invoicing.enabled' => false]);
check(billingVisit($reviewer, 'POST', $sendPath)->getStatusCode() === 503 && count($calls) === $before,
    'T012 disabled integration returns 503 without sending');
config(['timesheets_invoicing.enabled' => true]);
$mode = 'unavailable';
check(billingVisit($reviewer, 'POST', $sendPath)->getStatusCode() === 502
    && DB::table('tsh_billing_batches')->find($eightBatch['batch_id'])->status === 'pending_confirmation',
    'T012 upstream failure returns 502 and keeps reservation');
$mode = 'confirmed';
$invoiceRef = 'INV-T011';
$sent = billingVisit($reviewer, 'POST', $sendPath, ['endpoint' => 'https://ignored.example.test']);
check($sent->getStatusCode() === 200 && $sent->getData(true)['invoice_ref'] === 'INV-T011',
    'T012 authenticated route confirms stored batch via client');
check($calls[array_key_last($calls)]['url'] === 'https://invoicing.example.test/batches',
    'T012 ignores endpoint supplied by caller');
$before = count($calls);
check(billingVisit($reviewer, 'POST', $sendPath)->getStatusCode() === 200 && count($calls) === $before,
    'T012 repeated route call does not resend confirmed batch');
$eightCorrection = $service->requestCorrection('C1', $eight, 3, $owner->id, -120, 'Đối chiếu lại giờ', (string) Str::uuid());
$decision = $service->approveCorrection('C1', $eightCorrection['id'], $reviewer->id, 1);
check($decision['status'] === 'reconciling' && $decision['invoice_ref'] === 'INV-T011'
    && $decision['original_minutes'] === 480 && $decision['delta_minutes'] === -120,
    'T011 invoiced correction retains original and waits for credit note');
check((int) DB::table('tsh_submission_lines')->where('entry_id', $eight)->value('minutes') === 480,
    'T011 original 480 minutes remain unchanged');
rollbackModule();
echo "$checks checks passed.\n";
