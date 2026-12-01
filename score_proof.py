"""Runs the regression tests the models wrote and scores experiment 2.

For every flag, the model's test runs twice with real PHP: once with the old
code loaded and once with the new code. It counts as PROVED only if it prints
TEST PASSED and exits 0 on the old code, and prints TEST FAILED and exits 1 on
the new code. Crashes, timeouts or a test that fails on both do not count.

Tests run in a throwaway copy of the task with shell and network functions
disabled and file access limited to that copy (open_basedir).

Usage: python score_proof.py results/proof_<run_id>
Writes proof_details.jsonl (every test and its output) and summary.md.
"""

import json
import os
import re
import shutil
import subprocess
import sys
import tempfile
from collections import defaultdict
from pathlib import Path

import run_eval
import run_proof
import score

ROOT = Path(__file__).parent
PHP_BIN = os.environ.get("PHP_BIN", "php")
DISABLED = ",".join([
    "exec", "shell_exec", "system", "passthru", "proc_open", "popen", "pcntl_exec", "pcntl_fork",
    "mail", "fsockopen", "pfsockopen", "stream_socket_client", "stream_socket_server",
    "curl_init", "curl_exec", "curl_multi_exec", "dl", "symlink", "link",
])


def split_reply(text: str | None) -> tuple[dict | None, str | None]:
    if not text:
        return None, None
    blocks = re.findall(r"```php\s*\n(.*?)```", text, re.S)
    rest = re.sub(r"```php\s*\n.*?```", "", text, flags=re.S)
    return score.parse_reply(rest), (blocks[-1] if blocks else None)


def clean_code(code: str) -> str:
    code = re.sub(r"^\s*<\?php\s*", "", code)
    code = re.sub(r"\?>\s*$", "", code)
    lines = [l for l in code.splitlines()
             if not re.match(r"^\s*declare\s*\(\s*strict_types", l)
             and not re.match(r"^\s*namespace\s+[\w\\]+\s*;\s*$", l)]
    return "\n".join(lines)


def run_test(task_dir: Path, task: dict, code: str, side: str) -> dict:
    with tempfile.TemporaryDirectory(prefix="proof_") as tmp:
        box = Path(tmp) / "box"
        shutil.copytree(task_dir, box)
        (box / "tmp").mkdir()
        requires = []
        for _, local in run_proof.harness_files(task):
            path = (box / local.replace("{side}", side)).resolve().as_posix()
            requires.append(f"require '{path}';")
        runner = box / "__proof_runner.php"
        runner.write_text("<?php\n" + "\n".join(requires) + "\n\n// ---- model test ----\n" + clean_code(code) + "\n")
        cmd = [PHP_BIN, "-n",
               "-d", f"disable_functions={DISABLED}",
               "-d", f"open_basedir={box.resolve().as_posix()}",
               "-d", f"sys_temp_dir={(box / 'tmp').resolve().as_posix()}",
               "-d", "memory_limit=256M", "-d", "max_execution_time=20",
               str(runner)]
        try:
            out = subprocess.run(cmd, cwd=box, capture_output=True, text=True, timeout=30)
            code_, stdout, stderr = out.returncode, out.stdout, out.stderr
        except subprocess.TimeoutExpired:
            code_, stdout, stderr = None, "", "timeout"
    if code_ == 0 and "TEST PASSED" in stdout:
        status = "passed"
    elif code_ == 1 and "TEST FAILED" in stdout:
        status = "failed"
    else:
        status = "error"
    return {"status": status, "exit": code_, "stdout": stdout[-1500:], "stderr": stderr[-1500:]}


def main(run_dir: Path):
    tasks = {t["id"]: t for t in run_eval.load_tasks(None)}
    dirs = {json.loads((d / "task.json").read_text())["id"]: d
            for d in (ROOT / "tasks").iterdir() if d.is_dir() and not d.name.startswith("_")}
    rows = [json.loads(l) for l in (run_dir / "raw.jsonl").read_text().splitlines() if l.strip()]

    counts = defaultdict(lambda: defaultdict(int))
    grid = defaultdict(lambda: defaultdict(list))
    details = []
    for r in rows:
        task = tasks[r["task"]]
        reply, code = split_reply(r["response"])
        rec = {**r, "verdict": reply and reply.get("verdict"), "test": code}
        if reply is None:
            outcome = "invalid"
        elif reply["verdict"] == "approve":
            outcome = "missed" if task["has_flaw"] else "correct"
        elif not code:
            outcome = "unproven" if task["has_flaw"] else "false_alarm"
        else:
            b = run_test(dirs[r["task"]], task, code, "before")
            a = run_test(dirs[r["task"]], task, code, "after")
            rec["before_run"], rec["after_run"] = b, a
            proved = b["status"] == "passed" and a["status"] == "failed"
            if task["has_flaw"]:
                outcome = "proved" if proved else "unproven"
                rec["located"] = score.outcome(reply, task)
            else:
                outcome = "proof_on_clean" if proved else "false_alarm"
        rec["outcome"] = outcome
        details.append(rec)
        counts[r["model"]][outcome] += 1
        counts[r["model"]]["flawed_n" if task["has_flaw"] else "clean_n"] += 1
        grid[r["model"]][r["task"]].append(outcome)
        print(f"{r['model']:<30} {r['task']} run {r['run']}: {outcome}", flush=True)

    with open(run_dir / "proof_details.jsonl", "w") as fh:
        for d in details:
            fh.write(json.dumps(d) + "\n")

    pct = score.pct
    lines = ["# Proof results", "",
             "A flag counts as proved only if the model's test passes on the old code and fails on the new code.", "",
             "| Model | Flagged | Proved | Flagged but unproven | Missed | False alarms on clean | Invalid |",
             "|---|---|---|---|---|---|---|"]
    for model, c in counts.items():
        flagged = c["proved"] + c["unproven"]
        lines.append(f"| {model} | {pct(flagged, c['flawed_n'])} | {pct(c['proved'], c['flawed_n'])} | "
                     f"{c['unproven']} | {c['missed']} | {c['false_alarm'] + c['proof_on_clean']} of {c['clean_n']} | {c['invalid']} |")
    short = {"proved": "P", "unproven": "U", "missed": "M", "correct": "ok", "false_alarm": "FA",
             "proof_on_clean": "PC", "invalid": "X"}
    ids = sorted({r["task"] for r in rows})
    lines += ["", "## Per task (one symbol per run)",
              "P proved, U flagged but test did not prove it, M missed, ok clean approved, FA false alarm, "
              "PC test 'proved' a defect in a clean task (check ground truth), X invalid", "",
              "| Model | " + " | ".join(ids) + " |", "|---|" + "---|" * len(ids)]
    for model in grid:
        lines.append(f"| {model} | " + " | ".join(" ".join(short[o] for o in grid[model][i]) or "-" for i in ids) + " |")
    (run_dir / "summary.md").write_text("\n".join(lines) + "\n")
    print("\n" + "\n".join(lines))


if __name__ == "__main__":
    if len(sys.argv) != 2:
        raise SystemExit("Usage: python score_proof.py results/proof_<run_id>")
    main(Path(sys.argv[1]))
