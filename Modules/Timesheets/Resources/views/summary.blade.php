<section class="numbers" aria-label="Tổng giờ trong ngày">
    <div class="metric"><span class="metric-icon total-icon" aria-hidden="true">◷</span><div><span>Tổng thời gian</span><strong>{{ $duration($total) }}</strong></div></div>
    <div class="metric"><span class="metric-icon bill-icon" aria-hidden="true">₫</span><div><span>Có thể tính phí</span><strong>{{ $duration($billable) }}</strong></div></div>
    <div class="metric"><span class="metric-icon internal-icon" aria-hidden="true">◇</span><div><span>Nội bộ</span><strong>{{ $duration($total - $billable) }}</strong></div></div>
</section>
