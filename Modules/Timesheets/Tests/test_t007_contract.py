"""Checks the proposed T007 reference contract, using synthetic data only."""
import copy
import json
from pathlib import Path
import re
import unittest
from uuid import UUID

from t007_contract import ContractError, Reconcile, ReferenceContract, schedule_response


def event(kind, number, source_ref, payload, version=1, company="C1"):
    return dict(schema_version=1, event_id=str(UUID(int=number)), company_ref=company,
                source_ref=source_ref, source_version=version,
                occurred_at="2026-12-28T09:00:00+07:00", correlation_id=f"req-{number}",
                type=kind, payload=payload)


def employee(ref="EMP-1", user=1, active=True):
    return dict(employee_ref=ref, user_id=user, active=active, effective_from="2026-01-01",
                effective_to="2027-12-31", timezone="Asia/Ho_Chi_Minh")


def assignment(emp="EMP-1", active=True):
    return dict(assignment_ref="ASG-1", employee_ref=emp, project_ref="P1", task_ref="T1",
                project_name="Dự án mẫu", task_name="Công việc mẫu", valid_from="2026-12-28",
                valid_until="2027-01-03", active=active)


class T007ContractTests(unittest.TestCase):
    def setUp(self):
        self.contract = ReferenceContract()
        self.emp = event("employee.changed", 1, "EMP-1", employee())
        self.asg = event("assignment.changed", 2, "ASG-1", assignment())
        self.contract.apply("Employees", "C1", self.emp)
        self.contract.apply("Project", "C1", self.asg)

    def test_record_valid_assignment(self):
        self.assertTrue(self.contract.can_record("C1", "EMP-1", "ASG-1", "2026-12-28"))

    def test_tenant_isolation(self):
        self.assertFalse(self.contract.can_record("C2", "EMP-1", "ASG-1", "2026-12-28"))
        with self.assertRaises(ContractError):
            self.contract.apply("Project", "C2", self.asg)

    def test_wrong_source_and_unknown_event(self):
        with self.assertRaises(ContractError):
            self.contract.apply("Employees", "C1", self.asg)
        unknown = dict(self.asg, type="unknown")
        with self.assertRaises(ContractError):
            self.contract.apply(None, "C1", unknown)

    def test_duplicate_is_idempotent(self):
        self.assertEqual(self.contract.apply("Project", "C1", self.asg), "duplicate")
        self.assertEqual(len(self.contract.assignments), 1)

    def test_reused_event_id_conflicts(self):
        changed = copy.deepcopy(self.asg)
        changed["payload"]["task_ref"] = "T2"
        with self.assertRaises(Reconcile):
            self.contract.apply("Project", "C1", changed)

    def test_out_of_order_does_not_mutate(self):
        changed = event("assignment.changed", 3, "ASG-1", assignment(active=False), version=3)
        with self.assertRaises(Reconcile):
            self.contract.apply("Project", "C1", changed)
        self.assertTrue(self.contract.can_record("C1", "EMP-1", "ASG-1", "2026-12-28"))

    def test_revoke_assignment(self):
        changed = event("assignment.changed", 3, "ASG-1", assignment(active=False), version=2)
        self.contract.apply("Project", "C1", changed)
        self.assertFalse(self.contract.can_record("C1", "EMP-1", "ASG-1", "2026-12-28"))

    def test_revoke_employee(self):
        changed = event("employee.changed", 3, "EMP-1", employee(active=False), version=2)
        self.contract.apply("Employees", "C1", changed)
        self.assertFalse(self.contract.can_record("C1", "EMP-1", "ASG-1", "2026-12-28"))

    def test_effective_dates_and_wrong_employee(self):
        self.assertFalse(self.contract.can_record("C1", "EMP-1", "ASG-1", "2026-12-27"))
        self.assertFalse(self.contract.can_record("C1", "EMP-1", "ASG-1", "2027-01-04"))
        self.assertFalse(self.contract.can_record("C1", "EMP-2", "ASG-1", "2026-12-28"))

    def test_missing_employee_mapping(self):
        changed = event("assignment.changed", 3, "ASG-1", assignment("EMP-2"), version=2)
        with self.assertRaises(Reconcile):
            self.contract.apply("Project", "C1", changed)

    def test_ambiguous_user_mapping(self):
        changed = event("employee.changed", 3, "EMP-2", employee("EMP-2", 1))
        with self.assertRaises(ContractError):
            self.contract.apply("Employees", "C1", changed)

    def test_invalid_date_and_offset(self):
        changed = event("assignment.changed", 3, "ASG-1", assignment(), version=2)
        changed["payload"]["valid_until"] = "2026-12-01"
        with self.assertRaises(ContractError):
            self.contract.apply("Project", "C1", changed)
        changed["payload"] = assignment()
        changed["occurred_at"] = "2026-12-28T09:00:00"
        with self.assertRaises(ContractError):
            self.contract.apply("Project", "C1", changed)

    def test_manager_scope_expiry_and_revocation(self):
        self.contract.apply("Employees", "C1", event("employee.changed", 3, "M-1", employee("M-1", 2)))
        payload = dict(user_id=2, company_ref="C1", project_ref="P1", active=True,
                       valid_from="2026-12-28", valid_until="2027-01-03")
        self.contract.apply("Project", "C1", event("manager.changed", 4, "MGR-1", payload))
        self.assertTrue(self.contract.can_approve("C1", 2, "P1", "2026-12-28"))
        self.assertFalse(self.contract.can_approve("C2", 2, "P1", "2026-12-28"))
        self.assertFalse(self.contract.can_approve("C1", 2, "P2", "2026-12-28"))
        self.assertFalse(self.contract.can_approve("C1", 2, "P1", "2027-01-04"))
        payload["active"] = False
        self.contract.apply("Project", "C1", event("manager.changed", 5, "MGR-1", payload, version=2))
        self.assertFalse(self.contract.can_approve("C1", 2, "P1", "2026-12-28"))

    def test_manager_tenant_mismatch(self):
        p = dict(user_id=1, company_ref="C2", project_ref="P1", active=True,
                 valid_from="2026-12-28", valid_until="2027-01-03")
        with self.assertRaises(ContractError):
            self.contract.apply("Project", "C1", event("manager.changed", 3, "MGR-1", p))

    def test_planning_intervals_across_midnight(self):
        p = dict(employee_ref="EMP-1", company_ref="C1", revision=1, timezone="Asia/Ho_Chi_Minh",
                 absence=False, intervals=[dict(start="2026-12-28T23:00:00+07:00",
                                               end="2026-12-29T01:00:00+07:00")])
        self.assertEqual(schedule_response(p), p)
        p["intervals"].append(dict(start="2026-12-29T00:59:00+07:00", end="2026-12-29T02:00:00+07:00"))
        with self.assertRaises(ContractError):
            schedule_response(p)

    def test_documented_assignment_example(self):
        doc = (Path(__file__).resolve().parents[1] / "docs" / "integrations.md").read_text(encoding="utf-8-sig")
        examples = [json.loads(x) for x in re.findall(r"~~~json\s*\n(.*?)\n~~~", doc, re.S)]
        sample = next(x for x in examples if x.get("type") == "assignment.changed")
        # The example is source version 3. Replay its preceding versions in this test.
        for version in (2, 3):
            item = copy.deepcopy(sample)
            item["event_id"] = str(UUID(int=100 + version))
            item["source_version"] = version
            self.contract.apply("Project", "C1", item)
        self.assertTrue(self.contract.can_record("C1", "EMP-1", "ASG-1", "2026-12-28"))


if __name__ == "__main__":
    unittest.main()
