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

    def test_source_guard_blocks_report(self):
        from unittest.mock import patch
        import subprocess
        with patch.object(gogit, 'git', side_effect=[gogit.REMOTE, 'main', '', 'abc', 'abc']), patch.object(gogit.subprocess, 'run', side_effect=subprocess.CalledProcessError(1, 'verify')) as run:
            with self.assertRaises(subprocess.CalledProcessError):
                gogit.report()
            self.assertEqual(run.call_count, 1)
            self.assertTrue(run.call_args.args[0][-1].endswith('verify_sources.py'))
