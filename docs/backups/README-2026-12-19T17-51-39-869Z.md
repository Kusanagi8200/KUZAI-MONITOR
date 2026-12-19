# KUZAI-MONITOR

KUZAI MONITOR - KUZAI CHAT / LIVE TELEMETRY

**BUILD LOCAL. KEEP CONTROL. OWN THE STACK.**

## Objective

A standalone, self-hosted PHP dashboard for KUZAI-CHAT and local LLM infrastructure, focused on real-time token generation and inference performance without issuing additional inference requests.

## Planned telemetry

- Input, output and cumulative tokens from authoritative engine telemetry.
- Live generation throughput, prompt processing throughput, time to first token and request latency where measurable.
- Active requests, context usage, KV cache and request outcomes where supported.
- GPU utilization, VRAM, temperature, power and clocks.
- CPU, RAM, swap, storage, network and service health.
- Historical metrics and performance charts.
- Explicit unavailable states for unsupported metrics; no fabricated measurements.

## Architecture

PHP, HTML, CSS and JavaScript; local llama.cpp telemetry, Linux system counters and NVIDIA telemetry; SQLite history outside the public document root. Initial target: FHC2. Initial refresh target: one second, subject to overhead testing.

## Operational constraints

- Local processing and authorized access only.
- No prompt or response content retained in monitoring history.
- No secrets or private infrastructure data in public reports.
- Read-only discovery before changes; timestamped backups and SHA-256 verification before modifying existing configuration.
- No inference service restart or production deployment without authorization.
- GOGIT reports with STEP_ID, STEP_STATUS, NEXT_ACTION, tests and Git status.
- DEV-FLOW START and FINAL tracking to be implemented.

## Development roadmap

- [ ] STEP 01 — Environment and repository preflight
- [ ] STEP 02 — llama.cpp telemetry capability validation
- [ ] STEP 03 — System and GPU collectors
- [ ] STEP 04 — PHP metrics API
- [ ] STEP 05 — Real-time dashboard
- [ ] STEP 06 — SQLite history
- [ ] STEP 07 — KUZAI-CHAT integration
- [ ] STEP 08 — Functional, security and overhead tests
- [ ] STEP 09 — Documentation, GitHub CI and GOGIT validation

## Status

Project documentation initialized. Runtime telemetry availability remains unverified. Implementation has not started.

Related project: [KUZAI-CHAT](https://github.com/Kusanagi8200/KUZAI-CHAT).

## Documentation convention

All active project documentation must end with the canonical THE KUZ NETWORK signature shown below. Historical backups and immutable evidence are excluded from retroactive edits.

---

##### **`THE KUZ NETWORK - KUSANAGI8200 - @2026`**
