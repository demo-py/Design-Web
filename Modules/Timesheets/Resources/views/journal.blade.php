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
