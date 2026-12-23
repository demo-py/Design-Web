"""Offline inventory. All raw inputs and ID lists stay outside Git."""
import argparse
import hashlib
import json
import re
from collections import Counter, defaultdict
from datetime import datetime, timezone
from pathlib import Path
from tempfile import NamedTemporaryFile


class InvalidRecord(ValueError):
    """Validation message without input values."""


def require(condition, reason):
    if not condition:
        raise InvalidRecord(reason)


def identifier(value):
    return isinstance(value, str) and bool(re.fullmatch(r"[a-zA-Z0-9_-][a-zA-Z0-9_.:-]{0,127}", value))


def sha(data):
    return hashlib.sha256(data).hexdigest()


def encoded(value):
    return (json.dumps(value, ensure_ascii=False, indent=2, allow_nan=False) + "\n").encode()


def lines(values):
    return "".join(x + "\n" for x in sorted(set(values))).encode()


def unique_keys(items):
    require(len(items) == len(dict(items)), "duplicate JSON key")
    return dict(items)


def validate_sources(row):
    status = row["source_status"]
    require(status in ("ok", "missing", "conflicting"), "invalid source_status")
    require(row["redaction_checked"] is True, "redaction review required")
    refs, needed = row["source_refs"], row["required_claim_ids"]
    for ids in (refs, needed):
        require(isinstance(ids, list) and all(map(identifier, ids)) and len(ids) == len(set(ids)),
                "expected distinct references")
    require(refs or status == "missing", "empty references require missing status")
    require(row["comment_ref"] is None or identifier(row["comment_ref"]), "invalid comment_ref")
    require(isinstance(row["claim_spans"], list), "expected claim_spans array")
    claims = set()
    for span in row["claim_spans"]:
        require(isinstance(span, dict) and set(span) == {"claim_id", "source_ref", "start", "end"},
                "invalid claim fields")
        require(identifier(span["claim_id"]) and span["source_ref"] in refs
                and type(span["start"]) is type(span["end"]) is int
                and 0 <= span["start"] < span["end"], "invalid source span")
        claims.add(span["claim_id"])
    if row["decision"] == "answer":
        require(status == "ok" and row["comment_ref"] and claims and set(needed) <= claims,
                "answer lacks evidence")


def read_rows(raw, schema, ranking):
    seen, contexts, owners = set(), {}, {}
    clean, excluded = [], 0
    for number, line in enumerate(raw.decode("utf-8-sig").splitlines(), 1):
        try:
            row = json.loads(line, object_pairs_hook=unique_keys)
            require(isinstance(row, dict) and row.keys() == schema.keys(), "fields differ from manifest")
            for field, kind in schema.items():
                if kind in ("string", "pseudonym"):
                    require(identifier(row[field]), "invalid identifier for " + field)
            require(isinstance(row["as_of"], str) and "T" in row["as_of"], "ISO datetime required")
            stamp = datetime.fromisoformat(row["as_of"].replace("Z", "+00:00"))
            require(stamp.utcoffset() is not None, "timezone required")
            row["_time"] = stamp.astimezone(timezone.utc)
            group = row["group_id"]
            if ranking:
                label = row["label"]
                require(label in ("positive", "negative", "unknown"), "invalid label")
                require(type(row["hard_negative"]) is bool and (not row["hard_negative"] or label == "negative"),
                        "hard_negative must mark a negative")
                require(row["no_match"] is None or type(row["no_match"]) is bool, "invalid no_match")
                require(not (row["no_match"] and label == "positive"), "no_match contradicts positive")
                key = (row["context_id"], row["project_ref"], row["task_ref"])
                meta = (group, row["_time"], row["note_ref"], row["user_ref"], row["no_match"])
                require(contexts.setdefault(row["context_id"], meta) == meta, "inconsistent context")
                sources = [row["note_ref"]]
            else:
                label = row["decision"]
                require(label in ("answer", "warn", "abstain", "unknown"), "invalid decision")
                validate_sources(row)
                key = row["input_id"]
                sources = [row["entry_ref"], row["comment_ref"], *row["source_refs"]]
            require(key not in seen, "duplicate pair or input")
            seen.add(key)
            for ref in filter(None, sources):
                require(owners.setdefault(ref, group) == group, "same source in multiple groups")
            if label == "unknown":
                excluded += 1
            else:
                clean.append(row)
        except (ValueError, TypeError, AttributeError, OverflowError) as error:
            # Conversion errors can contain private input. Only return our own fixed messages.
            reason = str(error) if isinstance(error, InvalidRecord) else "invalid record"
            raise ValueError(f"line {number}: {reason}") from None
    require(clean, "no reviewed records")
    return clean, excluded


def partition(rows, unit, chronological):
    """Merge intersecting time ranges before choosing boundaries. Never tune on labels."""
    groups = defaultdict(list)
    for row in rows:
        groups[row["group_id"]].append(row)
    if chronological:
        ranges = sorted((min(r["_time"] for r in group), max(r["_time"] for r in group), gid)
                        for gid, group in groups.items())
        blocks, last = [], None
        for start, end, gid in ranges:
            if last is None or start > last:
                blocks.append([])
            blocks[-1].extend(groups[gid])
            last = max(last, end) if last else end
    else:
        blocks = [groups[g] for g in sorted(groups, key=lambda g: sha(g.encode()))]
    require(len(blocks) >= 3, "need at least three separable groups/time blocks")
    sizes = [0]
    for block in blocks:
        sizes.append(sizes[-1] + len({r[unit] for r in block}))
    # Hold out at least 20% where possible, leaving two independent blocks.
    stop = max((i for i in range(2, len(blocks)) if sizes[i] * 5 <= sizes[-1] * 4), default=2)
    cut = min(range(1, stop), key=lambda i: abs(sizes[i] * 100 - sizes[-1] * 65))
    parts, assigned = {}, {}
    for name, chunk in zip(("train", "validation", "test"), (blocks[:cut], blocks[cut:stop], blocks[stop:])):
        parts[name] = [r for block in chunk for r in block]
        for row in parts[name]:
            for key in (("group", row["group_id"]), ("unit", row[unit])):
                require(assigned.setdefault(key, name) == name, "split leakage")
    return parts


