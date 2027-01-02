"""AI-01: baseline, train, danh gia. Dung dung schema va cach chia cua ../prepare.py.

  python ai01.py eval  pairs.jsonl texts.jsonl --method recent|bm25
  python ai01.py train pairs.jsonl texts.jsonl --base DIR --out DIR --seed 17
  python ai01.py eval  pairs.jsonl texts.jsonl --method encoder --model DIR

pairs.jsonl: schema trong dataset_manifest.json.
texts.jsonl (rieng tu, ngoai Git): {"ref": "<note_ref>", "text": "..."} va
             {"ref": "<project_ref>/<task_ref>", "text": "ten du an | ten task"}
Nguong abstain chon tren validation. --split test chi mo mot lan sau khi khoa cau hinh.
Chua co: rolling-origin folds, CI bootstrap, slice ca kho.
"""
import argparse, json, math, random, re, sys, unicodedata
from collections import Counter
from pathlib import Path

HERE = Path(__file__).resolve().parent
sys.path.insert(0, str(HERE.parent))
from prepare import read_rows, partition

def words(s):
    return re.findall(r"\w+", unicodedata.normalize("NFC", s).lower())

def load(pairs, texts):
    manifest = json.loads((HERE / "dataset_manifest.json").read_text(encoding="utf-8"))
    rows, _ = read_rows(Path(pairs).read_bytes(), manifest["dataset"]["schema"], True)
    text = {}
    for line in Path(texts).read_text(encoding="utf-8").splitlines():
        if line.strip():
            o = json.loads(line); text[o["ref"]] = o["text"]
    def contexts(part):
        out = {}
        for r in part:
            c = out.setdefault(r["context_id"], {"user": r["user_ref"], "time": r["_time"], "note": text[r["note_ref"]],
                                                 "no_match": r["no_match"], "cands": {}})
            c["cands"][r["project_ref"] + "/" + r["task_ref"]] = r["label"]
        return sorted(out.values(), key=lambda c: c["time"])
    parts = {k: contexts(v) for k, v in partition(rows, "context_id", True).items()}
    return parts, contexts(rows), text

def recent(ctx, everything, text):
    s = dict.fromkeys(ctx["cands"], 0.0)
    past = [h for h in everything if h["user"] == ctx["user"] and h["time"] < ctx["time"]]
    for i, h in enumerate(past, 1):
        for task, label in h["cands"].items():
            if label == "positive" and task in s:
                s[task] = i / len(past)
    return s

def bm25(ctx, everything, text, k1=1.5, b=0.75):
    docs = {t: words(text[t]) for t in ctx["cands"]}
    avg = sum(map(len, docs.values())) / len(docs) or 1
    df = Counter(w for d in docs.values() for w in set(d))
    out = {}
    for t, d in docs.items():
        tf = Counter(d)
        out[t] = sum(math.log(1 + (len(docs) - df[w] + .5) / (df[w] + .5)) * tf[w] * (k1 + 1)
                     / (tf[w] + k1 * (1 - b + b * len(d) / avg)) for w in set(words(ctx["note"])) if tf[w])
    return out

class Encoder:
    def __init__(self, path):
        import torch
        from transformers import AutoModel, AutoTokenizer
        self.torch = torch
        self.tok = AutoTokenizer.from_pretrained(path, local_files_only=True)
        self.model = AutoModel.from_pretrained(path, local_files_only=True).eval()

    def sim(self, note, tasks):
        # Tien to query:/passage: theo ho model E5
        x = self.tok(["query: " + note] + ["passage: " + t for t in tasks], padding=True,
                     truncation=True, max_length=128, return_tensors="pt")
        h = self.model(**x).last_hidden_state
        m = x["attention_mask"].unsqueeze(-1)
        v = self.torch.nn.functional.normalize((h * m).sum(1) / m.sum(1), dim=-1)
        return v[1:] @ v[0]

    def __call__(self, ctx, everything, text):
        with self.torch.no_grad():
            s = self.sim(ctx["note"], [text[t] for t in ctx["cands"]])
        return dict(zip(ctx["cands"], s.tolist()))

def ranked(scores):
    return sorted(scores.items(), key=lambda kv: (-kv[1], kv[0]))

def abstain(r, t, m):
    return r[0][1] < t or (len(r) > 1 and r[0][1] - r[1][1] < m)

def nomatch_stats(rows, t, m):
    pred = [(abstain(r, t, m), bool(c["no_match"])) for c, r in rows if c["no_match"] is not None]
    tp = sum(a and g for a, g in pred)
    p = tp / max(sum(a for a, _ in pred), 1)
    rc = tp / max(sum(g for _, g in pred), 1)
    return p, rc, 2 * p * rc / (p + rc) if p + rc else 0.0

