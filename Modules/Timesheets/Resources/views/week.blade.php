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
