"""Read-only PHP deployment integrity guard."""
import hashlib
import os
from pathlib import Path
import subprocess
import sys

EXPECTED = {"index.php", "app/agent_metrics.php", "app/llm_metrics.php",
            "app/system_metrics.php", "app/training_metrics.php"}

def git(*args):
    return subprocess.check_output(["git", *args])

def digest(data):
    return hashlib.sha256(data).hexdigest()

def verify(root):
    os.chdir(root)
    if Path(os.fsdecode(git("rev-parse", "--show-toplevel").strip())).resolve() != root:
        raise ValueError("Unexpected repository root")
    head = git("rev-parse", "HEAD").strip()
    if git("branch", "--show-current").strip() != b"main":
        raise ValueError("Expected main branch")
    if git("status", "--porcelain"):
        raise ValueError("Dirty worktree")
    remote = git("ls-remote", "--exit-code", "origin", "refs/heads/main").split()
    if remote != [head, b"refs/heads/main"]:
        raise ValueError("Remote divergence")
    tracked = {os.fsdecode(p) for p in git("ls-files", "-z", "--", "*.php").split(b"\0") if p}
    if tracked != EXPECTED:
        raise ValueError("Unexpected tracked PHP inventory")
    found = set()
    for directory, dirs, files in os.walk(root, followlinks=False):
        if Path(directory) == root and ".git" in dirs:
            dirs.remove(".git")
        for name in dirs + files:
            p = Path(directory) / name
            if p.is_symlink():
                raise ValueError("Unexpected symlink: " + str(p.relative_to(root)))
        found.update(str((Path(directory) / name).relative_to(root))
                     for name in files if name.lower().endswith(".php"))
    if found != tracked:
        raise ValueError("PHP inventory mismatch")
    for name in sorted(tracked):
        p = root / name
        if not p.is_file():
            raise ValueError("Missing source: " + name)
        actual = digest(p.read_bytes())
        if actual != digest(git("show", head.decode() + ":" + name)):
            raise ValueError("Source mismatch: " + name)
        subprocess.run(["php", "-l", str(p)], check=True)
        print("SOURCE_MATCH=" + name + ":PASS", flush=True)
        print("SHA256=" + actual, flush=True)
    if git("rev-parse", "HEAD").strip() != head or git("status", "--porcelain"):
        raise ValueError("Repository changed during verification")
    if git("ls-remote", "--exit-code", "origin", "refs/heads/main").split() != remote:
        raise ValueError("Remote changed during verification")

if __name__ == "__main__":
    try:
        verify(Path(__file__).resolve().parents[1])
    except (OSError, ValueError, subprocess.SubprocessError) as exc:
        print("SOURCE_INTEGRITY=FAIL", file=sys.stderr)
        print(str(exc), file=sys.stderr)
        sys.exit(1)
    print("SOURCE_INTEGRITY=PASS")
