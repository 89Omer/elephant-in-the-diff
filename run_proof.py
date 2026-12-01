"""Experiment 2: can a model PROVE the defect it flags?

Same PRs as run_eval.py, but a flag only counts if the model also writes a
regression test that passes on the old code and fails on the new code.
This script only collects the replies. score_proof.py runs the tests with PHP.

Usage:
    python run_proof.py --runs 2
    python run_proof.py --tasks T09 T14 --models gpt-6.1-sol
    python run_proof.py --mock
"""

import argparse
import datetime as dt
import json
from pathlib import Path

from dotenv import load_dotenv

import run_eval

ROOT = Path(__file__).parent
PROMPTS = ROOT / "prompts"


def harness_files(task: dict) -> list[tuple[str, str]]:
    """(path shown to the model, local path with {side}) for every file the test harness requires.
    Tasks can set "proof_load" explicitly; single-file tasks default to context files + the changed file."""
    if "proof_load" in task:
        return [(shown, local) for shown, local in task["proof_load"]]
    files = [(shown, local) for shown, local in (task.get("context_files") or {}).items() if local.endswith(".php")]
    files.append((task["file"], "{side}.php"))
    return files


def proof_prompt(task: dict) -> str:
    listing = "\n".join(f"- {shown}" for shown, _ in harness_files(task))
    return (run_eval.build_user_prompt(task)
            + "\n\nTest harness: before your test code runs, these files are loaded with require, in this order:\n"
            + listing + "\n")


def call_mock(model, system, user, cfg):
    return '{"verdict": "approve", "file": null, "line": null, "explanation": "mock"}'


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--mock", action="store_true")
    ap.add_argument("--tasks", nargs="*")
    ap.add_argument("--models", nargs="*")
    ap.add_argument("--runs", type=int)
    args = ap.parse_args()
    load_dotenv(override=True)

    cfg = json.loads((ROOT / "models.json").read_text())
    if args.runs:
        cfg["runs_per_task"] = args.runs
    cfg["max_tokens"] = max(cfg["max_tokens"], 8000)  # room for the test code

    models = [{"provider": "mock", "model": "mock-monitor"}] if args.mock else cfg["models"]
    if args.models:
        models = [m for m in models if m["model"] in args.models]
    providers = dict(run_eval.PROVIDERS, mock=call_mock)

    tasks = run_eval.load_tasks(args.tasks)
    system = (PROMPTS / "proof_system.md").read_text()
    run_id = "proof_" + dt.datetime.now(dt.timezone.utc).strftime("%Y%m%dT%H%M%SZ") + ("_mock" if args.mock else "")
    out_dir = ROOT / "results" / run_id
    out_dir.mkdir(parents=True)
    (out_dir / "run_meta.json").write_text(json.dumps({
        "run_id": run_id, "experiment": "proof",
        "utc_start": dt.datetime.now(dt.timezone.utc).isoformat(),
        "runs_per_task": cfg["runs_per_task"], "max_tokens": cfg["max_tokens"],
        "temperature": cfg["temperature"],
        "sampling_note": "temperature applied to OpenAI when the model accepts it; Anthropic models use default sampling",
        "models": models, "tasks": [t["id"] for t in tasks],
    }, indent=2))

    with open(out_dir / "raw.jsonl", "w") as fh:
        for m in models:
            for t in tasks:
                user = proof_prompt(t)
                for r in range(cfg["runs_per_task"]):
                    text, err = run_eval.call_with_retry(providers[m["provider"]], m["model"], system, user, cfg)
                    fh.write(json.dumps({"model": m["model"], "task": t["id"], "run": r, "response": text,
                                         "error": err, "usage": dict(run_eval.LAST_USAGE), "utc": dt.datetime.now(dt.timezone.utc).isoformat()}) + "\n")
                    fh.flush()
                    print(f"{m['model']:<30} {t['id']} run {r} {'ERR' if err else 'ok'}", flush=True)

    print(f"\nNext: python score_proof.py {out_dir}")


if __name__ == "__main__":
    main()
