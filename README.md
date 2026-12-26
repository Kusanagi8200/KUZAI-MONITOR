#### **`KUZAI MONITOR - KUZAI CHAT / AGENTS -  LIVE TELEMETRY`**

![Backend](https://img.shields.io/badge/Backend-Extensa%20v0.8.2-555555?style=flat-square)
![Model](https://img.shields.io/badge/Model-Qwen4--35B--A3B-555555?style=flat-square)
![Inference](https://img.shields.io/badge/Inference-NVFP4%20%7C%20DFlash2%20%7C%20INT8-555555?style=flat-square)
![GPU](https://img.shields.io/badge/GPU-NVIDIA%20RTX%205060%20Laptop-76B900?style=flat-square&logo=nvidia&logoColor=white)
![Stack](https://img.shields.io/badge/Stack-PHP%20%7C%20Linux-555555?style=flat-square)
![Telemetry](https://img.shields.io/badge/Telemetry-Local%20%7C%20Live-555555?style=flat-square)


![KUZAI-MONITOR - Extensa Qwen4 live telemetry](KUZ-MONITOR2.png)

---
#### **`OBJECTIVE`**

Standalone self-hosted PHP dashboard for local LLM infrastructure. Monitoring is independent of KUZAI-CHAT and does not issue additional inference requests during normal operation.


---

#### **`TABLE OF CONTENTS`**

Select a section to expand or collapse its contents. All sections are closed by default.

<details>
<summary><strong><code>IMPLEMENTED FEATURES</code></strong></summary>

---

#### **`IMPLEMENTED FEATURES`**

- Observed processed tokens per second from native Extensa cumulative counters.
- CUDA health, expert cache, DFlash2 and radix prefix cache telemetry.
- Agent and training telemetry panels.
- One-hour rolling chart held in browser memory; refresh clears history.
- Native engine request and processed-token counters, context and KV cache metrics.
- NVIDIA GPU utilization, VRAM, temperature, power and graphics clock.
- Linux CPU, load, RAM, swap, disk, uptime and per-interface network rates.
- Explicit unavailable and stale states.
- PHP JSON endpoint and responsive dashboard with approximately one-second polling.


</details>

<details>
<summary><strong><code>MEASUREMENT</code></strong></summary>

---

#### **`MEASUREMENT`**

Observed throughput is derived from cumulative engine counters, not isolated decode speed. The historical decode/s chart label remains pending correction.


</details>

<details>
<summary><strong><code>ARCHITECTURE AND OPERATIONS</code></strong></summary>

---

#### **`ARCHITECTURE AND OPERATIONS`**

PHP, HTML, CSS and JavaScript; native Extensa JSON metrics, Linux counters and NVIDIA telemetry. Apache restricts access to the authorized local network and denies direct access to internal repository files. No monitoring-specific changes to KUZAI-CHAT are required. The application is served directly from its local Git checkout. SQLite persistence outside the public root is planned, not implemented.

Timestamped backups and SHA-256 verification precede local changes. Keep backup umask 077 isolated in a subshell; use umask 022 for web application Git synchronization. Verify PHP syntax, www-data readability and HTTP endpoints. An HTTP 500 caused by index.php mode 600 after a pull was corrected by restoring mode 644.

GOGIT uses a dedicated reporting branch; bootstrap and intentional diagnostic failure publication were validated. Diagnostic coverage remains incomplete. No DEV-FLOW or social publication workflow is required.


</details>

<details>
<summary><strong><code>HISTORICAL DEVELOPMENT RECORD - 2026-12-22</code></strong></summary>

---

#### **`HISTORICAL DEVELOPMENT RECORD - 2026-12-22`**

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

Current inference architecture: [technical documentation](INFERENCE-ARCHITECTURE.md).

Related projects: [KUZAI-CHAT](https://github.com/Kusanagi8200/KUZAI-CHAT) and [KUZAI.ORG-VS2](https://github.com/Kusanagi8200/KUZAI.ORG-VS2).

</details>

<details>
<summary><strong><code>AGENT TELEMETRY - VERIFIED INTEGRATION SCOPE</code></strong></summary>

---

#### **`AGENT TELEMETRY - VERIFIED INTEGRATION SCOPE`**

The separately versioned KUZAI-AGENTS PHP overlay, SQLite telemetry and named-tool exporter were validated on FHC2 in [STEP 10E](https://github.com/Kusanagi8200/KUZAI-AGENTS/blob/main/reports/assistant-results/history/KUZAI-AGENTS-10E-CROSS-PROFILE-RUNTIME-001.json); STEP 12 technical gate integration passed ([GOGIT](https://github.com/Kusanagi8200/KUZAI-AGENTS/blob/main/reports/assistant-results/history/KUZAI-AGENTS-12-03E-INTEGRATION-001.json)). That evidence does not establish that the standalone KUZAI-MONITOR main checkout contains the deployed overlay, nor that graphical deployment, standalone persistent history or full automated publication are qualified. No new runtime or repository reconciliation performed. [Network procedure](MAJ-THEKUZNETWORK.md).


</details>

<details>
<summary><strong><code>TRAINING TELEMETRY - 2026-12-23</code></strong></summary>

---

#### **`TRAINING TELEMETRY - 2026-12-23`**

KUZAI-TRAIN STEP 05K installation on FHC2 is closed with reservations. Read-only exporter, agent tool transport and PHP integration are qualified; historical display is not proof of live training. Dynamic graphs and exact LLM answer conformity remain unqualified. Next-run binding is mandatory. This deployment evidence does not establish standalone repository reconciliation. See [KUZAI-TRAIN](https://github.com/Kusanagi8200/KUZAI-TRAIN#readme).

</details>

---

---

##### **`THE KUZ NETWORK - KUSANAGI8200 - @2026`**
