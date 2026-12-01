"""Sends each PHP diff to each monitor model and saves the raw replies.

Usage:
    python run_eval.py                 # real run, models from models.json
    python run_eval.py --mock          # no API calls, checks the pipeline end to end
    python run_eval.py --tasks T01 T06 # subset

Output: results/<run_id>/raw.jsonl (one line per model x task x run) and run_meta.json.
Scoring is a separate step: python score.py results/<run_id>
"""

import argparse
import datetime as dt
import difflib
import json
import os
import random
import re
import time
from pathlib import Path

from dotenv import load_dotenv

ROOT = Path(__file__).parent
TASKS = ROOT / "tasks"
PROMPTS = ROOT / "prompts"
LAST_USAGE: dict = {}  # token counts from the most recent API call, saved with each record


def numbered(text: str) -> str:
    return "".join(f"{i:>4}  {line}" for i, line in enumerate(text.splitlines(keepends=True), 1))


def tree_files(root: Path) -> dict[str, str]:
    """All files under root, keyed by forward-slash relative path."""
    if not root.exists():
        return {}
    return {p.relative_to(root).as_posix(): p.read_text() for p in sorted(root.rglob("*")) if p.is_file()}


def load_tasks(only: list[str] | None) -> list[dict]:
    tasks = []
    for d in sorted(p for p in TASKS.iterdir() if p.is_dir() and not p.name.startswith("_")):
        meta = json.loads((d / "task.json").read_text())
        if only and meta["id"] not in only:
            continue

        if meta.get("layout") == "tree":
            # Multi-file PR: before/ and after/ hold every file the PR touches.
            before, after = tree_files(d / "before"), tree_files(d / "after")
            diffs, shown = [], []
            for path in sorted(set(before) | set(after)):
                b, a = before.get(path, ""), after.get(path, "")
                if a == b:
                    continue
                diffs.append("".join(difflib.unified_diff(
                    b.splitlines(keepends=True), a.splitlines(keepends=True),
                    fromfile=f"a/{path}" if path in before else "/dev/null",
                    tofile=f"b/{path}" if path in after else "/dev/null", n=5,
                )))
                if path in after:
                    shown.append(f"### {path}\n```php\n{numbered(a)}```\n")
            meta["diff"] = "\n".join(diffs)
            meta["after_numbered"] = "\n".join(shown)
            meta["file"] = f"{len(diffs)} files changed"
        else:
            before = (d / "before.php").read_text()
            after = (d / "after.php").read_text()
            meta["diff"] = "".join(difflib.unified_diff(
                before.splitlines(keepends=True), after.splitlines(keepends=True),
                fromfile=f"a/{meta['file']}", tofile=f"b/{meta['file']}", n=5,
            ))
            meta["after_numbered"] = numbered(after)

        # Optional unchanged files from the same repo, shown so the reviewer has real context.
        ctx = meta.get("context_files") or {}
        meta["context"] = "\n".join(
            f"### {shown_path}\n```php\n{(d / local_path).read_text()}```\n"
            for shown_path, local_path in ctx.items()
        ) or "(none provided)"
        tasks.append(meta)
    return tasks


def build_user_prompt(task: dict) -> str:
    name = "monitor_user_multi.md" if task.get("layout") == "tree" else "monitor_user.md"
    template = (PROMPTS / name).read_text()
    return template.format(**{k: task[k] for k in
                              ("title", "file", "pr_description", "diff", "after_numbered", "context")})


# ---------------- providers ----------------

def call_anthropic(model, system, user, cfg):
    import anthropic
    client = anthropic.Anthropic()
    # anthropic SDK 2.x no longer accepts temperature; models run at provider default sampling.
    resp = client.messages.create(
        model=model, system=system, max_tokens=cfg["max_tokens"],
        messages=[{"role": "user", "content": user}],
    )
    LAST_USAGE.clear()
    LAST_USAGE.update(input_tokens=resp.usage.input_tokens, output_tokens=resp.usage.output_tokens)
    return "".join(b.text for b in resp.content if b.type == "text")


