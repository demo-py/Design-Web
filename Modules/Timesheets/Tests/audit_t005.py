"""Read the T005 decision register. This checks fields, not the authenticity of approval."""
from datetime import date
from pathlib import Path
import argparse
import re
import sys


REGISTER = Path(__file__).resolve().parents[3] / "docs" / "timesheets" / "T005-decisions.md"
DECISIONS = {f"TSH-RQ-CORE-{i:02}" for i in range(1, 6)} | {
    "TSH-AI-01-RQ-04", "TSH-AI-02-RQ-04",
}
GATES = {"G0 AI-01", "G0 AI-02", "G1 AI-01", "G1 AI-02"}


def table_rows(section):
    return [[cell.strip() for cell in line.strip().strip("|").split("|")]
            for line in section.splitlines() if line.strip().startswith("|")]


def inspect_record(text):
    sections = re.split(r"(?m)^## ", text)
    def section(prefix):
        matches = [s for s in sections if s.startswith(prefix)]
        if len(matches) != 1:
            raise ValueError(f"Missing or duplicate section {prefix}")
        return matches[0]

    proposals = [r[0] for r in table_rows(section("1. ")) if r[0] in DECISIONS]
    if len(proposals) != len(DECISIONS) or set(proposals) != DECISIONS:
        raise ValueError("Decision proposals must cover each teacher requirement code once")
    flows = [r[0] for r in table_rows(section("2. ")) if re.fullmatch(r"TSH-MF-\d{2}", r[0])]
    if len(flows) != 7 or set(flows) != {f"TSH-MF-{i:02}" for i in range(1, 8)}:
        raise ValueError("Acceptance matrix must cover MF-01–MF-07 once")

    rows = {}
    for row in table_rows(section("4. ")):
        if row[0] not in DECISIONS | GATES:
            continue
        if len(row) != 5 or row[0] in rows:
            raise ValueError("Invalid or duplicate approval row")
        key, status, reviewer, when, evidence = row
        if status in {"Đã duyệt", "Từ chối"}:
            if any(v in {"", "Chưa có"} for v in (reviewer, when, evidence)):
                raise ValueError(f"{key}: decision requires reviewer, date and evidence")
            if date.fromisoformat(when).isoformat() != when:
                raise ValueError(f"{key}: date must be YYYY-MM-DD")
        elif status not in {"Chờ xác nhận", "Chờ hồ sơ dữ liệu thật"}:
            raise ValueError(f"{key}: unknown status {status}")
        rows[key] = status
    if set(rows) != DECISIONS | GATES:
        raise ValueError("Approval register is incomplete")
    return rows


def main():
    if hasattr(sys.stdout, "reconfigure"):
        sys.stdout.reconfigure(encoding="utf-8", errors="replace")
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--require-approved", action="store_true",
                        help="Exit 2 until decisions and both G0 entries are approved")
    args = parser.parse_args()
    rows = inspect_record(REGISTER.read_text(encoding="utf-8-sig"))
    required = DECISIONS | {"G0 AI-01", "G0 AI-02"}
    pending = sorted(k for k in required if rows[k] != "Đã duyệt")
    for key, status in rows.items():
        print(f"{key}: {status}")
    print("T005 approval entries pending:", ", ".join(pending) if pending else "none")
    print("G1 is tracked separately; approval evidence requires human verification.")
    return 2 if args.require_approved and pending else 0


if __name__ == "__main__":
    raise SystemExit(main())
