* { box-sizing: border-box }
:root {
    color-scheme: light;
    --ink: #262238;
    --muted: #666277;
    --accent: #6241a4;
    --accent-dark: #4b2b87;
    --accent-soft: #f1ecfa;
    --line: #e4dfec;
    --surface: #fff;
}
body {
    margin: 0;
    background: #f7f5fa;
    color: var(--ink);
    font: 15px/1.55 system-ui, -apple-system, "Segoe UI", sans-serif;
}
a { color: var(--accent); text-decoration: none }
a:hover { text-decoration: underline }
button, input, select, textarea { font: inherit }
button, .button-link { cursor: pointer }
:focus-visible { outline: 3px solid #7954c3; outline-offset: 3px }
.shell { width: min(1180px, calc(100% - 64px)); margin-inline: auto }
.topbar { background: #fff; border-bottom: 1px solid var(--line) }
.navigation { min-height: 68px; display: flex; align-items: center; gap: 18px }
.brand { display: inline-flex; align-items: center; gap: 9px; color: var(--ink); font-size: 21px; font-weight: 750; letter-spacing: -.05em }
.brand:hover { text-decoration: none }
.brand-light { color: var(--accent); font-weight: 600 }
.brand-mark { display: grid; place-items: center; width: 36px; height: 36px; border-radius: 11px; color: #fff; background: var(--accent) }
.brand-mark svg, .empty-icon svg { width: 23px; height: 23px }
.nav-divider { width: 1px; height: 25px; background: var(--line) }
.nav-current { color: var(--accent-dark); font-weight: 700 }
.nav-actions { display: flex; align-items: center; gap: 18px; margin-left: auto }
.nav-link, .nav-button { color: var(--muted); font-size: 14px; font-weight: 600 }
.nav-button { border: 1px solid var(--line); border-radius: 9px; background: #fff; padding: 8px 12px }
.nav-button:hover { background: var(--accent-soft); color: var(--accent-dark) }
.main { padding-block: 32px 64px }
.page-heading, .week-heading, .week-actions, .picker-controls, .journal-heading { display: flex; align-items: center; gap: 14px }
.page-heading, .week-heading, .journal-heading { justify-content: space-between }
.page-heading { align-items: end; margin-bottom: 24px }
h1, h2, h3, p { margin: 0 }
h1, h2, h3 { line-height: 1.25; color: var(--ink) }
h1 { font-size: clamp(29px, 4vw, 42px); letter-spacing: -.045em; font-weight: 750 }
h2 { font-size: 21px; letter-spacing: -.025em }
h3 { font-size: 17px; letter-spacing: -.015em }
.eyebrow, .section-kicker { color: var(--accent); font-size: 12px; font-weight: 750; letter-spacing: .07em; text-transform: uppercase }
.eyebrow { display: flex; align-items: center; gap: 8px; margin-bottom: 8px }
.eyebrow-dot { width: 8px; height: 8px; border-radius: 50%; background: #8d6bc7 }
.subtitle, .muted, .field-hint, .timezone { color: var(--muted) }
.subtitle { margin-top: 6px; font-size: 16px }
.date-picker label, .entry label { font-weight: 650; font-size: 14px }
.picker-controls { gap: 8px; margin-top: 4px }
input, select, textarea {
    display: block;
    width: 100%;
    min-width: 0;
    color: var(--ink);
    border: 1px solid #cfc8dc;
    border-radius: 9px;
    background: #fff;
    padding: 10px 12px;
}
input, select { min-height: 44px }
textarea { resize: vertical; min-height: 88px }
::placeholder { color: #777186 }
.primary, .secondary, .icon-button {
    display: inline-flex;
    justify-content: center;
    align-items: center;
    min-height: 42px;
    padding: 0 15px;
    border: 1px solid transparent;
    border-radius: 9px;
    font-weight: 700;
    white-space: nowrap;
}
.primary { color: #fff; background: var(--accent) }
.primary:hover { background: var(--accent-dark) }
.secondary, .icon-button { color: var(--accent-dark); background: var(--accent-soft) }
.secondary:hover, .icon-button:hover { background: #e7dcf7; text-decoration: none }
.icon-button { width: 38px; min-height: 38px; padding: 0; font-size: 24px; line-height: 1; background: #fff; border-color: var(--line) }
.week-panel, .card, .metric { background: var(--surface); border: 1px solid var(--line); border-radius: 16px; box-shadow: 0 2px 8px #33244908 }
.week-panel { padding: 20px 22px }
.week-heading { flex-wrap: wrap; margin-bottom: 16px }
.section-kicker { margin-bottom: 4px }
.week-actions { flex-wrap: wrap; gap: 7px }
.week-total { color: var(--muted); font-size: 14px; margin-right: 7px }
.week-total b { color: var(--accent-dark); margin-left: 4px }
.week-grid { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 8px }
.day-tile {
    display: flex;
    flex-direction: column;
    gap: 5px;
    min-height: 75px;
    border: 1px solid var(--line);
    border-radius: 11px;
    background: #fbfafd;
    color: var(--ink);
    padding: 11px 12px;
}
.day-tile:hover { border-color: #aa96cf; text-decoration: none }
.day-tile.selected { color: #fff; background: var(--accent); border-color: var(--accent) }
.day-name { display: flex; justify-content: space-between; gap: 5px; align-items: baseline; font-weight: 700 }
.day-name span { color: var(--muted); font-size: 12px; font-weight: 500 }
.day-hours { color: var(--muted); font-size: 13px; font-variant-numeric: tabular-nums }
.selected .day-name span, .selected .day-hours { color: #f0e9ff }
.numbers { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; margin-block: 18px }
.metric { display: flex; align-items: center; gap: 13px; padding: 15px 18px }
.metric-icon { display: grid; place-items: center; width: 42px; height: 42px; flex: 0 0 42px; border-radius: 12px; font-size: 22px; font-weight: 700 }
.total-icon { color: #60419f; background: #eee7fa }
.bill-icon { color: #246f58; background: #e0f3eb }
.internal-icon { color: #895916; background: #fff1d8 }
.metric div > span { color: var(--muted); font-size: 13px; font-weight: 600 }
.metric strong { display: block; font-size: clamp(19px, 2vw, 25px); line-height: 1.3; color: var(--ink); letter-spacing: -.035em; font-variant-numeric: tabular-nums }
.workspace { display: grid; grid-template-columns: minmax(290px, 2fr) minmax(0, 3fr); align-items: start; gap: 18px }
.card { min-width: 0; padding: 22px }
.card-heading { padding-bottom: 16px; border-bottom: 1px solid var(--line) }
.muted { margin-top: 4px; font-size: 14px }
.entry { display: grid; gap: 15px; margin-top: 18px }
.entry label { display: grid; gap: 5px; min-width: 0 }
.hours { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px }
.field-hint { font-size: 12px; line-height: 1.45 }
.count-badge, .tag { display: inline-block; border-radius: 999px; color: var(--accent-dark); background: var(--accent-soft); font-size: 12px; font-weight: 700; padding: 4px 10px }
.entry-row { display: grid; grid-template-columns: minmax(115px, auto) minmax(0, 1fr); gap: 18px; padding: 17px 0; border-bottom: 1px solid var(--line); overflow-wrap: anywhere }
.row-time b, .row-time span { display: block; font-variant-numeric: tabular-nums }
.row-time b { font-size: 14px }
.row-time span, .project-name, .timezone { color: var(--muted); font-size: 13px }
.row-content p { margin-block: 7px; white-space: pre-wrap }
.tags { display: flex; gap: 6px; flex-wrap: wrap; margin-top: 8px }
.tag.neutral { background: #f0eef3; color: var(--muted) }
.empty { display: grid; justify-items: center; gap: 8px; text-align: center; padding: 46px 12px; color: var(--muted) }
.empty-icon { display: grid; place-items: center; width: 48px; height: 48px; border-radius: 15px; background: var(--accent-soft); color: var(--accent) }
.empty-note { margin-top: 16px; color: var(--muted) }
.timezone { margin-top: 15px }
.notice { border-radius: 10px; padding: 12px 15px; margin-bottom: 16px }
.success { color: #185c43; background: #e1f4e9 }
.error { color: #922d31; background: #fce8e8 }
@media (max-width: 900px) {
    .shell { width: calc(100% - 40px) }
    .day-tile { padding: 9px 7px }
    .day-name { flex-direction: column; gap: 0 }
}
@media (max-width: 720px) {
    .shell { width: calc(100% - 28px) }
    .navigation { gap: 9px; min-height: 58px; flex-wrap: wrap; padding-block: 8px }
    .nav-actions { gap: 8px }
    .nav-link, .nav-button, .nav-current { font-size: 12px }
    .brand { font-size: 17px }
    .brand-mark { width: 30px; height: 30px }
    .main { padding-block: 22px 40px }
    .page-heading { align-items: start; flex-direction: column }
    .date-picker { width: 100% }
    .picker-controls input { flex: 1 }
    .week-panel, .card { padding: 15px }
    .week-grid { grid-template-columns: repeat(4, minmax(0, 1fr)) }
    .day-name { flex-direction: row }
    .numbers { grid-template-columns: 1fr; gap: 8px }
    .metric { padding: 10px 13px }
    .metric strong { font-size: 20px }
    .workspace { grid-template-columns: minmax(0, 1fr) }
}
@media (max-width: 350px) {
    .week-grid { grid-template-columns: repeat(3, minmax(0, 1fr)) }
    .entry-row { grid-template-columns: 1fr; gap: 5px }
    .nav-divider, .nav-current { display: none }
}
