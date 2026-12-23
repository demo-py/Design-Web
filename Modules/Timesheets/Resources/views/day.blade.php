<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Giờ công của tôi – Timesheets</title>
    <style>@include('timesheets::style')</style>
</head>
<body>
@php
    $clock = static fn ($n) => sprintf('%02d:%02d', intdiv($n, 60) % 24, $n % 60).($n >= 1440 ? ' (+1 ngày)' : '');
    $duration = static fn ($n) => $n < 60 ? $n.' phút' : intdiv($n, 60).' giờ'.($n % 60 ? ' '.($n % 60).' phút' : '');
@endphp
<header><nav class="wrap" aria-label="Điều hướng">
    <a href="{{ url('/') }}" class="brand"><span>ERP</span> Core</a>
    <a href="{{ route('modules.timesheets.examples.index') }}">Bài thực hành</a>
    <form method="post" action="{{ route('logout') }}">@csrf<button class="link">Đăng xuất</button></form>
</nav></header>
<main class="wrap">
    <div class="bar">
        <div><p class="eyebrow">TIMESHEETS</p><h1>Giờ công của tôi</h1></div>
        <form class="picker" method="get" action="{{ route('modules.timesheets.index') }}">
            <label>Ngày làm việc<input type="date" name="day" required value="{{ $day }}"></label>
            <button class="secondary">Xem ngày</button>
        </form>
    </div>
    <section class="numbers" aria-label="Tổng giờ trong ngày">
        <div>Tổng thời gian<strong>{{ $duration($total) }}</strong></div>
        <div>Có thể tính phí<strong>{{ $duration($billable) }}</strong></div>
        <div>Nội bộ<strong>{{ $duration($total - $billable) }}</strong></div>
    </section>
    @if(session('saved'))<p role="status">Đã lưu bản nháp cho ngày {{ date('d/m/Y', strtotime($day)) }}.</p>@endif
    @if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
    <div class="workspace">
        <section class="card">
            <h2>Ghi giờ thủ công</h2>
            @if($assignments->isEmpty())
                <p>Chưa có công việc được phân công cho ngày này. Chọn ngày khác hoặc liên hệ quản lý dự án.</p>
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
                        <label>Bắt đầu<input type="time" name="start" required value="{{ old('start') }}"></label>
                        <label>Kết thúc<input type="time" name="end" required value="{{ old('end') }}"></label>
                    </div>
                    <small>Giờ kết thúc sớm hơn được tính sang hôm sau. Tối đa 12 giờ theo ngày bắt đầu.</small>
                    <label>Mô tả công việc<textarea name="description" rows="3" required maxlength="500" placeholder="Bạn đã làm gì trong khoảng giờ này?">{{ old('description') }}</textarea></label>
                    <label>Loại giờ
                        <select name="billable" required>
                            <option value="">Chọn loại giờ</option>
                            <option value="1" @selected(old('billable') === '1')>Có thể tính phí</option>
                            <option value="0" @selected(old('billable') === '0')>Nội bộ</option>
                        </select>
                    </label>
                    <button>Lưu nháp</button>
                </form>
            @endif
        </section>
        <section class="card">
            <h2>Nhật ký ngày {{ date('d/m/Y', strtotime($day)) }}</h2>
            <small>{{ $entries->count() }} dòng giờ công &nbsp; / &nbsp; {{ config('app.timezone') }}</small>
            @forelse ($entries as $entry)
                @php($task = $assignments->get($entry->assignment_id))
                <article>
                    <div class="line"><b>{{ $clock($entry->start_minute) }} – {{ $clock($entry->end_minute) }}</b><span>{{ $duration($entry->minutes) }}</span></div>
                    <h3>{{ $task?->task_name ?? 'Công việc ngoài phân công hiện tại' }}</h3>
                    <small>{{ $task?->project_name }}</small>
                    <p>{{ $entry->description }}</p>
                    <span class="tag">{{ $entry->status === 'draft' ? 'Nháp' : $entry->status }}</span>
                    <small>{{ $entry->billable ? 'Có thể tính phí' : 'Nội bộ' }}</small>
                </article>
            @empty
                <div class="empty">
                    <svg width="48" height="48" viewBox="0 0 48 48" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><circle cx="24" cy="24" r="19"/><path d="M24 12v12l9 5"/></svg>
                    <h3>Chưa ghi giờ cho ngày này</h3>
                    <p>Các dòng bạn lưu sẽ xuất hiện ở đây theo giờ bắt đầu.</p>
                </div>
            @endforelse
        </section>
    </div>
</main>
</body>
</html>
