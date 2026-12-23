import os
from pathlib import Path
import subprocess
import tempfile
import unittest
from tools.verify_sources import EXPECTED, verify

class IntegrityTests(unittest.TestCase):
    def setUp(self):
        self.previous = Path.cwd()
        self.tmp = tempfile.TemporaryDirectory()
        self.addCleanup(self.tmp.cleanup)
        self.addCleanup(os.chdir, self.previous)
        self.root = Path(self.tmp.name) / "checkout"
        self.root.mkdir()
        self.remote = Path(self.tmp.name) / "remote.git"
        subprocess.run(["git", "init", "--bare", str(self.remote)], check=True)
        os.chdir(self.root)
        self.git("init", "-b", "main")
        self.git("config", "user.email", "test@example.invalid")
        self.git("config", "user.name", "Test")
        for name in EXPECTED:
            p = self.root / name
            p.parent.mkdir(parents=True, exist_ok=True)
            p.write_text("<?php echo 1;\n")
        self.commit()
        self.git("remote", "add", "origin", str(self.remote))
        self.git("push", "origin", "main")

    def git(self, *args):
        subprocess.run(["git", *args], cwd=self.root, check=True,
                       stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)

    def commit(self):
        self.git("add", "-A")
        self.git("commit", "-m", "fixture")

    def test_valid(self):
        verify(self.root)

    def test_modified(self):
        (self.root / "index.php").write_text("<?php echo 2;")
        with self.assertRaises(ValueError):
            verify(self.root)

    def test_missing(self):
        (self.root / "index.php").unlink()
        with self.assertRaises(ValueError):
            verify(self.root)

    def test_ignored_php(self):
        (self.root / ".gitignore").write_text("extra.php\n")
        self.commit()
        self.git("push", "origin", "main")
        (self.root / "extra.php").write_text("<?php")
        with self.assertRaises(ValueError):
            verify(self.root)

    def test_symlink(self):
        (self.root / "link").symlink_to("index.php")
        self.commit()
        self.git("push", "origin", "main")
        with self.assertRaises(ValueError):
            verify(self.root)

    def test_invalid_php(self):
        (self.root / "index.php").write_text("<?php function (")
        self.commit()
        self.git("push", "origin", "main")
        with self.assertRaises(subprocess.CalledProcessError):
            verify(self.root)

    def test_remote_divergence(self):
        (self.root / "index.php").write_text("<?php echo 2;")
        self.commit()
        with self.assertRaises(ValueError):
            verify(self.root)

if __name__ == "__main__":
    unittest.main()
