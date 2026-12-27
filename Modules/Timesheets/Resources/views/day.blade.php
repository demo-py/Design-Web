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
@include('timesheets::header')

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

    @include('timesheets::week')

    @include('timesheets::summary')

    @if(session('saved'))<p class="notice success" role="status">Đã lưu bản nháp cho ngày {{ date('d/m/Y', strtotime($day)) }}.</p>@endif
    @if($errors->any())<p class="notice error" role="alert">{{ $errors->first() }}</p>@endif

    <div class="workspace">
        @include('timesheets::form')
        @include('timesheets::journal')
    </div>
</main>
</body>
</html>