def thresholds(rows):
    def grid(xs):
        xs = sorted(xs) or [0.0]
        return [xs[i * (len(xs) - 1) // 10] for i in range(11)]
    tops = grid(r[0][1] for _, r in rows)
    gaps = grid(r[0][1] - r[1][1] for _, r in rows if len(r) > 1)
    return max(((t, m) for t in [-1e9] + tops for m in [0.0] + gaps), key=lambda x: nomatch_stats(rows, *x)[2])

def evaluate(a):
    parts, everything, text = load(a.pairs, a.texts)
    scorer = Encoder(a.model) if a.method == "encoder" else {"recent": recent, "bm25": bm25}[a.method]
    run = lambda part: [(c, ranked(scorer(c, everything, text))) for c in parts[part]]
    t, m = thresholds(run("validation"))
    rows = run(a.split)
    got = []
    for c, r in rows:
        pos = [i for i, (task, _) in enumerate(r, 1) if c["cands"][task] == "positive"]
        if pos:
            ideal = sum(1 / math.log2(i + 1) for i in range(1, min(len(pos), 5) + 1))
            got.append((sum(1 / math.log2(i + 1) for i in pos if i <= 5) / ideal,
                        sum(i <= 5 for i in pos) / len(pos), 1 / pos[0]))
    p, rc, _ = nomatch_stats(rows, t, m)
    out = {n: round(sum(g[i] for g in got) / len(got), 4) if got else None
           for i, n in enumerate(["ndcg@5", "recall@5", "mrr"])}
    out.update(contexts=len(rows), with_positive=len(got), nomatch_precision=round(p, 4),
               nomatch_recall=round(rc, 4), min_score=t, min_margin=m)
    print(json.dumps(out, indent=2))

def train(a):
    import torch
    manifest = json.loads((HERE / "dataset_manifest.json").read_text(encoding="utf-8"))
    if not manifest["training_authorized"]:
        raise SystemExit("Manifest chua cho phep train (training_authorized=false). Can duyet G0/G1.")
    parts, _, text = load(a.pairs, a.texts)
    random.seed(a.seed); torch.manual_seed(a.seed)
    enc = Encoder(a.base)
    opt = torch.optim.AdamW(enc.model.parameters(), lr=a.lr)
    data = []
    for c in parts["train"]:
        pos = [t for t, l in c["cands"].items() if l == "positive"]
        neg = [t for t, l in c["cands"].items() if l == "negative"]
        if pos and neg:
            s = bm25(c, None, text)
            data.append((c["note"], pos, neg, sorted(neg, key=lambda t: -s[t])[:4]))
    if not data:
        raise SystemExit("Khong co ngu canh train co ca positive va negative")
    enc.model.train()
    for epoch in range(a.epochs):
        random.shuffle(data)
        total = 0.0
        for note, pos, neg, hard in data:
            pick = random.choice(hard if random.random() < a.hard_ratio else neg)
            s = enc.sim(note, [text[random.choice(pos)], text[pick]])
            loss = torch.nn.functional.softplus(-(s[0] - s[1]) / 0.05)  # pairwise ranking
            opt.zero_grad(); loss.backward(); opt.step()
            total += loss.item()
        print(f"epoch {epoch + 1}: loss {total / len(data):.4f}")
    enc.model.save_pretrained(a.out); enc.tok.save_pretrained(a.out)
    Path(a.out, "run.json").write_text(json.dumps({k: v for k, v in vars(a).items() if k != "func"}, indent=2))

if __name__ == "__main__":
    ap = argparse.ArgumentParser()
    sub = ap.add_subparsers(required=True)
    for name, fn in (("eval", evaluate), ("train", train)):
        s = sub.add_parser(name); s.set_defaults(func=fn)
        s.add_argument("pairs"); s.add_argument("texts")
        if name == "eval":
            s.add_argument("--method", choices=["recent", "bm25", "encoder"], required=True)
            s.add_argument("--model"); s.add_argument("--split", choices=["validation", "test"], default="validation")
        else:
            s.add_argument("--base", required=True); s.add_argument("--out", required=True)
            s.add_argument("--seed", type=int, default=17); s.add_argument("--epochs", type=int, default=3)
            s.add_argument("--lr", type=float, default=1e-5); s.add_argument("--hard-ratio", type=float, default=0.5)
    a = ap.parse_args(); a.func(a)
