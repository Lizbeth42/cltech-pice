<?php
// Telefonía IP: centrales y directorio corporativo de extensiones
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/metricas.php';
require_once __DIR__ . '/includes/layout.php';
$u = requiere_login();

const SEDES_DIR = ['Ambato', 'Quito'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valido() || !es_admin()) {
        flash('error', 'Acción no permitida.');
    } elseif (($_POST['accion'] ?? '') === 'eliminar') {
        db()->prepare('DELETE FROM directorio WHERE id = ?')->execute([(int)$_POST['id']]);
        flash('ok', 'Extensión eliminada del directorio.');
    } else {
        $ext  = trim($_POST['extension'] ?? '');
        $nom  = trim($_POST['nombre'] ?? '');
        $dep  = trim($_POST['departamento'] ?? '');
        $sede = $_POST['sede'] ?? '';
        if (!preg_match('/^\d{3,5}$/', $ext) || mb_strlen($nom) < 3 || mb_strlen($dep) < 3 || !in_array($sede, SEDES_DIR, true)) {
            flash('error', 'Datos no válidos: la extensión debe tener de 3 a 5 dígitos y el nombre y el departamento al menos 3 caracteres.');
        } else {
            try {
                $central = $sede === 'Ambato' ? 'PBX 1 - Matriz Ambato' : 'PBX 2 - Sucursal Quito';
                db()->prepare('INSERT INTO directorio (extension, nombre, departamento, sede, central) VALUES (?,?,?,?,?)')
                    ->execute([$ext, $nom, $dep, $sede, $central]);
                flash('ok', "Extensión $ext agregada al directorio.");
            } catch (PDOException $ex) {
                flash('error', "La extensión $ext ya existe.");
            }
        }
    }
    header('Location: directorio.php');
    exit;
}

$pbx = estado_centrales($CENTRALES);
$dir = db()->query('SELECT * FROM directorio ORDER BY sede, extension')->fetchAll();
$etiqueta = ['activo' => 'Operativa', 'caido' => 'Sin respuesta', 'sin_configurar' => 'Por configurar'];

encabezado('Telefonía IP', 'directorio');
?>
<section class="grid-2">
  <?php foreach ($pbx as $c): ?>
    <div class="card pbx">
      <div class="card-h"><h2>☎ <?= e($c['nombre']) ?></h2><em class="pill <?= $c['estado'] ?>"><?= $etiqueta[$c['estado']] ?></em></div>
      <dl class="info">
        <dt>Dirección IP</dt><dd><code><?= $c['ip'] ? e($c['ip']) : 'Por definir en config.php' ?></code></dd>
        <dt>Extensiones</dt><dd><?= e($c['rango']) ?></dd>
        <dt>Señalización</dt><dd>SIP · UDP 5060</dd>
        <dt>Voz</dt><dd>RTP · UDP 10000–20000 · G.711</dd>
        <dt>Interconexión</dt><dd>Troncal SIP Ambato ↔ Quito</dd>
      </dl>
    </div>
  <?php endforeach; ?>
</section>

<section class="card">
  <div class="card-h"><h2>Directorio corporativo</h2><span class="muted small">Marque la extensión desde su softphone</span></div>
  <div class="tabla-wrap">
    <table class="tabla">
      <thead><tr><th>Extensión</th><th>Nombre</th><th>Departamento</th><th>Sede</th><th>Central</th><?php if (es_admin()): ?><th></th><?php endif; ?></tr></thead>
      <tbody>
      <?php foreach ($dir as $d): ?>
        <tr>
          <td><b class="ext"><?= e($d['extension']) ?></b></td>
          <td><?= e($d['nombre']) ?></td>
          <td><?= e($d['departamento']) ?></td>
          <td><?= e($d['sede']) ?></td>
          <td class="small muted"><?= e($d['central']) ?></td>
          <?php if (es_admin()): ?>
          <td><form method="post" class="inline" onsubmit="return confirm('¿Eliminar la extensión <?= e($d['extension']) ?>?')">
            <?= csrf_campo() ?><input type="hidden" name="accion" value="eliminar"><input type="hidden" name="id" value="<?= $d['id'] ?>">
            <button class="btn sm danger">Eliminar</button></form></td>
          <?php endif; ?>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php if (es_admin()): ?>
  <form method="post" class="filtros" style="margin-top:14px">
    <?= csrf_campo() ?><input type="hidden" name="accion" value="crear">
    <input name="extension" placeholder="Extensión" required pattern="\d{3,5}" style="max-width:110px">
    <input name="nombre" placeholder="Nombre" required minlength="3">
    <input name="departamento" placeholder="Departamento" required minlength="3">
    <select name="sede"><?= implode('', array_map(fn($s) => "<option>$s</option>", SEDES_DIR)) ?></select>
    <button class="btn primary">Agregar extensión</button>
  </form>
  <?php endif; ?>
</section>

<section class="card">
  <div class="card-h"><h2>Menú IVR</h2></div>
  <p class="muted">“Bienvenido a CL TECH Components, su distribuidora de componentes electrónicos e IoT…”</p>
  <ul class="ivr">
    <li><b>1</b> Ventas</li>
    <li><b>2</b> Soporte técnico y garantías</li>
    <li><b>3</b> Bodega y despachos</li>
    <li><b>4</b> Gerencia</li>
  </ul>
</section>
<?php pie(); ?>