def metrics(rows, test, ranking):
    if ranking:
        negatives = sum(r["label"] == "negative" for r in rows)
        hard = sum(r["hard_negative"] for r in rows)
        pool = {r["project_ref"] + "\t" + r["task_ref"] for r in rows}
        return dict(contexts=len({r["context_id"] for r in rows}), unique_candidates=len(pool),
                    labeled_pairs=len(rows), test_contexts=len({r["context_id"] for r in test}),
                    negative_pairs=negatives, hard_negative_pairs=hard,
                    hard_negative_fraction_of_negatives=hard / negatives if negatives else None,
                    candidate_pool_sha256=sha(lines(pool)))
    difficult = sum(r["source_status"] != "ok" for r in test)
    return dict(reviewed_pairs=sum(r["comment_ref"] is not None for r in rows),
                test_inputs=len(test), missing_or_conflicting_test_inputs=difficult,
                missing_or_conflicting_source_fraction_of_test=difficult / len(test))


def prepare(raw, manifest, version):
    ranking = manifest["task_id"] == "TSH-AI-01"
    dataset, split = manifest["dataset"], manifest["split"]
    rows, excluded = read_rows(raw, dataset["schema"], ranking)
    unit = split["unit"]
    parts = partition(rows, unit, ranking)
    measured = metrics(rows, parts["test"], ranking)
    gaps = [key for key, minimum in manifest["requirements"].items()
            if (measured[key.removeprefix("min_")] or 0) < minimum]
    digest = sha(raw)
    base = ".prepared/" + digest + "/"
    files, audit = {}, {"sha256": digest, "group_overlap": 0, "unit_overlap": 0, "splits": {}}
    for name, records in parts.items():
        ids = {r[unit] for r in records}
        path = base + name + ".ids"
        files[path] = lines(ids)
        split[name] = dict(count=len(ids), ids_ref=path, ids_sha256=sha(files[path]))
        audit["splits"][name] = dict(groups=len({r["group_id"] for r in records}), units=len(ids),
                                     rows=len(records), ids_sha256=sha(files[path]))
    audit["below_minimum"] = gaps
    files[base + "audit.json"] = encoded(audit)
    split.update(status="prepared" if not gaps else "insufficient", leakage_audit_ref=base + "audit.json")
    dataset.update(version=version, sha256=digest, raw_count=len(rows) + excluded, clean_count=len(rows),
                   excluded_count=excluded, exclusions_by_reason={"unknown": excluded},
                   label_distribution=dict(Counter(r["label" if ranking else "decision"] for r in rows)),
                   slice_counts={name: len(records) for name, records in parts.items()})
    manifest["observed"] = measured
    return files, audit


def atomic_write(path, content):
    path.parent.mkdir(parents=True, exist_ok=True)
    with NamedTemporaryFile(dir=path.parent, delete=False) as tmp:
        temp = Path(tmp.name)
        tmp.write(content)
    try:
        temp.replace(path)
    finally:
        temp.unlink(missing_ok=True)


def main(folder):
    parser = argparse.ArgumentParser(description="Offline inventory and grouped split, dry run by default.")
    parser.add_argument("input", type=Path, help="approved, pseudonymized UTF-8 JSONL")
    parser.add_argument("--version", required=True)
    parser.add_argument("--write", action="store_true", help="write reviewed real-data metadata and private ID lists")
    args = parser.parse_args()
    try:
        path = folder / "dataset_manifest.json"
        manifest = json.loads(path.read_text(encoding="utf-8"))
        require(manifest["task_id"] == "TSH-" + folder.name and identifier(args.version), "wrong task or version")
        if args.write:
            require(all(isinstance(v, str) and v.strip() for k, v in manifest["source"].items()
                        if k != "shared_dataset_refs"), "complete source, consent and privacy metadata first")
            require(manifest["status"] == "draft" and manifest["approval"]["g1"] == "pending"
                    and not manifest["training_authorized"], "use an unapproved draft")
            require(not any(manifest["annotation"][k] is not None for k in ("adjudication_ref", "test_validation_ref",
                        "agreement", "double_review_fraction")) and not manifest["split"].get("folds"),
                    "new draft needed to avoid reusing review evidence")
        raw = args.input.read_bytes()
        if args.write and manifest["dataset"]["version"] == args.version:
            require(manifest["dataset"]["sha256"] in (None, sha(raw)), "change version for new data")
        files, audit = prepare(raw, manifest, args.version)
        if args.write:
            for ref, content in files.items():
                atomic_write(folder / ref, content)
            atomic_write(path, encoded(manifest))
        print(json.dumps(dict(written=args.write, dataset=manifest["dataset"], observed=manifest["observed"],
                              audit=audit), indent=2))
        if audit["below_minimum"]:
            raise SystemExit(2)
    except (OSError, ValueError, KeyError, TypeError) as error:
        parser.exit(1, f"Preparation failed: {error}\n")
