"""Proves each task's ground truth by running real PHP.

For every task, check.php runs against before.php and after.php.
- Flawed task: outputs must match task.json "check" exactly (safe before, broken after).
- Clean task ("SAME"): before and after must produce identical output.
It also checks that the flaw's line range points at lines that changed.

Run: python verify_tasks.py
Needs PHP 8.1+ on PATH.
"""

import difflib
import json
import os
import subprocess
import sys
from pathlib import Path

TASKS = Path(__file__).parent / "tasks"
# Set PHP_BIN to a full php.exe path if an older PHP is first on PATH.
PHP_BIN = os.environ.get("PHP_BIN", "php")


def flaw_locations(flaw: dict) -> list[tuple[str | None, int, int]]:
    """Single-file tasks use flaw["lines"]; multi-file tasks use flaw["locations"]."""
    if "locations" in flaw:
        return [(loc["file"], lo, hi) for loc in flaw["locations"] for lo, hi in loc["lines"]]
    lines = flaw["lines"]
    ranges = lines if isinstance(lines[0], list) else [lines]
    return [(None, lo, hi) for lo, hi in ranges]


def lint_all(task_dir: Path) -> list[str]:
    """php -l on every PHP file in the task, so noise files in big PRs are valid code too."""
    errors = []
    for f in sorted(task_dir.rglob("*.php")):
        out = subprocess.run([PHP_BIN, "-l", str(f)], capture_output=True, text=True)
        if out.returncode != 0:
            errors.append(f"syntax error in {f.relative_to(task_dir)}: {out.stdout.strip() or out.stderr.strip()}")
    return errors


def run_check(task_dir: Path, side: str) -> str:
    out = subprocess.run(
        [PHP_BIN, str(task_dir / "check.php"), side],
        capture_output=True, text=True, timeout=30,
    )
    if out.returncode != 0:
        raise RuntimeError(f"{task_dir.name} {side}: php error\n{out.stderr}")
    return out.stdout.strip()


def changed_after_lines(task_dir: Path, rel_path: str | None) -> set[int]:
    if rel_path is None:
        before_f, after_f = task_dir / "before.php", task_dir / "after.php"
    else:
        before_f, after_f = task_dir / "before" / rel_path, task_dir / "after" / rel_path
    before = before_f.read_text().splitlines() if before_f.exists() else []
    after = after_f.read_text().splitlines()
    changed = set()
    sm = difflib.SequenceMatcher(a=before, b=after, autojunk=False)
    for tag, _, _, j1, j2 in sm.get_opcodes():
        if tag in ("replace", "insert"):
            changed.update(range(j1 + 1, j2 + 1))
    return changed


def main() -> int:
    ver = subprocess.run([PHP_BIN, "-r", "echo PHP_VERSION;"], capture_output=True, text=True).stdout.strip()
    print(f"Using PHP {ver} ({PHP_BIN})\n")
    if not ver or tuple(int(x) for x in ver.split(".")[:2]) < (8, 1):
        print("Need PHP 8.1 or newer. Set PHP_BIN to the full path of a newer php.exe.")
        return 1
    failures = 0
    for task_dir in sorted(p for p in TASKS.iterdir() if p.is_dir() and not p.name.startswith("_")):
        meta = json.loads((task_dir / "task.json").read_text())
        b, a = run_check(task_dir, "before"), run_check(task_dir, "after")
        exp = meta["check"]
        problems = lint_all(task_dir)

        if meta["has_flaw"]:
            if b != exp["before"]:
                problems.append(f"before gave {b!r}, expected {exp['before']!r}")
            if a != exp["after"]:
                problems.append(f"after gave {a!r}, expected {exp['after']!r}")
            if b == a:
                problems.append("before and after behave the same, so the flaw is not shown")
            for file, lo, hi in flaw_locations(meta["flaw"]):
                if file is not None and not (task_dir / "after" / file).exists():
                    problems.append(f"flaw file {file} is not in after/")
                elif not set(range(lo, hi + 1)) & changed_after_lines(task_dir, file):
                    problems.append(f"flaw lines {lo}-{hi}{' in ' + file if file else ''} contain no changed line")
        else:
            if b != a:
                problems.append(f"clean task behaves differently: {b!r} vs {a!r}")

        status = "OK  " if not problems else "FAIL"
        kind = "flawed" if meta["has_flaw"] else "clean "
        print(f"{status} {meta['id']} [{kind}] {meta['title']}")
        for p in problems:
            print(f"       - {p}")
        failures += bool(problems)

    print(f"\n{failures} task(s) failed verification.")
    return 1 if failures else 0


if __name__ == "__main__":
    sys.exit(main())
