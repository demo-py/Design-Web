"""Exercise validators and math in memory. Never call the manifest writer."""
import json
import sys
from pathlib import Path
import unittest

AI = Path(__file__).resolve().parents[1] / "AI"
sys.path.insert(0, str(AI))
from prepare import lines, metrics, partition, read_rows, sha


def read(task, *records):
    schema = json.loads((AI / task / "dataset_manifest.json").read_bytes())["dataset"]["schema"]
    return read_rows(b"\n".join(json.dumps(r).encode() for r in records), schema, task == "AI-01")


def pair(i):
    return dict(context_id=f"c{i}", group_id=f"g{i}", as_of=f"2026-01-{i:02d}T00:00:00Z",
                user_ref="u", assignment_ref="a", task_ref=f"t{i}", project_ref="p", note_ref=f"n{i}",
                label="negative", hard_negative=i <= 3, no_match=None, review_ref="r")


def review(i):
    return dict(input_id=f"i{i}", group_id=f"g{i}", as_of="2026-01-01T00:00:00+07:00",
                entry_ref=f"e{i}", source_refs=[], source_status="missing", claim_spans=[],
                decision="abstain", comment_ref=None, required_claim_ids=[], redaction_checked=True, review_ref="r")


class PreparationTests(unittest.TestCase):
    def test_grouped_chronology(self):
        data, _ = read("AI-01", *(pair(i) for i in range(1, 11)), dict(pair(1), task_ref="alternate"))
        parts = partition(data[::-1], "context_id", True)
        self.assertEqual([r["context_id"] for r in parts["test"]], ["c9", "c10"])
        self.assertEqual(sum(r["group_id"] == "g1" for r in parts["train"]), 2)
        self.assertLess(max(r["_time"] for r in parts["train"]), min(r["_time"] for r in parts["validation"]))

    def test_overlap_blocks(self):
        rows, _ = read("AI-01", pair(1), pair(2), pair(3), dict(pair(4), group_id="g1"))
        with self.assertRaisesRegex(ValueError, "separable"):
            partition(rows, "context_id", True)

    def test_fraction_and_unknown(self):
        rows, skipped = read("AI-01", *(pair(i) for i in range(1, 11)), dict(pair(11), label="unknown"))
        self.assertEqual(skipped, 1)
        self.assertEqual(metrics(rows, rows[-2:], True)["hard_negative_fraction_of_negatives"], .30)
        only, _ = read("AI-01", dict(pair(5), label="positive"))
        self.assertIsNone(metrics(only, only, True)["hard_negative_fraction_of_negatives"])

    def test_inconsistent_pair(self):
        for invalid in (pair(1), dict(pair(2), note_ref="n1"), dict(pair(2), label="positive"),
                        dict(pair(2), hard_negative="false"), dict(pair(2), as_of="2026-01-01")):
            with self.assertRaises(ValueError):
                read("AI-01", pair(1), invalid)

    def test_group_stability(self):
        data, _ = read("AI-02", *(review(i) for i in range(12)), dict(review(12), entry_ref="e0", group_id="g0"))
        a = partition(data, "input_id", False)
        b = partition(data[::-1], "input_id", False)
        for k in a:
            self.assertEqual(lines(r["input_id"] for r in a[k]), lines(r["input_id"] for r in b[k]))
            self.assertIn(sum(r["group_id"] == "g0" for r in a[k]), (0, 2))

    def test_test_only_denominator(self):
        answers = [dict(review(i), source_status="ok", decision="answer", source_refs=[f"s{i}"],
                        comment_ref=f"m{i}", required_claim_ids=["x"],
                        claim_spans=[dict(claim_id="x", source_ref=f"s{i}", start=0, end=1)]) for i in range(4)]
        data, _ = read("AI-02", review(6), review(7), *answers)
        counts = metrics(data, data[1:], False)
        self.assertEqual(counts["reviewed_pairs"], 4)
        self.assertEqual(counts["missing_or_conflicting_source_fraction_of_test"], .2)

    def test_missing_review_and_shared_source(self):
        for invalid in (dict(review(2), decision="answer"), dict(review(2), redaction_checked=False),
                        dict(review(2), entry_ref="e1"), dict(review(2), source_status="ok")):
            with self.assertRaises(ValueError):
                read("AI-02", review(1), invalid)

    def test_checksum_format(self):
        self.assertEqual(lines(["b", "a", "b"]), b"a\nb\n")
        self.assertEqual(sha(b"abc"), "ba7816bf8f01cfea414140de5dae2223b00361a396177a9cb410ff61f20015ad")


if __name__ == "__main__":
    unittest.main()
