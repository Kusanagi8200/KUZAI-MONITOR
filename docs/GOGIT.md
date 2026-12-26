# **`GOGIT`**

Run on FHC2 from the local KUZAI-MONITOR checkout. Bootstrap preview: `python3 -B tools/gogit.py`. Explicit bootstrap publication: `python3 -B tools/gogit.py --publish`.

Reports are published on `ops/gogit-kuzai-monitor`, under `reports/assistant-results/latest.json` and immutable history entries. The bootstrap implementation validates the clean synchronized checkout, runs tests and verifies a SHA-256 Git bundle before publication.

## **`Diagnostic transport`**

- `python3 -B tools/gogit_transport.py SELFTEST-PASS`
- `python3 -B tools/gogit_transport.py SELFTEST-FAIL` (intentional exit code 7)
- `python3 -B tools/gogit_transport.py LLM-LIMIT`
- `python3 -B tools/gogit_transport.py RETRY` (pending reports)

The transport captures raw stdout and stderr privately, publishes only allowlisted structured evidence, verifies a backup bundle and remote push, and retains pending reports on publication failure. Intentional failure publication and the generation-limit diagnostic were verified. Additional diagnostic schemas, transport tests, retry ordering and concurrency handling remain pending. Not all operational commands currently use GOGIT.

GOGIT means review the latest report, including STEP_ID, STEP_STATUS, NEXT_ACTION, exit code, evidence and available Git/test status. It is not blanket authorization for modifications. No DEV-FLOW integration is required.

Keep restrictive backup umask settings isolated from web application Git synchronization.

---

#### **`CROSS-PROJECT EVIDENCE`**

The standalone reporting branch remains independent. Live agent MONITOR telemetry is evidenced by [KUZAI-AGENTS STEP 10E](https://github.com/Kusanagi8200/KUZAI-AGENTS/blob/main/reports/assistant-results/history/KUZAI-AGENTS-10E-CROSS-PROFILE-RUNTIME-001.json) and [STEP 12-03E](https://github.com/Kusanagi8200/KUZAI-AGENTS/blob/main/reports/assistant-results/history/KUZAI-AGENTS-12-03E-INTEGRATION-001.json); do not replace the standalone latest report with an unrelated agent report.

---

##### **`THE KUZ NETWORK - KUSANAGI8200 - @2026`**
