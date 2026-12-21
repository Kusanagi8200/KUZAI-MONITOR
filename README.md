# KUZAI-MONITOR

**KUZAI MONITOR - KUZAI CHAT / AGENTS -  LIVE TELEMETRY**

**BUILD LOCAL. KEEP CONTROL. OWN THE STACK.**

## Objective

Standalone self-hosted PHP dashboard for local LLM infrastructure. Monitoring is independent of KUZAI-CHAT and does not issue additional inference requests during normal operation.

## Implemented features

- Live decode rate sampled from llama.cpp native metrics, with a single-slot token/s estimate, active mean and peak.
- One-hour rolling chart held in browser memory; refresh clears history.
- Native lifetime prompt and generated token counters, historical throughput, cumulative processing times, active and queued requests.
- NVIDIA GPU utilization, VRAM, temperature, power and graphics clock.
- Linux CPU, load, RAM, swap, disk, uptime and per-interface network rates.
- Explicit unavailable and stale states.
- PHP JSON endpoint and responsive dashboard with approximately one-second polling.

## Measurement validation

Native completion streaming with per-token timings was used in authorized validation tests. A simultaneous comparison of native token progress and decode-counter deltas over 30 samples showed 0.30% mean relative error and 3.24% maximum error. The decode rate is a proxy, not an exact token counter; the single-slot estimate cannot establish the generation phase with certainty and is not validated for concurrent slots. Native cumulative counters may remain unchanged during generation. The dashboard was visually validated during active generation at approximately 30 tok/s.

## Architecture and operations

PHP, HTML, CSS and JavaScript; local llama.cpp metrics, Linux counters and NVIDIA telemetry. Apache restricts access to the authorized local network and denies direct access to internal repository files. No monitoring-specific changes to KUZAI-CHAT are required. The application is served directly from its local Git checkout. SQLite persistence outside the public root is planned, not implemented.

Timestamped backups and SHA-256 verification precede local changes. Keep backup umask 077 isolated in a subshell; use umask 022 for web application Git synchronization. Verify PHP syntax, www-data readability and HTTP endpoints. An HTTP 500 caused by index.php mode 600 after a pull was corrected by restoring mode 644.

GOGIT uses a dedicated reporting branch; bootstrap and intentional diagnostic failure publication were validated. Diagnostic coverage remains incomplete. No DEV-FLOW or social publication workflow is required.

## Development status — 2026-12-19

- [x] STEP 01 — Environment, repository and GOGIT bootstrap
- [x] STEP 02 — Apache access configuration
- [x] STEP 03 — Native llama.cpp metrics activation
- [x] STEP 04 — LLM, system and GPU collectors
- [x] STEP 05 — PHP API and dashboard
- [x] STEP 06 — Generation limit investigation and GOGIT failure transport validation
- [x] STEP 07 — Independent live decode-rate measurement validation
- [x] STEP 08 — Live rate integration
- [x] STEP 09 — One-hour chart, typography and visual validation
- [ ] STEP 10 — KUZ Network branding: official source identified and local integration procedure supplied; execution, visual validation and Git publication not confirmed
- [ ] Persistent SQLite history, complete GOGIT coverage, full-hour chart validation, security and overhead tests

STEP 09 baseline: commit `28d4a999942232228260abf2d0728c4fd66dc563`. Project paused during STEP 10. Branding must be verified before committing local changes. Anta font offline integration remains pending.

Related projects: [KUZAI-CHAT](https://github.com/Kusanagi8200/KUZAI-CHAT) and [KUZAI.ORG-VS2](https://github.com/Kusanagi8200/KUZAI.ORG-VS2).

---

<picture>
 <source media="(prefers-color-scheme: dark)" srcset="https://github.com/Kusanagi8200/KUZAI-MONITOR/blob/main/KUZAI-MONITOR.png">
 <source media="(prefers-color-scheme: light)" srcset="https://github.com/Kusanagi8200/KUZAI-MONITOR/blob/main/KUZAI-MONITOR.png">
 <img alt="" src="">
</picture> 

---

##### **`THE KUZ NETWORK - KUSANAGI8200 - @2026`**
