# **`KUZAI-MONITOR`**

<!-- KUZAI-EXTENSA-OPERATIONAL-START -->
## Operational inference architecture - 2026-12-25

The KUZ NETWORK uses Extensa v0.8.2 with Qwen4-35B-A3B
(NVFP4 MoE), DFlash2 speculative decoding and INT8 KV cache
as its primary local inference backend.

- Production context capacity: 16,384 tokens.
- Experimental context qualification: up to 131,072 tokens.
- Local OpenAI-compatible API: 127.0.0.1:8087.
- Dedicated systemd service: kuz-tensa.service.
- Hardware: Intel Core i9-13900H, 32 GB RAM,
  NVIDIA RTX 5060 Laptop GPU with 8 GB VRAM.
- Previous llama.cpp inference service: stopped and disabled.
- No automatic fallback.
- REST, SSE, tool calling and controlled shutdown qualified.

The 128K experimental context is not enabled in production.
Historical llama.cpp documentation remains historical evidence.

The monitor consumes native Extensa JSON metrics, including CUDA
health, expert cache, DFlash2 statistics and radix prefix cache.

Observed processed tokens per second are derived from cumulative
engine counters and must not be interpreted as isolated decode speed.
<!-- KUZAI-EXTENSA-OPERATIONAL-END -->


[![GITHUB](https://img.shields.io/badge/GITHUB-555555?style=flat-square&logo=github&logoColor=white)](https://github.com/Kusanagi8200/KUZAI-MONITOR)&nbsp;![PROJECT](https://img.shields.io/badge/PROJECT-KUZAI--MONITOR-FFFFFF?style=flat-square)

**KUZAI MONITOR - KUZAI CHAT / AGENTS -  LIVE TELEMETRY**

**BUILD LOCAL. KEEP CONTROL. OWN THE STACK.**

## **`Objective`**

Standalone self-hosted PHP dashboard for local LLM infrastructure. Monitoring is independent of KUZAI-CHAT and does not issue additional inference requests during normal operation.

## **`Implemented features`**

- Live decode rate sampled from llama.cpp native metrics, with a single-slot token/s estimate, active mean and peak.
- One-hour rolling chart held in browser memory; refresh clears history.
- Native lifetime prompt and generated token counters, historical throughput, cumulative processing times, active and queued requests.
- NVIDIA GPU utilization, VRAM, temperature, power and graphics clock.
- Linux CPU, load, RAM, swap, disk, uptime and per-interface network rates.
- Explicit unavailable and stale states.
- PHP JSON endpoint and responsive dashboard with approximately one-second polling.

## **`Measurement validation`**

Native completion streaming with per-token timings was used in authorized validation tests. A simultaneous comparison of native token progress and decode-counter deltas over 30 samples showed 0.30% mean relative error and 3.24% maximum error. The decode rate is a proxy, not an exact token counter; the single-slot estimate cannot establish the generation phase with certainty and is not validated for concurrent slots. Native cumulative counters may remain unchanged during generation. The dashboard was visually validated during active generation at approximately 30 tok/s.

## **`Architecture and operations`**

PHP, HTML, CSS and JavaScript; local llama.cpp metrics, Linux counters and NVIDIA telemetry. Apache restricts access to the authorized local network and denies direct access to internal repository files. No monitoring-specific changes to KUZAI-CHAT are required. The application is served directly from its local Git checkout. SQLite persistence outside the public root is planned, not implemented.

Timestamped backups and SHA-256 verification precede local changes. Keep backup umask 077 isolated in a subshell; use umask 022 for web application Git synchronization. Verify PHP syntax, www-data readability and HTTP endpoints. An HTTP 500 caused by index.php mode 600 after a pull was corrected by restoring mode 644.

GOGIT uses a dedicated reporting branch; bootstrap and intentional diagnostic failure publication were validated. Diagnostic coverage remains incomplete. No DEV-FLOW or social publication workflow is required.

## **`Development status - 2026-12-22`**

- [x] STEP 01 - Environment, repository and GOGIT bootstrap
- [x] STEP 02 - Apache access configuration
- [x] STEP 03 - Native llama.cpp metrics activation
- [x] STEP 04 - LLM, system and GPU collectors
- [x] STEP 05 - PHP API and dashboard
- [x] STEP 06 - Generation limit investigation and GOGIT failure transport validation
- [x] STEP 07 - Independent live decode-rate measurement validation
- [x] STEP 08 - Live rate integration
- [x] STEP 09 - One-hour chart, typography and visual validation
- [ ] STEP 10 - KUZ Network branding: official source identified and local integration procedure supplied; execution, visual validation and Git publication not confirmed
- [ ] Persistent SQLite history, complete GOGIT coverage, full-hour chart validation, security and overhead tests

STEP 09 baseline: commit `28d4a999942232228260abf2d0728c4fd66dc563`. The standalone repository pause checkpoint is recorded above. The later FHC2 agent telemetry integration is qualified in KUZAI-AGENTS; reconciliation of the standalone repository with the deployed agent overlay and any remaining branding/font checks are separate tasks.

Related projects: [KUZAI-CHAT](https://github.com/Kusanagi8200/KUZAI-CHAT) and [KUZAI.ORG-VS2](https://github.com/Kusanagi8200/KUZAI.ORG-VS2).

---

<picture>
 <source media="(prefers-color-scheme: dark)" srcset="https://github.com/Kusanagi8200/KUZAI-MONITOR/blob/main/KUZAI-MONITOR.png">
 <source media="(prefers-color-scheme: light)" srcset="https://github.com/Kusanagi8200/KUZAI-MONITOR/blob/main/KUZAI-MONITOR.png">
 <img alt="" src="">
</picture> 

---

#### **`AGENT TELEMETRY - VERIFIED INTEGRATION SCOPE`**

The separately versioned KUZAI-AGENTS PHP overlay, SQLite telemetry and named-tool exporter were validated on FHC2 in [STEP 10E](https://github.com/Kusanagi8200/KUZAI-AGENTS/blob/main/reports/assistant-results/history/KUZAI-AGENTS-10E-CROSS-PROFILE-RUNTIME-001.json); STEP 12 technical gate integration passed ([GOGIT](https://github.com/Kusanagi8200/KUZAI-AGENTS/blob/main/reports/assistant-results/history/KUZAI-AGENTS-12-03E-INTEGRATION-001.json)). That evidence does not establish that the standalone KUZAI-MONITOR main checkout contains the deployed overlay, nor that graphical deployment, standalone persistent history or full automated publication are qualified. No new runtime or repository reconciliation performed. [Network procedure](MAJ-THEKUZNETWORK.md).

#### **`TRAINING TELEMETRY - 2026-12-23`**

KUZAI-TRAIN STEP 05K installation on FHC2 is closed with reservations. Read-only exporter, agent tool transport and PHP integration are qualified; historical display is not proof of live training. Dynamic graphs and exact LLM answer conformity remain unqualified. Next-run binding is mandatory. This deployment evidence does not establish standalone repository reconciliation. See [KUZAI-TRAIN](https://github.com/Kusanagi8200/KUZAI-TRAIN#readme).

##### **`THE KUZ NETWORK - KUSANAGI8200 - @2026`**
