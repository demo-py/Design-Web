"""Offline reference for the proposed T007 contract. No production writes or API calls."""
from datetime import date, datetime
import json
import re
from uuid import UUID


class ContractError(ValueError):
    pass


class Reconcile(ContractError):
    pass


def ref(value):
    if not isinstance(value, str) or not re.fullmatch(r"[A-Za-z0-9_.-]{1,64}", value):
        raise ContractError("invalid reference")
    return value


def positive(value):
    if type(value) is not int or value < 1:
        raise ContractError("positive integer required")
    return value


def day(value):
    try:
        parsed = date.fromisoformat(value)
        if parsed.isoformat() != value:
            raise ValueError
        return parsed
    except (ValueError, TypeError):
        raise ContractError("invalid date") from None


def instant(value):
    try:
        parsed = datetime.fromisoformat(value.replace("Z", "+00:00"))
        if parsed.utcoffset() is None:
            raise ValueError
        return parsed
    except (AttributeError, ValueError, TypeError):
        raise ContractError("timezone offset required") from None


def interval(start, end):
    if day(start) > day(end):
        raise ContractError("invalid effective dates")


def schedule_response(payload):
    """Validate a proposed Planning response, without turning plans into actual hours."""
    ref(payload["employee_ref"])
    ref(payload["company_ref"])
    positive(payload["revision"])
    if not isinstance(payload["timezone"], str) or "/" not in payload["timezone"]:
        raise ContractError("IANA timezone name required")
    if type(payload["absence"]) is not bool or not isinstance(payload["intervals"], list):
        raise ContractError("invalid schedule")
    previous_end = None
    for item in payload["intervals"]:
        start, end = instant(item["start"]), instant(item["end"])
        if start >= end or (previous_end is not None and start < previous_end):
            raise ContractError("invalid or overlapping schedule")
        previous_end = end
    return payload


class ReferenceContract:
    """In-memory proposal. The caller supplies the authenticated source and tenant."""
    owners = {"employee.changed": "Employees", "assignment.changed": "Project",
              "manager.changed": "Project"}

    def __init__(self):
        self.events = {}
        self.versions = {}
        self.employees = {}
        self.assignments = {}
        self.managers = {}

    def apply(self, source, tenant, event):
        try:
            return self._apply(source, tenant, event)
        except KeyError as exc:
            raise ContractError(f"missing field {exc.args[0]}") from None

    def _apply(self, source, tenant, event):
        kind = event["type"]
        if kind not in self.owners or self.owners[kind] != source:
            raise ContractError("untrusted source")
        if type(event["schema_version"]) is not int or event["schema_version"] != 1 or event["company_ref"] != tenant:
            raise ContractError("schema or tenant mismatch")
        ref(tenant)
        source_ref = ref(event["source_ref"])
        ref(event["correlation_id"])
        instant(event["occurred_at"])
        try:
            event_id = str(UUID(event["event_id"]))
        except (ValueError, TypeError, AttributeError):
            raise ContractError("invalid event id") from None
        version = positive(event["source_version"])
        fingerprint = json.dumps(event, sort_keys=True, separators=(",", ":"))
        event_key = (tenant, event_id)
        if event_key in self.events:
            if self.events[event_key] != fingerprint:
                raise Reconcile("event id reused with different content")
            return "duplicate"
        key = (tenant, kind, source_ref)
        if version != self.versions.get(key, 0) + 1:
            raise Reconcile("stale or missing source version")

        p = event["payload"]
        if type(p["active"]) is not bool:
            raise ContractError("active must be boolean")
        if kind == "employee.changed":
            if ref(p["employee_ref"]) != source_ref:
                raise ContractError("employee reference mismatch")
            positive(p["user_id"])
            interval(p["effective_from"], p["effective_to"])
            if not isinstance(p["timezone"], str) or "/" not in p["timezone"]:
                raise ContractError("IANA timezone name required")
            for (company, employee), existing in self.employees.items():
                if company == tenant and employee != source_ref and existing["user_id"] == p["user_id"] and existing["active"] and p["active"]:
                    raise ContractError("ambiguous account mapping")
            target, target_key = self.employees, (tenant, source_ref)
        elif kind == "assignment.changed":
            if ref(p["assignment_ref"]) != source_ref:
                raise ContractError("assignment reference mismatch")
            employee = ref(p["employee_ref"])
            if (tenant, employee) not in self.employees:
                raise Reconcile("employee mapping missing")
            ref(p["project_ref"])
            ref(p["task_ref"])
            if not all(isinstance(p[k], str) and p[k].strip() for k in ("project_name", "task_name")):
                raise ContractError("missing display name")
            interval(p["valid_from"], p["valid_until"])
            target, target_key = self.assignments, (tenant, source_ref)
        else:
            positive(p["user_id"])
            ref(p["project_ref"])
            if p["company_ref"] != tenant:
                raise ContractError("manager tenant mismatch")
            interval(p["valid_from"], p["valid_until"])
            target, target_key = self.managers, (tenant, source_ref)
        target[target_key] = dict(p)
        self.versions[key] = version
        self.events[event_key] = fingerprint
        return "applied"

    def can_record(self, tenant, employee_ref, assignment_ref, work_day):
        when = day(work_day)
        employee = self.employees.get((tenant, employee_ref))
        assignment = self.assignments.get((tenant, assignment_ref))
        return bool(employee and assignment and employee["active"] and assignment["active"]
                    and assignment["employee_ref"] == employee_ref
                    and day(employee["effective_from"]) <= when <= day(employee["effective_to"])
                    and day(assignment["valid_from"]) <= when <= day(assignment["valid_until"]))

    def can_approve(self, tenant, user_id, project_ref, work_day):
        when = day(work_day)
        active_user = any(company == tenant and p["user_id"] == user_id and p["active"]
                          and day(p["effective_from"]) <= when <= day(p["effective_to"])
                          for (company, _), p in self.employees.items())
        return active_user and any(company == tenant and p["user_id"] == user_id and p["project_ref"] == project_ref
                   and p["active"] and day(p["valid_from"]) <= when <= day(p["valid_until"])
                   for (company, _), p in self.managers.items())
