"""One command for the whole eval: verify ground truth, run both experiments, score them.

    python run_all.py                 # full run: detection x3 runs, proof x2 runs
    python run_all.py --mock          # pipeline check with no API calls
    python run_all.py --runs 1 --proof-runs 1   # quick, cheaper run

Prints the two results folders at the end.
"""

import argparse
import subprocess
import sys
from pathlib import Path

ROOT = Path(__file__).parent


def step(*args: str) -> None:
    print(f"\n$ python {' '.join(args)}", flush=True)
    if subprocess.run([sys.executable, *args], cwd=ROOT).returncode != 0:
        raise SystemExit(f"Step failed: {' '.join(args)}")


def newest(prefix: str) -> str:
    dirs = sorted(p for p in (ROOT / "results").iterdir() if p.is_dir() and p.name.startswith(prefix))
    return str(dirs[-1])


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--mock", action="store_true")
    ap.add_argument("--runs", type=int, default=3, help="runs per task, detection experiment")
    ap.add_argument("--proof-runs", type=int, default=2, help="runs per task, proof experiment")
    args = ap.parse_args()
    mock = ["--mock"] if args.mock else []

    step("verify_tasks.py")
    step("run_eval.py", "--runs", str(args.runs), *mock)
    detection = newest("2")
    step("score.py", detection)
    step("run_proof.py", "--runs", str(args.proof_runs), *mock)
    proof = newest("proof_")
    step("score_proof.py", proof)
    print(f"\nDetection results: {detection}\nProof results:     {proof}")


if __name__ == "__main__":
    main()
