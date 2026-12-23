<?php
declare(strict_types=1);

function collectActiveModel(): ?string
{
    $curl = curl_init('http://127.0.0.1:8080/v1/models');
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT_MS => 300,
        CURLOPT_TIMEOUT_MS => 800,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_PROXY => '',
    ]);
    $body = curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    curl_close($curl);
    if (!is_string($body) || $status !== 200) return null;
    $data = json_decode($body, true);
    $id = $data['data'][0]['id'] ?? null;
    return is_string($id) && strlen($id) <= 256 ? $id : null;
}

function collectLlmMetrics(): array
{
    $allowed = [
        'prompt_tokens_total', 'prompt_seconds_total',
        'tokens_predicted_total', 'tokens_predicted_seconds_total',
        'n_decode_total', 'n_tokens_max', 'n_busy_slots_per_decode',
        'prompt_tokens_seconds', 'predicted_tokens_seconds',
        'requests_processing', 'requests_deferred',
    ];
    $metrics = array_fill_keys($allowed, null);
    $curl = curl_init('http://127.0.0.1:8080/metrics');
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT_MS => 500,
        CURLOPT_TIMEOUT_MS => 1500,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_PROXY => '',
    ]);
    $body = curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    curl_close($curl);
    if (!is_string($body) || $status !== 200) {
        return ['available' => false, 'metrics' => $metrics];
    }
    foreach (explode("\n", $body) as $line) {
        if (preg_match('/^llamacpp:([a-z_]+)\s+(\S+)(?:\s+\d+)?\s*$/D', $line, $match)
            && array_key_exists($match[1], $metrics)
            && is_numeric($match[2])) {
            $value = (float) $match[2];
            if (is_finite($value) && $value >= 0) {
                $metrics[$match[1]] = $value;
            }
        }
    }
    return ['available' => !in_array(null, $metrics, true), 'metrics' => $metrics, 'model' => collectActiveModel()];
}
