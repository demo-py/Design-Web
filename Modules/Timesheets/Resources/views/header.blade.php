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
