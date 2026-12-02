<?php
// Dashboard principal del Portal PICE - CL TECH Components
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/metricas.php';
require_once __DIR__ . '/includes/layout.php';
$u = requiere_login();

// Primera carga desde el servidor; luego js/dashboard.js actualiza cada 3 s
$cpu  = cpu_porcentaje();
$ram  = memoria();
$dsk  = disco();
$up   = tiempo_activo();
$sis  = info_sistema();
$srv  = estado_servicios($SERVICIOS);
$pbx  = estado_centrales($CENTRALES);
$activos = count(array_filter($srv, fn($s) => $s['estado'] === 'activo'));

$inc = ['Abierta' => 0, 'En proceso' => 0, 'Resuelta' => 0, 'Cerrada' => 0];
$ultimas = [];
$directorio = [];
try {
    foreach (db()->query("SELECT estado, COUNT(*) t FROM incidencias GROUP BY estado") as $r) {
        $inc[$r['estado']] = (int)$r['t'];
    }
    $ultimas = db()->query("SELECT id, cliente, producto, prioridad, estado, sede FROM incidencias ORDER BY creado_en DESC LIMIT 5")->fetchAll();
    $directorio = db()->query("SELECT extension, nombre, departamento, sede FROM directorio ORDER BY extension")->fetchAll();
} catch (PDOException $ex) {
}

function clase_pct(float $p): string
{
    return $p >= 85 ? 'bad' : ($p >= 60 ? 'warn' : 'ok');
}
$etiqueta = ['activo' => 'Operativo', 'caido' => 'Detenido', 'sin_configurar' => 'Por configurar'];

encabezado('Centro de operaciones', 'dashboard');
?>
<div id="alerta" class="alerta" hidden></div>

<section class="kpis">
  <div class="kpi">
    <span class="kpi-t">Servidor</span>
    <b class="kpi-v ok-text">Activo</b>
    <small>Encendido: <span id="uptime"><?= e($up['texto']) ?></span></small>
  </div>
  <div class="kpi">
    <span class="kpi-t">Servicios</span>
    <b class="kpi-v" id="srv-total"><?= $activos ?> de <?= count($srv) ?></b>
    <small>en funcionamiento</small>
  </div>
  <div class="kpi">
    <span class="kpi-t">CPU</span>
    <b class="kpi-v" id="cpu-v"><?= $cpu ?> %</b>
    <div class="bar"><i id="cpu-b" class="<?= clase_pct($cpu) ?>" style="width:<?= $cpu ?>%"></i></div>
    <small id="cpu-s"><?= $sis['nucleos'] ?> núcleo(s) · carga <?= implode(' / ', $sis['carga']) ?></small>
  </div>
  <div class="kpi">
    <span class="kpi-t">Memoria RAM</span>
    <b class="kpi-v" id="ram-v"><?= $ram['pct'] ?> %</b>
    <div class="bar"><i id="ram-b" class="<?= clase_pct($ram['pct']) ?>" style="width:<?= $ram['pct'] ?>%"></i></div>
    <small id="ram-s"><?= $ram['usada_mb'] ?> MB de <?= $ram['total_mb'] ?> MB</small>
  </div>
  <div class="kpi">
    <span class="kpi-t">Almacenamiento</span>
    <b class="kpi-v" id="dsk-v"><?= $dsk['pct'] ?> %</b>
    <div class="bar"><i id="dsk-b" class="<?= clase_pct($dsk['pct']) ?>" style="width:<?= $dsk['pct'] ?>%"></i></div>
    <small id="dsk-s"><?= $dsk['usado_gb'] ?> GB de <?= $dsk['total_gb'] ?> GB</small>
  </div>
  <a class="kpi link" href="incidencias.php?estado=Abierta">
    <span class="kpi-t">Incidencias abiertas</span>
    <b class="kpi-v" id="inc-abiertas"><?= $inc['Abierta'] ?></b>
    <small><span id="inc-proceso"><?= $inc['En proceso'] ?></span> en proceso →</small>
  </a>
