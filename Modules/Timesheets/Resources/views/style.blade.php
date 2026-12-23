* { box-sizing: border-box }
body { margin: 0; font: 15px/1.5 system-ui, sans-serif; background: #f4f6fb; color: #18283f }
.wrap { width: min(1100px, 92%); margin: auto }
header { background: white; border-bottom: 1px solid #dde4ee }
nav, .bar, .picker, .line { display: flex; align-items: center; gap: 16px; flex-wrap: wrap }
nav { min-height: 66px; padding: 10px 0 }
.brand { font-weight: 800; font-size: 19px; color: inherit; margin-right: auto }
.brand span, .eyebrow { color: #373dc6 }
a, .link { color: #435472; text-decoration: none; font: 600 14px system-ui; padding: 0; background: none }
a:hover, .link:hover { text-decoration: underline }
main { padding: 34px 0 60px }
.bar, .line { justify-content: space-between }
.picker { align-items: end; gap: 8px }
.picker label { flex: 1 }
.eyebrow { margin: 0; font-weight: 800; letter-spacing: .14em; font-size: 12px }
h1, h2, h3 { margin: 0; line-height: 1.3 }
h1 { font-size: clamp(25px, 4vw, 32px) }
h2 { font-size: 19px; margin-bottom: 6px }
h3 { font-size: 16px; margin-top: 10px }
.numbers, .hours, .workspace { display: grid; gap: 20px }
.numbers { grid-template-columns: repeat(3, 1fr); margin: 24px 0; background: #1b3056; padding: 22px 26px; border-radius: 16px; color: #d6e3fa; font-size: 14px }
.numbers div + div { border-left: 1px solid #47597c; padding-left: 26px }
strong { display: block; font-size: 24px; color: white; font-variant-numeric: tabular-nums }
.workspace { grid-template-columns: minmax(0, 2fr) minmax(0, 3fr); align-items: start }
.card { background: white; border: 1px solid #dce3ef; border-radius: 16px; padding: 24px; overflow-wrap: anywhere }
.entry { display: grid; gap: 16px; margin-top: 20px; grid-template-columns: minmax(0,1fr) }
.hours { grid-template-columns: repeat(2, minmax(0,1fr)); gap: 12px }
label { display: block; font-size: 14px; font-weight: 600; min-width: 0 }
input, select, textarea, button { font: 15px system-ui; color: inherit; border-radius: 8px }
input, select, textarea { display: block; width: 100%; min-width: 0; margin-top: 5px; background: white; border: 1px solid #aab7ca; padding: 10px; min-height: 44px; resize: vertical }
button { background: #4145c9; border: none; font-weight: 600; color: white; padding: 0 16px; min-height: 44px; cursor: pointer }
button:not(.link):hover { background: #292f98; color: white }
.secondary { color: #333ca4; background: #e1e6fc }
:focus-visible { outline: 3px solid #6873e9; outline-offset: 2px }
small, .empty { color: #556884; font-size: 14px }
.empty { text-align: center; padding: 55px 0 }
.empty svg, .line { color: #3944bf }
article { border-top: 1px solid #e0e6ef; padding: 18px 0 6px; margin-top: 16px }
article p { white-space: pre-wrap; margin: 8px 0 12px }
.tag { color: #2a4384; background: #e7edff; border-radius: 6px; padding: 3px 9px; font-size: 13px; margin-right: 6px }
[role=status], [role=alert] { color: #17603b; background: #def7ea; padding: 12px; border-radius: 8px }
[role=alert] { background: #ffebe8; color: #9d2626 }
@media (max-width: 760px) {
    nav { gap: 10px }
    nav a, .link { font-size: 13px }
    .workspace, .numbers { grid-template-columns: minmax(0,1fr) }
    .numbers { gap: 8px; padding: 14px 16px }
    .numbers div { display: flex; justify-content: space-between; align-items: center; gap: 4px }
    .numbers div + div { padding: 0; border: 0 }
    strong { font-size: 16px }
    .card { padding: 16px }
    .picker { width: 100% }
    .picker button { padding: 0 10px }
    .hours { grid-template-columns: 1fr }
    input { padding: 7px }
}
