<?php
declare(strict_types=1);

function collectExtensaJson(string $route): ?array
{
    if (!in_array($route, ['/v1/models', '/metrics'], true)) {
        return null;
    }

    $curl = curl_init('http://127.0.0.1:8087' . $route);

    if ($curl === false) {
        return null;
    }

    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT_MS => 500,
        CURLOPT_TIMEOUT_MS => 2000,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_PROXY => '',
    ]);

    $body = curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);

    curl_close($curl);

    if (!is_string($body) || $status !== 200
        || strlen($body) > 1048576) {
        return null;
    }

    $data = json_decode($body, true);

    return is_array($data) ? $data : null;
}

function collectActiveModel(): ?string
{
    $data = collectExtensaJson('/v1/models');
    $id = $data['data'][0]['id'] ?? null;

    return is_string($id) && strlen($id) <= 256
        ? $id
        : null;
}

function extensaMetricNumber(
    array $data,
    string $key
): int|float|null {
    $value = $data[$key] ?? null;

    if (!is_int($value) && !is_float($value)) {
        return null;
    }

    return is_finite((float) $value) && $value >= 0
        ? $value
        : null;
}

function collectLlmMetrics(): array
{
    // Legacy metrics remain unavailable unless actually measured.
    $legacy = array_fill_keys([
        'prompt_tokens_total',
        'prompt_seconds_total',
        'tokens_predicted_total',
        'tokens_predicted_seconds_total',
        'n_decode_total',
        'n_tokens_max',
        'n_busy_slots_per_decode',
        'prompt_tokens_seconds',
        'predicted_tokens_seconds',
        'requests_processing',
        'requests_deferred',
    ], null);

    $data = collectExtensaJson('/metrics');
    $model = collectActiveModel();

    $result = [
        'available' => false,
        'provider' => 'extensa',
        'model' => $model,
        'metrics' => $legacy,
        'legacy_metrics_available' => false,
        'native_metrics' => [],
    ];

    if ($data === null) {
        return $result;
    }

    $native = [];

    foreach ([
        'requests_total',
        'tokens_processed',
        'active_expert_slots',
        'max_ctx',
        'current_pos',
        'kv_spill_pages',
        'kv_vram_cap_pages',
        'host_pin_ratio',
        'prefix_cache_hit_ratio',
    ] as $key) {
        $native[$key] = extensaMetricNumber($data, $key);
    }

    $native['cuda_healthy'] =
        is_bool($data['cuda_healthy'] ?? null)
            ? $data['cuda_healthy']
            : null;

    $groups = [
        'expert_cache' => [
            'hits', 'misses', 'hit_rate_pct',
            'decode_hits', 'decode_misses',
            'decode_hit_rate_pct',
        ],
        'speculative' => [
            'accepted', 'drafted', 'rounds',
            'avg_tokens_per_round',
            'branch_b_wins',
            'grammar_forced_tokens',
        ],
        'radix_prefix_cache' => [
            'hits', 'misses', 'nodes',
            'checkpoints', 'evictions',
            'tokens_saved', 'logical_ram_mib',
            'unique_ram_mib', 'logical_kv_pages',
            'unique_kv_pages', 'disk_mib',
            'disk_budget_mib',
        ],
    ];

    foreach ($groups as $group => $keys) {
        $source = is_array($data[$group] ?? null)
            ? $data[$group]
            : [];

        foreach ($keys as $key) {
            $native[$group][$key] =
                extensaMetricNumber($source, $key);
        }
    }

    $enabled = $data['speculative']['enabled'] ?? null;
    $disk = $data['radix_prefix_cache']['disk_enabled'] ?? null;

    $native['speculative']['enabled'] =
        is_bool($enabled) ? $enabled : null;

    $native['radix_prefix_cache']['disk_enabled'] =
        is_bool($disk) ? $disk : null;

    $accepted = $native['speculative']['accepted'];
    $drafted = $native['speculative']['drafted'];

    $native['speculative']['acceptance_pct'] =
        $accepted !== null && $drafted !== null
        && $drafted > 0 && $accepted <= $drafted
            ? 100.0 * $accepted / $drafted
            : null;

    $result['native_metrics'] = $native;

    $result['available'] =
        $model !== null
        && $native['cuda_healthy'] === true
        && $native['max_ctx'] !== null
        && $native['requests_total'] !== null
        && $native['tokens_processed'] !== null;

    return $result;
}
