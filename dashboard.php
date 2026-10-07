<?php
require __DIR__ . "/datos.php"; $docker = leer_contenedores();
date_default_timezone_set('America/Guayaquil');

function puerto_abierto($puerto) {
    $c = @fsockopen('127.0.0.1', $puerto, $errno, $errstr, 0.5);
    if ($c) { fclose($c); return true; }
    return false;
}

function gauge($pct) {
    $c = 2 * M_PI * 54;
    $d = $pct / 100 * $c;
    $color = $pct > 85 ? '#d64545' : ($pct > 70 ? '#e08a1e' : '#1f9d6b');
    return '<svg viewBox="0 0 140 140" class="gauge">'
         . '<circle class="g-fondo" cx="70" cy="70" r="54" transform="rotate(-90 70 70)"/>'
         . '<circle class="g-valor" cx="70" cy="70" r="54" stroke="' . $color . '" '
         . 'stroke-dasharray="' . round($d, 1) . ' ' . round($c - $d, 1) . '" transform="rotate(-90 70 70)"/>'
         . '<text x="70" y="70">' . $pct . '%</text></svg>';
}

$ip = $_SERVER['SERVER_ADDR'] ?? 'No disponible';

$so = 'Linux';
if (is_readable('/etc/os-release')) {
    $os = @parse_ini_file('/etc/os-release');
    $so = $os['PRETTY_NAME'] ?? $so;
}
$nucleos = max(1, preg_match_all('/^processor/m', file_get_contents('/proc/cpuinfo')));

$mem = [];
foreach (file('/proc/meminfo') as $linea) {
    if (preg_match('/^(\w+):\s+(\d+)/', $linea, $m)) {
        $mem[$m[1]] = $m[2] * 1024;
    }
}
$mem_total = $mem['MemTotal'] ?? 0;
$mem_usada = $mem_total - ($mem['MemAvailable'] ?? 0);
$mem_pct   = $mem_total ? round($mem_usada / $mem_total * 100) : 0;

$disco_total = disk_total_space('/');
$disco_usado = $disco_total - disk_free_space('/');
$disco_pct   = round($disco_usado / $disco_total * 100);

$carga     = sys_getloadavg();
$carga_pct = min(100, round($carga[0] / $nucleos * 100));

$seg    = (int) explode(' ', file_get_contents('/proc/uptime'))[0];
$uptime = floor($seg / 86400) . 'd ' . floor(($seg % 86400) / 3600) . 'h ' . floor(($seg % 3600) / 60) . 'm';

$servicios = [
    ['Apache',               'Servidor web',     80,   puerto_abierto(80)],
    ['SSH',                  'Acceso remoto',    22,   puerto_abierto(22)],
    ['MariaDB',              'Base de datos',    3306, puerto_abierto(3306) || file_exists('/var/lib/mysql/mysql.sock')],
    ['NOVATECH (Docker)',    'WordPress',        8080, puerto_abierto(8080)],
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="refresh" content="10">
    <title>Dashboard - Portal Empresarial</title>
    <link rel="stylesheet" href="css/estilos.css?v=5">
</head>
<body>
    <div class="barra-superior">Universidad Técnica de Ambato · Ingeniería en Telecomunicaciones</div>

    <header class="hero hero-compacto">
        <span class="etiqueta">Monitoreo en tiempo real</span>
        <h1>Dashboard del servidor</h1>
        <div class="ip-servidor">
            <span class="punto"></span> <?= htmlspecialchars(gethostname()) ?> · <strong><?= htmlspecialchars($ip) ?></strong>
        </div>
    </header>

    <main>
        <h2 class="titulo-seccion">Recursos del sistema</h2>
        <div class="contenedor">
            <div class="metrica">
                <h3>Sistema</h3>
                <div class="valor"><?= htmlspecialchars($so) ?></div>
                <div class="detalle">Kernel <?= htmlspecialchars(php_uname('r')) ?></div>
                <div class="detalle"><?= $nucleos ?> núcleo(s) · PHP <?= PHP_VERSION ?></div>
            </div>

            <div class="metrica">
                <h3>Tiempo encendido</h3>
                <div class="valor"><?= $uptime ?></div>
                <div class="detalle">Carga: <?= round($carga[0], 2) ?> · <?= round($carga[1], 2) ?> · <?= round($carga[2], 2) ?></div>
            </div>

            <div class="metrica">
                <h3>Memoria RAM</h3>
                <?= gauge($mem_pct) ?>
                <div class="detalle"><?= round($mem_usada / 1048576) ?> MB de <?= round($mem_total / 1048576) ?> MB</div>
            </div>

            <div class="metrica">
                <h3>Disco</h3>
                <?= gauge($disco_pct) ?>
                <div class="detalle"><?= round($disco_usado / 1073741824, 1) ?> GB de <?= round($disco_total / 1073741824, 1) ?> GB</div>
            </div>

            <div class="metrica">
                <h3>Carga de CPU</h3>
                <?= gauge($carga_pct) ?>
                <div class="detalle">Promedio de 1 minuto</div>
            </div>
        </div>

        <h2 class="titulo-seccion">Estado de los servicios</h2>
        <div class="contenedor">
            <?php foreach ($servicios as $s): ?>
            <div class="metrica servicio <?= $s[3] ? 'ok' : 'caido' ?>">
                <h3><?= $s[0] ?></h3>
                <div class="estado <?= $s[3] ? 'ok' : 'caido' ?>">
                    <span class="punto <?= $s[3] ? '' : 'rojo' ?>"></span><?= $s[3] ? 'En línea' : 'Caído' ?>
                </div>
                <div class="detalle"><?= $s[1] ?></div>
                <div class="puerto">Puerto <?= $s[2] ?></div>
            </div>
            <?php endforeach; ?>
        </div>

        <h2 class="titulo-seccion" id="contenedores">Contenedores Docker</h2>
        <div class="contenedor">
            <?php if (empty($docker['lista'])): ?>
            <div class="metrica"><h3>Sin datos</h3><div class="detalle">Aún no hay información de Docker. Espera un minuto y recarga.</div></div>
            <?php endif; ?>
            <?php foreach ($docker['lista'] as $c): $ok = ($c['estado'] === 'running'); ?>
            <div class="metrica servicio <?= $ok ? 'ok' : 'caido' ?>">
                <h3><?= htmlspecialchars($c['nombre']) ?></h3>
                <div class="estado <?= $ok ? 'ok' : 'caido' ?>">
                    <span class="punto <?= $ok ? '' : 'rojo' ?>"></span><?= $ok ? 'En ejecución' : 'Detenido' ?>
                </div>
                <div class="detalle"><?= htmlspecialchars($c['imagen']) ?></div>
                <div class="detalle"><?= htmlspecialchars($c['detalle']) ?></div>
                <div class="puerto"><?= $c['puertos'] !== '' ? htmlspecialchars($c['puertos']) : 'Sin puertos publicados' ?></div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php if ($docker['edad'] !== null && $docker['edad'] > 180): ?>
        <p class="aviso">Los datos de Docker tienen más de 3 minutos; revisa la tarea programada.</p>
        <?php endif; ?>

        <div class="volver"><a href="index.php">&larr; Volver al portal</a></div>
    </main>

    <footer>
        Actualizado: <strong><?= date('d/m/Y H:i:s') ?></strong> · se refresca cada 10 segundos
    </footer>
</body>
</html>
