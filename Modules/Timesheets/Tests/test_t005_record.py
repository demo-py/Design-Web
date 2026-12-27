"""Verify T005 traceability and prevent incomplete approval records being counted."""
import unittest
import re

from audit_t005 import inspect_record, REGISTER


class T005RecordTests(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.text = REGISTER.read_text(encoding="utf-8-sig")

    def with_core_01(self, status, reviewer, when, evidence):
        row = f"| TSH-RQ-CORE-01 | {status} | {reviewer} | {when} | {evidence} |"
        return re.sub(r"(?m)^\| TSH-RQ-CORE-01 \|.*$", lambda _: row, self.text)

    def test_register_covers_decisions_flows_and_gates(self):
        rows = inspect_record(self.text)
        self.assertEqual(len(rows), 11)

    def test_approval_requires_reviewer_date_and_evidence(self):
        changed = self.with_core_01("Đã duyệt", "Chưa có", "Chưa có", "Chưa có")
        self.assertNotEqual(changed, self.text)
        with self.assertRaises(ValueError):
            inspect_record(changed)

    def test_complete_approval_record_is_read(self):
        changed = self.with_core_01("Đã duyệt", "Reviewer", "2026-12-26", "demo-minutes")
        self.assertEqual(inspect_record(changed)["TSH-RQ-CORE-01"], "Đã duyệt")

    def test_invalid_approval_date_is_rejected(self):
        changed = self.with_core_01("Đã duyệt", "Reviewer", "2026-02-31", "demo-minutes")
        with self.assertRaises(ValueError):
            inspect_record(changed)

    def test_missing_flow_or_decision_is_rejected(self):
        with self.assertRaises(ValueError):
            inspect_record(self.text.replace("| TSH-MF-07 |", "| TSH-MF-99 |"))
        with self.assertRaises(ValueError):
            inspect_record(self.text.replace("| TSH-AI-02-RQ-04 |", "| TSH-AI-02-RQ-99 |"))


if __name__ == "__main__":
    unittest.main()
