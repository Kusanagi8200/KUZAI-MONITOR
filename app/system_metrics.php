<?php
declare(strict_types=1);

function collectSystemMetrics(): array
{
    $mem = [];
    foreach (file('/proc/meminfo', FILE_IGNORE_NEW_LINES) ?: [] as $line) {
        if (preg_match('/^(MemTotal|MemAvailable|SwapTotal|SwapFree):\s+(\d+)\s+kB$/', $line, $m)) {
            $mem[$m[1]] = (int) $m[2] * 1024;
        }
    }
    $cpu = null;
    $stat = @file_get_contents('/proc/stat');
    if (is_string($stat) && preg_match('/^cpu\s+([0-9 ]+)/m', $stat, $m)) {
        $ticks = array_map('intval', preg_split('/\s+/', trim($m[1])));
        if (count($ticks) >= 8) {
            $cpu = ['total_ticks' => array_sum(array_slice($ticks, 0, 8)), 'idle_ticks' => $ticks[3] + $ticks[4]];
        }
    }
    $network = [];
    foreach (file('/proc/net/dev', FILE_IGNORE_NEW_LINES) ?: [] as $line) {
        if (preg_match('/^\s*([^:]+):\s*(.+)$/', $line, $m)) {
            $fields = preg_split('/\s+/', trim($m[2]));
            if (count($fields) === 16) {
                $network[trim($m[1])] = ['rx_bytes' => (int) $fields[0], 'tx_bytes' => (int) $fields[8]];
            }
        }
    }
    $uptime = @file_get_contents('/proc/uptime');
    return [
        'cpu' => $cpu,
        'load_average' => sys_getloadavg(),
        'memory_bytes' => $mem,
        'disk' => ['total_bytes' => disk_total_space(__DIR__), 'free_bytes' => disk_free_space(__DIR__)],
        'network' => $network,
        'uptime_seconds' => is_string($uptime) ? (float) explode(' ', $uptime)[0] : null,
    ];
}

function collectGpuMetrics(): array
{
    $fields = ['name', 'utilization.gpu', 'temperature.gpu', 'memory.used', 'memory.total', 'power.draw', 'clocks.current.graphics'];
    $command = ['/usr/bin/timeout', '2s', 'nvidia-smi', '--query-gpu=' . implode(',', $fields), '--format=csv,noheader,nounits'];
    $process = @proc_open($command, [0 => ['file', '/dev/null', 'r'], 1 => ['pipe', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes);
    if (!is_resource($process)) {
        return ['available' => false, 'devices' => []];
    }
    $output = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    $status = proc_close($process);
    $devices = [];
    if ($status === 0 && is_string($output)) {
        foreach (explode("\n", trim($output)) as $line) {
            $values = array_map('trim', str_getcsv($line, ',', '"', ''));
            if (count($values) !== count($fields)) {
                continue;
            }
            $device = ['name' => $values[0]];
            foreach (array_slice($fields, 1, null, true) as $i => $field) {
                $device[$field] = is_numeric($values[$i]) ? (float) $values[$i] : null;
            }
            $devices[] = $device;
        }
    }
    return ['available' => count($devices) > 0, 'devices' => $devices];
}
