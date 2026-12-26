<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Giờ công của tôi · Timesheets</title>
    <link rel="stylesheet" href="{{ route('modules.timesheets.assets.show', ['file' => 'timesheets.css']) }}">
    <script src="{{ route('modules.timesheets.assets.show', ['file' => 'timesheets.js']) }}" defer></script>
</head>
<body>
@php
    $clock = static fn ($n) => sprintf('%02d:%02d', intdiv($n, 60) % 24, $n % 60).($n >= 1440 ? ' (+1 ngày)' : '');
    $duration = static fn ($n) => $n < 60 ? $n.' phút' : intdiv($n, 60).' giờ'.($n % 60 ? ' '.($n % 60).' phút' : '');
    $statuses = ['draft' => 'Nháp', 'submitted' => 'Chờ duyệt', 'approved' => 'Đã duyệt', 'returned' => 'Trả lại', 'locked' => 'Đã khóa'];
@endphp
<header class="topbar">
    <nav class="shell navigation" aria-label="Điều hướng chính">
        <a href="{{ url('/') }}" class="brand" aria-label="ERP Core">
            <span class="brand-mark" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="12" r="8.5"/><path d="M12 7v5l3.5 2"/></svg>
            </span>
            <span>ERP<span class="brand-light">.Core</span></span>
        </a>
        <span class="nav-divider" aria-hidden="true"></span>
        <span class="nav-current" aria-current="page">Timesheets</span>
        <div class="nav-actions">
            <a class="nav-link" href="{{ route('modules.timesheets.examples.index') }}">Bài thực hành</a>
            <form method="post" action="{{ route('logout') }}">@csrf<button class="nav-button">Đăng xuất</button></form>
        </div>
    </nav>
</header>

