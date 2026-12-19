#!/usr/bin/env python3
"""Run registered diagnostics and publish bounded, structured evidence."""
import argparse
import datetime
import hashlib
import json
import os
import re
import subprocess
import tempfile
import uuid
from pathlib import Path
import gogit

BASE = Path("/root/KUZAI-MONITOR-backups")
QUEUE = BASE / "pending"
DIAGNOSTICS = {
    "SELFTEST-PASS": ["python3", "-c", "print('SELFTEST=PASS')"],
    "SELFTEST-FAIL": ["python3", "-c", "import sys; print('SELFTEST=FAIL', file=sys.stderr); sys.exit(7)"],
    "LLM-LIMIT": ["python3", "-B", str(gogit.ROOT / "tools/llm_limit.py")],
}
def prepare():
    os.umask(0o077)
    for path in (BASE, QUEUE):
        path.mkdir(mode=0o700, exist_ok=True)
        gogit.require(not path.is_symlink() and path.stat().st_uid == os.getuid() and path.stat().st_mode & 0o077 == 0, "UNSAFE_STORAGE")

def capture(step):
    ident = datetime.datetime.now(datetime.timezone.utc).strftime("%Y%m%dT%H%M%S%fZ") + "-" + uuid.uuid4().hex
    folder = QUEUE / ident
    folder.mkdir(mode=0o700)
    code = 125
    with (folder / "stdout").open("wb") as out, (folder / "stderr").open("wb") as err:
        try:
            code = subprocess.run(DIAGNOSTICS[step], cwd=gogit.ROOT, stdout=out, stderr=err, timeout=120).returncode
        except subprocess.TimeoutExpired:
            code = 124
        except OSError:
            code = 125
    # Only fixed diagnostic output schemas are public. Raw logs remain private.
    evidence = []
    for name in ("stdout", "stderr"):
        for line in (folder / name).read_text(errors="replace").splitlines():
            if re.fullmatch(r"(?:SELFTEST=(?:PASS|FAIL)|LIMIT_CANDIDATE=[0-9]{1,9}|LIMIT_SCAN=(?:PASS|NO_MATCH))", line):
                evidence.append({"stream": name, "value": line})
    data = {"project":"KUZAI-MONITOR", "STEP_ID":step, "STEP_STATUS":"PASS" if code == 0 else "FAIL", "EXIT_CODE":code, "REPORT_ID":ident, "evidence":evidence, "NEXT_ACTION":"REVIEW_DIAGNOSTIC", "source_commit":gogit.git(gogit.ROOT,"rev-parse","HEAD")}
    (folder / "report.json").write_text(json.dumps(data, sort_keys=True, indent=2)+"\n")
    return folder

def publish(folder):
    payload = (folder / "report.json").read_text()
    with tempfile.TemporaryDirectory(dir=BASE) as tmp:
        root = Path(tmp)
        subprocess.run(["git","clone","--quiet","--single-branch","--branch",gogit.BRANCH,gogit.REMOTE,str(root)],check=True,timeout=90)
        head = gogit.git(root,"rev-parse","HEAD")
        gogit.require(head == gogit.remote_head(root,gogit.BRANCH),"REMOTE_CHANGED")
        bundle = BASE / ("transport-"+uuid.uuid4().hex+".bundle")
        gogit.git(root,"bundle","create",str(bundle),"--all")
        digest = hashlib.sha256(bundle.read_bytes()).hexdigest()
        checksum = bundle.with_suffix(".bundle.sha256")
        checksum.write_text(digest+"  "+bundle.name+"\n")
        gogit.require(hashlib.sha256(bundle.read_bytes()).hexdigest()==checksum.read_text().split()[0],"BACKUP_HASH_FAILED")
        gogit.git(root,"bundle","verify",str(bundle))
        dest = root / "reports/assistant-results"
        history = dest / "history"
        history.mkdir(parents=True,exist_ok=True)
        entry = history / (folder.name+".json")
        if entry.exists():
            gogit.require(entry.read_text()==payload,"HISTORY_CONFLICT")
        else:
            entry.write_text(payload)
            (dest/"latest.json").write_text(payload)
            gogit.git(root,"add","--","reports/assistant-results")
            gogit.git(root,"diff","--cached","--check")
            gogit.git(root,"commit","-m","gogit: "+folder.name)
            gogit.git(root,"push","origin","HEAD:refs/heads/"+gogit.BRANCH)
        gogit.require(gogit.git(root,"rev-parse","HEAD")==gogit.remote_head(root,gogit.BRANCH),"PUSH_NOT_VERIFIED")
        (folder/"published").touch()
def main():
    parser=argparse.ArgumentParser()
    parser.add_argument("step",choices=list(DIAGNOSTICS)+["RETRY"])
    args=parser.parse_args()
    prepare()
    folders=sorted(p for p in QUEUE.iterdir() if p.is_dir() and (p/"report.json").is_file() and not (p/"published").exists()) if args.step=="RETRY" else [capture(args.step)]
    result=0
    for folder in folders:
        try:
            publish(folder)
            print("GOGIT=PUBLISHED",folder.name)
            result=result or json.loads((folder/"report.json").read_text())["EXIT_CODE"]
        except Exception:
            print("GOGIT=PENDING",folder.name)
            result=125
            break
    return result if result>=0 else 128-result
if __name__=="__main__":
    raise SystemExit(main())