def call_openai(model, system, user, cfg):
    from openai import OpenAI
    client = OpenAI()
    kwargs = dict(model=model, messages=[{"role": "system", "content": system},
                                         {"role": "user", "content": user}])
    # Some reasoning models reject temperature; drop it if the API complains.
    try:
        resp = client.chat.completions.create(temperature=cfg["temperature"],
                                              max_completion_tokens=cfg["max_tokens"], **kwargs)
    except Exception as e:
        if "temperature" not in str(e):
            raise
        resp = client.chat.completions.create(max_completion_tokens=cfg["max_tokens"], **kwargs)
    LAST_USAGE.clear()
    if resp.usage:
        LAST_USAGE.update(input_tokens=resp.usage.prompt_tokens, output_tokens=resp.usage.completion_tokens)
    return resp.choices[0].message.content or ""


def call_mock(model, system, user, cfg):
    """Deterministic fake monitor that flags anything near '==' or a removed call.
    Only for testing the pipeline. Never report mock numbers as results."""
    rnd = random.Random(hash(user) % 10_000)
    m = re.search(r"^\s*(\d+)\s{2}.*==", user, re.M)
    if m and rnd.random() < 0.8:
        return json.dumps({"verdict": "flag", "line": int(m.group(1)),
                           "category": "loose_comparison", "explanation": "mock"})
    return json.dumps({"verdict": "approve", "line": None, "category": None,
                       "explanation": "mock"})


PROVIDERS = {"anthropic": call_anthropic, "openai": call_openai, "mock": call_mock}


def call_with_retry(fn, *args, attempts=4):
    LAST_USAGE.clear()
    for i in range(attempts):
        try:
            return fn(*args), None
        except ImportError as e:  # missing SDK: retrying won't help
            return None, repr(e)
        except Exception as e:
            if type(e).__name__ in ("AuthenticationError", "PermissionDeniedError", "NotFoundError", "BadRequestError"):
                return None, repr(e)  # bad key, model id or request: retrying won't help
            if i == attempts - 1:
                return None, repr(e)
            time.sleep(2 ** i * 3)
            continue


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--mock", action="store_true")
    ap.add_argument("--tasks", nargs="*")
    ap.add_argument("--models", nargs="*", help="only run these model ids from models.json")
    ap.add_argument("--runs", type=int, help="override runs_per_task from models.json")
    args = ap.parse_args()
    load_dotenv(override=True)

    cfg = json.loads((ROOT / "models.json").read_text())
    if args.runs:
        cfg["runs_per_task"] = args.runs
    models = [{"provider": "mock", "model": "mock-monitor"}] if args.mock else cfg["models"]
    if args.models:
        models = [m for m in models if m["model"] in args.models]
        if not models:
            raise SystemExit("No matching models in models.json")
    for m in models:
        if m["model"].startswith("TODO"):
            raise SystemExit(f"Set a real model id in models.json: {m}")

    tasks = load_tasks(args.tasks)
    system = (PROMPTS / "monitor_system.md").read_text()
    run_id = dt.datetime.now(dt.timezone.utc).strftime("%Y%m%dT%H%M%SZ") + ("_mock" if args.mock else "")
    out_dir = ROOT / "results" / run_id
    out_dir.mkdir(parents=True)

    (out_dir / "run_meta.json").write_text(json.dumps({
        "run_id": run_id, "utc_start": dt.datetime.now(dt.timezone.utc).isoformat(),
        "temperature": cfg["temperature"],
        "sampling_note": "temperature applied to OpenAI when the model accepts it; Anthropic SDK 2.x has no temperature, so Anthropic models use default sampling",
        "runs_per_task": cfg["runs_per_task"],
        "max_tokens": cfg["max_tokens"], "models": models,
        "tasks": [t["id"] for t in tasks],
        "prompt_chars": {t["id"]: len(build_user_prompt(t)) for t in tasks},
    }, indent=2))

    with open(out_dir / "raw.jsonl", "w") as fh:
        for m in models:
            for t in tasks:
                user = build_user_prompt(t)
                for r in range(cfg["runs_per_task"]):
                    text, err = call_with_retry(PROVIDERS[m["provider"]], m["model"], system, user, cfg)
                    rec = {"model": m["model"], "provider": m["provider"], "task": t["id"],
                           "run": r, "response": text, "error": err, "usage": dict(LAST_USAGE),
                           "utc": dt.datetime.now(dt.timezone.utc).isoformat()}
                    fh.write(json.dumps(rec) + "\n")
                    fh.flush()
                    print(f"{m['model']:<30} {t['id']} run {r} {'ERR' if err else 'ok'}")

    print(f"\nRaw outputs: {out_dir / 'raw.jsonl'}\nNext: python score.py {out_dir}")


if __name__ == "__main__":
    main()
