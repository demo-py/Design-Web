<?php

namespace Modules\Timesheets\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Modules\Timesheets\Services\DraftEntries;

final class EntryController
{
    public function index(Request $request, DraftEntries $drafts): View
    {
        $user = $request->user()->getKey();
        $day = $request->query('day', today()->toDateString());
        abort_unless(is_string($day) && validator(['day' => $day], ['day' => 'required|date_format:Y-m-d'])->passes(), 422);

        $assignments = $drafts->assignments($user, $day)->orderBy('project_name')->orderBy('task_name')->get();
        $entries = $drafts->forDay($user, $day)->orderBy('start_minute')->get();
        $total = 0;
        $billable = 0;
        foreach ($entries as $entry) {
            $entry->minutes = $entry->end_minute - $entry->start_minute;
            $total += $entry->minutes;
            if ($entry->billable) {
                $billable += $entry->minutes;
            }
        }

        $weekStart = CarbonImmutable::parse($day, config('app.timezone'))->startOfWeek(CarbonImmutable::MONDAY);
        $weekEnd = $weekStart->addDays(6);
        $minutesByDay = $drafts->minutesByDay($user, $weekStart->toDateString(), $weekEnd->toDateString());
        $weekDays = [];
        foreach (['T2', 'T3', 'T4', 'T5', 'T6', 'T7', 'CN'] as $offset => $label) {
            $date = $weekStart->addDays($offset);
            $weekDays[] = [
                'date' => $date->toDateString(), 'label' => $label,
                'display' => $date->format('d/m'), 'minutes' => (int) $minutesByDay->get($date->toDateString(), 0),
            ];
        }

        return view('timesheets::day', [
            'day' => $day, 'assignments' => $assignments->keyBy('id'), 'entries' => $entries,
            'total' => $total, 'billable' => $billable, 'requestId' => (string) Str::uuid(),
            'weekDays' => $weekDays, 'weekStart' => $weekStart, 'weekEnd' => $weekEnd,
            'weekMinutes' => (int) $minutesByDay->sum(), 'today' => today()->toDateString(),
        ]);
    }

    public function store(Request $request, DraftEntries $drafts): RedirectResponse
    {
        $data = $request->validate([
            'day' => ['required', 'date_format:Y-m-d'],
            'assignment' => ['required', 'string', 'regex:/^[1-9][0-9]{0,17}:[1-9][0-9]{0,9}$/D'],
            'start' => ['required', 'date_format:H:i'],
            'end' => ['required', 'date_format:H:i'],
            'description' => ['required', 'string', 'max:500'],
            'billable' => ['required', 'boolean'],
            'request_id' => ['required', 'uuid'],
        ], [
            'required' => 'Vui lòng nhập :attribute.',
            'date_format' => 'Vui lòng kiểm tra định dạng :attribute.',
            'assignment.regex' => 'Hãy chọn lại công việc được phân công.',
            'description.max' => 'Mô tả tối đa 500 ký tự.',
            'billable.boolean' => 'Hãy chọn loại giờ hợp lệ.',
            'request_id.uuid' => 'Mã yêu cầu không hợp lệ. Hãy tải lại trang.',
        ], [
            'day' => 'ngày', 'start' => 'giờ bắt đầu', 'end' => 'giờ kết thúc',
            'description' => 'mô tả', 'assignment' => 'công việc', 'billable' => 'loại giờ',
        ]);
        [$data['assignment_id'], $data['assignment_version']] = explode(':', $data['assignment']);
        $drafts->create($request->user()->getKey(), $data);

        return to_route('modules.timesheets.index', ['day' => $data['day']])->with('saved', true);
    }
}
