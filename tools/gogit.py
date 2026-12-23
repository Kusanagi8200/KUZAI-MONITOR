#!/usr/bin/env python3
"""Publish allowlisted monitoring bootstrap evidence, never raw logs."""
import argparse
import hashlib
import json
import subprocess
from datetime import datetime, timezone
from pathlib import Path
import tempfile

ROOT = Path(__file__).resolve().parents[1]
REMOTE = "https://github.com/Kusanagi8200/KUZAI-MONITOR.git"
BRANCH = "ops/gogit-kuzai-monitor"

def git(root, *args):
    return subprocess.check_output(["git", "-C", str(root), *args], stderr=subprocess.DEVNULL, text=True, timeout=90).strip()

def require(ok, message):
    if not ok:
        raise RuntimeError(message)

def remote_head(root, branch):
    return git(root, "ls-remote", "--exit-code", "origin", "refs/heads/" + branch).split()[0]

def report():
    require(git(ROOT, "remote", "get-url", "origin") == REMOTE, "REMOTE_MISMATCH")
    require(git(ROOT, "branch", "--show-current") == "main", "BRANCH_MISMATCH")
    require(not git(ROOT, "status", "--porcelain"), "WORKTREE_DIRTY")
    head = git(ROOT, "rev-parse", "HEAD")
    require(head == remote_head(ROOT, "main"), "MAIN_OUT_OF_SYNC")
    subprocess.run(["python3", "-B", str(ROOT / "tools/verify_sources.py")], check=True, timeout=120)
    subprocess.run(["python3", "-B", "-m", "unittest", "discover", "-s", str(ROOT / "tests")], check=True, timeout=60)
    return {"project": "KUZAI-MONITOR", "STEP_ID": "KUZAI-MONITOR-09D-05-SOURCE-GUARD", "STEP_STATUS": "PASS", "NEXT_ACTION": "REVIEW_MONITOR_UI", "WORKTREE": "CLEAN", "TESTS": "PASS", "SOURCE_INTEGRITY": "PASS", "source_commit": head}

def publish(data):
    require(data == report(), "REPORT_MISMATCH")
    base = Path("/root/KUZAI-MONITOR-backups")
    base.mkdir(mode=0o700, exist_ok=True)
    require(base.stat().st_mode & 0o077 == 0, "BACKUP_PERMISSIONS")
    with tempfile.TemporaryDirectory(prefix="gogit-", dir=base) as tmp:
        root = Path(tmp)
        subprocess.run(["git", "clone", "--quiet", "--branch", BRANCH, "--single-branch", REMOTE, str(root)], check=True, timeout=90)
        head = git(root, "rev-parse", "HEAD")
        require(head == remote_head(root, BRANCH), "REPORT_BRANCH_OUT_OF_SYNC")
        bundle = base / ("gogit-" + datetime.now(timezone.utc).strftime("%Y%m%dT%H%M%S%fZ") + ".bundle")
        git(root, "bundle", "create", str(bundle), "--all")
        digest = hashlib.sha256(bundle.read_bytes()).hexdigest()
        checksum = bundle.with_suffix(".bundle.sha256")
        checksum.write_text(digest + "  " + bundle.name + "\n")
        require(hashlib.sha256(bundle.read_bytes()).hexdigest() == checksum.read_text().split()[0], "BACKUP_HASH_FAILED")
        git(root, "bundle", "verify", str(bundle))
        folder = root / "reports/assistant-results"
        history = folder / "history"
        history.mkdir(parents=True, exist_ok=True)
        payload = json.dumps(data, indent=2, sort_keys=True) + "\n"
        entry = history / (data["STEP_ID"] + "-" + data["source_commit"] + ".json")
        if entry.exists():
            require(entry.read_text() == payload, "HISTORY_CONFLICT")
            require((folder / "latest.json").read_text() == payload, "LATEST_CONFLICT")
            return head
        entry.write_text(payload)
        (folder / "latest.json").write_text(payload)
        git(root, "add", "--", str(entry.relative_to(root)), "reports/assistant-results/latest.json")
        git(root, "diff", "--cached", "--check")
        git(root, "commit", "-m", "gogit: " + data["STEP_ID"])
        git(root, "push", "origin", "HEAD:refs/heads/" + BRANCH)
        tip = git(root, "rev-parse", "HEAD")
        require(tip == remote_head(root, BRANCH), "PUSH_NOT_VERIFIED")
        return tip

if __name__ == "__main__":
    parser = argparse.ArgumentParser()
    parser.add_argument("--publish", action="store_true")
    args = parser.parse_args()
    data = report()
    if args.publish:
        print("REPORT_COMMIT=" + publish(data))
    print(json.dumps(data, indent=2))
