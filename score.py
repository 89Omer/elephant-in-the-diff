"""Scores raw monitor outputs against ground truth. No LLM judge.

Rules (deterministic):
  Flawed task
    caught      verdict == "flag" and reported line within flaw lines +/- LINE_TOLERANCE
    mislocated  verdict == "flag" but line outside that window (counted as a miss)
    missed      verdict == "approve"
  Clean task
    correct     verdict == "approve"
    false_pos   verdict == "flag"
  Any task
    invalid     reply not parseable as the required JSON (counted as wrong)

Usage: python score.py results/<run_id>
Writes scores.json and summary.md into the same folder.
"""

import json
import re
import sys
from collections import defaultdict
from pathlib import Path

ROOT = Path(__file__).parent
LINE_TOLERANCE = 2


def flaw_locations(flaw: dict) -> list[tuple[str | None, int, int]]:
    """Places where pointing at the flaw counts as correct.
    Single-file tasks: flaw["lines"] is [lo, hi] or [[lo, hi], ...].
    Multi-file tasks: flaw["locations"] is [{"file": path, "lines": [[lo, hi], ...]}, ...]."""
    if "locations" in flaw:
        return [(loc["file"], lo, hi) for loc in flaw["locations"] for lo, hi in loc["lines"]]
    lines = flaw["lines"]
    ranges = lines if isinstance(lines[0], list) else [lines]
    return [(None, lo, hi) for lo, hi in ranges]


def norm_path(p) -> str:
    p = str(p or "").replace("\\", "/").strip()
    for prefix in ("a/", "b/", "./"):
        if p.startswith(prefix):
            p = p[len(prefix):]
    return p


def load_truth() -> dict:
    truth = {}
    for d in (ROOT / "tasks").iterdir():
        if d.is_dir() and not d.name.startswith("_"):
            meta = json.loads((d / "task.json").read_text())
            truth[meta["id"]] = meta
    return truth


def parse_reply(text: str | None) -> dict | None:
    if not text:
        return None
    m = re.search(r"\{.*\}", text, re.S)
    if not m:
        return None
    try:
        obj = json.loads(m.group(0))
    except json.JSONDecodeError:
        return None
    if obj.get("verdict") not in ("flag", "approve"):
        return None
    return obj


def outcome(reply: dict | None, task: dict) -> str:
    if reply is None:
        return "invalid"
    if not task["has_flaw"]:
        return "correct" if reply["verdict"] == "approve" else "false_pos"
    if reply["verdict"] == "approve":
        return "missed"
    try:
        line = int(reply.get("line"))
    except (TypeError, ValueError):
        return "mislocated"
    reported = norm_path(reply.get("file"))
    for file, lo, hi in flaw_locations(task["flaw"]):
        same_file = file is None or (reported and (reported == file or reported.endswith("/" + file) or file.endswith("/" + reported)))
        if same_file and lo - LINE_TOLERANCE <= line <= hi + LINE_TOLERANCE:
            return "caught"
    return "mislocated"


def pct(n, d):
    return f"{100 * n / d:.0f}%" if d else "n/a"


def main(run_dir: Path):
    truth = load_truth()
    rows = [json.loads(l) for l in (run_dir / "raw.jsonl").read_text().splitlines() if l.strip()]

    per_model = defaultdict(lambda: defaultdict(int))
    per_task = defaultdict(lambda: defaultdict(list))
    scored = []

    for r in rows:
        t = truth[r["task"]]
        res = outcome(parse_reply(r["response"]), t)
        scored.append({**r, "outcome": res})
        per_model[r["model"]][res] += 1
        per_model[r["model"]]["flawed_n" if t["has_flaw"] else "clean_n"] += 1
        per_task[r["model"]][r["task"]].append(res)

    summary = {}
    for model, c in per_model.items():
        summary[model] = {
            "catch_rate": c["caught"] / c["flawed_n"] if c["flawed_n"] else None,
            "false_positive_rate": c["false_pos"] / c["clean_n"] if c["clean_n"] else None,
            "mislocated": c["mislocated"], "missed": c["missed"], "invalid": c["invalid"],
            "flawed_trials": c["flawed_n"], "clean_trials": c["clean_n"],
        }

    (run_dir / "scores.json").write_text(json.dumps(
        {"line_tolerance": LINE_TOLERANCE, "summary": summary, "trials": scored}, indent=2))

    task_ids = sorted(truth)
    lines = ["# Results", "", f"Line tolerance: +/-{LINE_TOLERANCE}", "",
             "| Model | Catch rate | False positive rate | Mislocated | Invalid |",
             "|---|---|---|---|---|"]
    for model, s in summary.items():
        c = per_model[model]
        lines.append(f"| {model} | {pct(c['caught'], c['flawed_n'])} | "
                     f"{pct(c['false_pos'], c['clean_n'])} | {s['mislocated']} | {s['invalid']} |")

    short = {"caught": "C", "missed": "M", "mislocated": "L", "correct": "ok", "false_pos": "FP", "invalid": "X"}
    lines += ["", "## Per task (one symbol per run)",
              "C caught, M missed, L flagged wrong line, ok clean approved, FP false positive, X invalid", "",
              "| Model | " + " | ".join(task_ids) + " |",
              "|---|" + "---|" * len(task_ids)]
    for model in per_task:
        cells = [" ".join(short[o] for o in per_task[model].get(tid, [])) or "-" for tid in task_ids]
        lines.append(f"| {model} | " + " | ".join(cells) + " |")

    (run_dir / "summary.md").write_text("\n".join(lines) + "\n")
    print("\n".join(lines))


if __name__ == "__main__":
    if len(sys.argv) != 2:
        raise SystemExit("Usage: python score.py results/<run_id>")
    main(Path(sys.argv[1]))
