import unittest
import sys
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "tools"))
import gogit

class GuardTests(unittest.TestCase):
    def test_guard_rejects(self):
        with self.assertRaises(RuntimeError):
            gogit.require(False, "blocked")
    def test_guard_accepts(self):
        gogit.require(True, "blocked")
    def test_branch_isolated(self):
        self.assertNotEqual(gogit.BRANCH, "main")
        self.assertTrue(gogit.REMOTE.endswith("/KUZAI-MONITOR.git"))
