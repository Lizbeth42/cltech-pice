<?php
// Lectura de métricas REALES del servidor Rocky Linux (/proc y funciones de PHP)

function cpu_porcentaje(): float
{
    $leer = function () {
        $linea = explode(' ', preg_replace('/\s+/', ' ', trim(strtok(@file_get_contents('/proc/stat'), "\n"))));
        $valores = array_map('intval', array_slice($linea, 1));
        $inactivo = ($valores[3] ?? 0) + ($valores[4] ?? 0);   // idle + iowait
        return [array_sum($valores), $inactivo];
    };
    [$total1, $idle1] = $leer();
    usleep(250000);                                          // muestra de 0,25 s
    [$total2, $idle2] = $leer();
    $dt = $total2 - $total1;
    return $dt > 0 ? round(100 * (1 - ($idle2 - $idle1) / $dt), 1) : 0.0;
}

function memoria(): array
{
    $info = [];
    foreach (file('/proc/meminfo') as $l) {
        if (preg_match('/^(\w+):\s+(\d+)/', $l, $m)) {
            $info[$m[1]] = (int)$m[2];                         // kB
        }
    }
    $total = $info['MemTotal'] ?? 0;
    $libre = $info['MemAvailable'] ?? 0;
    $usada = $total - $libre;
    return [
        'total_mb' => round($total / 1024),
        'usada_mb' => round($usada / 1024),
        'pct'      => $total ? round(100 * $usada / $total, 1) : 0,
    ];
}

function disco(): array
{
    $total = @disk_total_space('/') ?: 0;
    $libre = @disk_free_space('/') ?: 0;
    $usado = $total - $libre;
    return [
        'total_gb' => round($total / 1073741824, 1),
        'usado_gb' => round($usado / 1073741824, 1),
        'pct'      => $total ? round(100 * $usado / $total, 1) : 0,
    ];
}

function tiempo_activo(): array
{
    $seg = (int)floatval(explode(' ', @file_get_contents('/proc/uptime'))[0] ?? 0);
    $d = intdiv($seg, 86400);
    $h = intdiv($seg % 86400, 3600);
    $m = intdiv($seg % 3600, 60);
    return ['segundos' => $seg, 'texto' => ($d ? "{$d} d " : '') . "{$h} h {$m} min"];
}

function info_sistema(): array
{
    $os = 'Linux';
    if (is_readable('/etc/os-release') && preg_match('/^PRETTY_NAME="?([^"\n]+)/m', file_get_contents('/etc/os-release'), $m)) {
        $os = $m[1];
    }
    $nucleos = preg_match_all('/^processor/m', @file_get_contents('/proc/cpuinfo') ?: '');
    $carga = function_exists('sys_getloadavg') ? sys_getloadavg() : [0, 0, 0];
    return [
        'hostname' => gethostname(),
        'ip'       => $_SERVER['SERVER_ADDR'] ?? '127.0.0.1',
        'os'       => $os,
        'kernel'   => php_uname('r'),
        'nucleos'  => max(1, $nucleos),
        'php'      => PHP_VERSION,
        'carga'    => array_map(fn($x) => round($x, 2), $carga),
    ];
}

// Comprueba si un servicio responde abriendo una conexión TCP a su puerto
function comprobar_puerto(string $host, int $puerto, float $espera = 0.5): array
{
    if ($host === '') {
        return ['estado' => 'sin_configurar', 'ms' => null];
    }
    $inicio = microtime(true);
    $conexion = @fsockopen($host, $puerto, $errno, $errstr, $espera);
    $ms = round((microtime(true) - $inicio) * 1000);
    if ($conexion) {
        fclose($conexion);
        return ['estado' => 'activo', 'ms' => $ms];
    }
    return ['estado' => 'caido', 'ms' => null];
}

function estado_servicios(array $servicios): array
{
    $res = [];
    foreach ($servicios as $s) {
        $r = comprobar_puerto($s['host'], $s['puerto']);
        $res[] = $s + $r;
    }
    return $res;
}

function estado_centrales(array $centrales): array
{
    $res = [];
    foreach ($centrales as $c) {
        $r = comprobar_puerto($c['ip'], $c['puerto'], 0.8);
        $res[] = $c + $r;
    }
    return $res;
}