</section>

<section class="grid-2">
  <div class="card">
    <div class="card-h">
      <h2>Utilización de recursos</h2>
      <span class="muted small">Actualizado <b id="hora"><?= date('H:i:s') ?></b> · cada 3 s</span>
    </div>
    <svg id="grafico" viewBox="0 0 600 220" preserveAspectRatio="none" aria-label="Gráfico de CPU y RAM"></svg>
    <div class="leyenda"><span class="l-cpu">CPU</span><span class="l-ram">RAM</span><span class="muted small">Últimos 3 minutos</span></div>
  </div>

  <div class="card">
    <div class="card-h"><h2>Estado de servicios</h2></div>
    <ul class="servicios" id="servicios">
      <?php foreach ($srv as $s): ?>
        <li>
          <span><?= e($s['nombre']) ?><small>Puerto <?= $s['puerto'] ?><?= $s['critico'] ? ' · crítico' : '' ?></small></span>
          <em class="pill <?= $s['estado'] ?>"><?= $etiqueta[$s['estado']] ?></em>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>

<section class="grid-3">
  <div class="card">
    <div class="card-h"><h2>Información del servidor</h2></div>
    <dl class="info">
      <dt>Equipo</dt><dd><?= e($sis['hostname']) ?></dd>
      <dt>Dirección IP</dt><dd><code><?= e($sis['ip']) ?></code></dd>
      <dt>Sistema</dt><dd><?= e($sis['os']) ?></dd>
      <dt>Kernel</dt><dd><?= e($sis['kernel']) ?></dd>
      <dt>PHP</dt><dd><?= e($sis['php']) ?></dd>
      <dt>Usuario</dt><dd><?= e($u['usuario']) ?> (<?= e($u['rol']) ?>)</dd>
    </dl>
  </div>

  <div class="card">
    <div class="card-h"><h2>Telefonía IP</h2><a href="directorio.php" class="small">Directorio →</a></div>
    <ul class="servicios" id="centrales">
      <?php foreach ($pbx as $c): ?>
        <li>
          <span><?= e($c['nombre']) ?><small><?= $c['ip'] ? e($c['ip']) : 'IP sin definir' ?> · Ext. <?= e($c['rango']) ?></small></span>
          <em class="pill <?= $c['estado'] ?>"><?= $etiqueta[$c['estado']] ?></em>
        </li>
      <?php endforeach; ?>
    </ul>
    <table class="mini">
      <?php foreach ($directorio as $d): ?>
        <tr><td><b><?= e($d['extension']) ?></b></td><td><?= e($d['departamento']) ?></td><td class="muted"><?= e($d['sede']) ?></td></tr>
      <?php endforeach; ?>
    </table>
  </div>

  <div class="card">
    <div class="card-h"><h2>Últimas incidencias</h2><a href="incidencias.php" class="small">Ver todas →</a></div>
    <?php if (!$ultimas): ?><p class="muted">Sin incidencias registradas.</p><?php endif; ?>
    <ul class="lista-inc">
      <?php foreach ($ultimas as $i): ?>
        <li>
          <a href="incidencias.php?editar=<?= $i['id'] ?>"><b>INC-<?= str_pad($i['id'], 4, '0', STR_PAD_LEFT) ?></b> <?= e($i['producto']) ?></a>
          <small><?= e($i['cliente']) ?> · <?= e($i['sede']) ?></small>
          <span class="tags"><em class="tag p-<?= e(str_replace('í', 'i', mb_strtolower($i['prioridad']))) ?>"><?= e($i['prioridad']) ?></em><em class="tag e-<?= e(str_replace(' ', '', mb_strtolower($i['estado']))) ?>"><?= e($i['estado']) ?></em></span>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>
<?php pie('js/dashboard.js'); ?>
