# Inference architecture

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

---

##### **`THE KUZ NETWORK - KUSANAGI8200 - @2026`**