<main class="shell main">
    <div class="page-heading">
        <div>
            <p class="eyebrow"><span class="eyebrow-dot"></span> Timesheets / Cá nhân</p>
            <h1>Giờ công của tôi</h1>
            <p class="subtitle">Theo dõi thời gian theo dự án và ghi nhận công việc hằng ngày.</p>
        </div>
        <form class="date-picker" method="get" action="{{ route('modules.timesheets.index') }}">
            <label for="day-picker">Chọn ngày</label>
            <div class="picker-controls">
                <input id="day-picker" type="date" name="day" required value="{{ $day }}">
                <button class="secondary">Xem</button>
            </div>
        </form>
    </div>

    <section class="week-panel" aria-labelledby="week-heading">
        <div class="week-heading">
            <div>
                <p class="section-kicker">Lịch ghi giờ</p>
                <h2 id="week-heading">{{ $weekStart->format($weekStart->year === $weekEnd->year ? 'd/m' : 'd/m/Y') }} – {{ $weekEnd->format('d/m/Y') }}</h2>
            </div>
            <div class="week-actions">
                <span class="week-total">Tổng tuần <b>{{ $duration($weekMinutes) }}</b></span>
                <a class="icon-button" href="{{ route('modules.timesheets.index', ['day' => $weekStart->subWeek()->toDateString()]) }}" aria-label="Tuần trước">‹</a>
                <a class="icon-button" href="{{ route('modules.timesheets.index', ['day' => $weekStart->addWeek()->toDateString()]) }}" aria-label="Tuần sau">›</a>
                <a class="secondary button-link" href="{{ route('modules.timesheets.index', ['day' => $today]) }}">Hôm nay</a>
            </div>
        </div>
        <div class="week-scroll">
            <div class="week-grid" aria-label="Các ngày trong tuần">
                @foreach ($weekDays as $weekDay)
                    <a class="day-tile {{ $weekDay['date'] === $day ? 'selected' : '' }}"
                       href="{{ route('modules.timesheets.index', ['day' => $weekDay['date']]) }}"
                       @if($weekDay['date'] === $day) aria-current="date" @endif
                       aria-label="{{ $weekDay['label'] }} {{ $weekDay['display'] }}, {{ $duration($weekDay['minutes']) }}">
                        <span class="day-name">{{ $weekDay['label'] }} <span>{{ $weekDay['display'] }}</span></span>
                        <span class="day-hours">{{ $duration($weekDay['minutes']) }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    <section class="numbers" aria-label="Tổng giờ trong ngày">
        <div class="metric"><span class="metric-icon total-icon" aria-hidden="true">◷</span><div><span>Tổng thời gian</span><strong>{{ $duration($total) }}</strong></div></div>
        <div class="metric"><span class="metric-icon bill-icon" aria-hidden="true">₫</span><div><span>Có thể tính phí</span><strong>{{ $duration($billable) }}</strong></div></div>
        <div class="metric"><span class="metric-icon internal-icon" aria-hidden="true">◇</span><div><span>Nội bộ</span><strong>{{ $duration($total - $billable) }}</strong></div></div>
    </section>

    @if(session('saved'))<p class="notice success" role="status">Đã lưu bản nháp cho ngày {{ date('d/m/Y', strtotime($day)) }}.</p>@endif
    @if($errors->any())<p class="notice error" role="alert">{{ $errors->first() }}</p>@endif

    <div class="workspace">
        <section class="card" aria-labelledby="entry-heading">
            <div class="card-heading">
                <p class="section-kicker">Nhập liệu</p>
                <h2 id="entry-heading">Ghi giờ thủ công</h2>
                <p class="muted">Thêm một dòng giờ cho ngày đang chọn.</p>
            </div>
            @if($assignments->isEmpty())
                <p class="empty-note">Chưa có công việc được phân công cho ngày này. Chọn ngày khác hoặc liên hệ quản lý dự án.</p>
            @else
                <form class="entry" method="post" action="{{ route('modules.timesheets.entries.store') }}">
                    @csrf
                    <input type="hidden" name="request_id" value="{{ $requestId }}">
                    <input type="hidden" name="day" value="{{ $day }}">
                    <label>Dự án và công việc
                        <select name="assignment" required>
                            <option value="">Chọn công việc</option>
                            @foreach($assignments as $item)
                                @php($key = $item->id.':'.$item->version)
                                <option value="{{ $key }}" @selected(old('assignment') === $key)>{{ $item->project_name }} / {{ $item->task_name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <div class="hours">
                        <label>Bắt đầu<input id="start-time" type="time" name="start" required value="{{ old('start') }}"></label>
                        <label>Kết thúc<input id="end-time" type="time" name="end" required value="{{ old('end') }}"></label>
                    </div>
                    <p class="field-hint">Giờ kết thúc sớm hơn được tính sang hôm sau. Tối đa 12 giờ theo ngày bắt đầu.</p>
                    <output class="duration-preview" for="start-time end-time" aria-live="polite" hidden></output>
                    <label>Mô tả công việc<textarea name="description" rows="3" required maxlength="500" placeholder="Bạn đã làm gì trong khoảng giờ này?">{{ old('description') }}</textarea></label>
                    <label>Loại giờ
                        <select name="billable" required>
                            <option value="">Chọn loại giờ</option>
                            <option value="1" @selected(old('billable') === '1')>Có thể tính phí</option>
                            <option value="0" @selected(old('billable') === '0')>Nội bộ</option>
                        </select>
                    </label>
                    <button class="primary">Lưu nháp</button>
                </form>
            @endif
        </section>

        <section class="card journal" aria-labelledby="journal-heading">
            <div class="card-heading journal-heading">
                <div>
                    <p class="section-kicker">Nhật ký</p>
                    <h2 id="journal-heading">{{ date('d/m/Y', strtotime($day)) }}</h2>
                </div>
                <span class="count-badge">{{ $entries->count() }} dòng</span>
            </div>
            @forelse ($entries as $entry)
                @php($task = $assignments->get($entry->assignment_id))
                <article class="entry-row">
                    <div class="row-time">
                        <b>{{ $clock($entry->start_minute) }} – {{ $clock($entry->end_minute) }}</b>
                        <span>{{ $duration($entry->minutes) }}</span>
                    </div>
                    <div class="row-content">
                        <h3>{{ $task?->task_name ?? 'Công việc ngoài phân công hiện tại' }}</h3>
                        @if($task)<span class="project-name">{{ $task->project_name }}</span>@endif
                        <p>{{ $entry->description }}</p>
                        <div class="tags">
                            <span class="tag">{{ $statuses[$entry->status] ?? $entry->status }}</span>
                            <span class="tag neutral">{{ $entry->billable ? 'Có thể tính phí' : 'Nội bộ' }}</span>
                        </div>
                    </div>
                </article>
            @empty
                <div class="empty">
                    <span class="empty-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><rect x="4" y="3.5" width="16" height="17" rx="3"/><path d="M8 8h8M8 12h8M8 16h5"/></svg>
                    </span>
                    <h3>Chưa ghi giờ cho ngày này</h3>
                    <p>Những dòng giờ bạn lưu sẽ xuất hiện tại đây.</p>
                </div>
            @endforelse
            <p class="timezone">Múi giờ · {{ config('app.timezone') }}</p>
        </section>
    </div>
</main>
</body>
</html>
