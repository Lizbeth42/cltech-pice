<?php
// Aplicación empresarial: Gestión de incidencias de soporte, garantías y devoluciones
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
$u = requiere_login();

const TIPOS       = ['Garantía', 'Devolución', 'Falla técnica', 'Consulta técnica', 'Envío'];
const PRIORIDADES = ['Baja', 'Media', 'Alta', 'Crítica'];
const ESTADOS     = ['Abierta', 'En proceso', 'Resuelta', 'Cerrada'];
const SEDES       = ['Ambato', 'Quito'];

$responsables = db()->query("SELECT CONCAT(departamento, ' (', extension, ')') FROM directorio ORDER BY extension")->fetchAll(PDO::FETCH_COLUMN);

// ---------- Validación de datos ----------
function validar(array $d, array $responsables): array
{
    $err = [];
    $largo = fn($k, $min, $max) => mb_strlen(trim($d[$k] ?? '')) >= $min && mb_strlen(trim($d[$k] ?? '')) <= $max;
    if (!$largo('cliente', 3, 100))      $err[] = 'El cliente debe tener entre 3 y 100 caracteres.';
    $contacto = trim($d['contacto'] ?? '');
    if (!filter_var($contacto, FILTER_VALIDATE_EMAIL) && !preg_match('/^0\d{8,9}$/', $contacto)) {
        $err[] = 'El contacto debe ser un correo válido o un teléfono de 9 a 10 dígitos que empiece con 0.';
    }
    if (!$largo('producto', 2, 120))     $err[] = 'Indique el producto (2 a 120 caracteres).';
    if (!in_array($d['tipo'] ?? '', TIPOS, true))             $err[] = 'Tipo de incidencia no válido.';
    if (!in_array($d['prioridad'] ?? '', PRIORIDADES, true))  $err[] = 'Prioridad no válida.';
    if (!in_array($d['estado'] ?? '', ESTADOS, true))         $err[] = 'Estado no válido.';
    if (!in_array($d['sede'] ?? '', SEDES, true))             $err[] = 'Sede no válida.';
    if (!in_array($d['responsable'] ?? '', $responsables, true)) $err[] = 'Seleccione un responsable del directorio.';
    if (!$largo('descripcion', 10, 1000)) $err[] = 'La descripción debe tener entre 10 y 1000 caracteres.';
    if (in_array($d['estado'] ?? '', ['Resuelta', 'Cerrada'], true) && mb_strlen(trim($d['solucion'] ?? '')) < 5) {
        $err[] = 'Para marcarla como Resuelta o Cerrada, describa la solución aplicada.';
    }
    return $err;
}

$campos = ['cliente', 'contacto', 'producto', 'tipo', 'prioridad', 'estado', 'sede', 'responsable', 'descripcion', 'solucion'];
$errores = [];
$form = null;

// ---------- Acciones: crear, actualizar, eliminar ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valido()) {
        flash('error', 'La sesión del formulario expiró. Intente de nuevo.');
        header('Location: incidencias.php');
        exit;
    }
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'eliminar') {
        if (!es_admin()) {
            flash('error', 'Solo el administrador puede eliminar incidencias.');
        } else {
            db()->prepare('DELETE FROM incidencias WHERE id = ?')->execute([(int)$_POST['id']]);
            flash('ok', 'Incidencia INC-' . str_pad((int)$_POST['id'], 4, '0', STR_PAD_LEFT) . ' eliminada.');
        }
        header('Location: incidencias.php');
        exit;
    }

    $datos = array_map('trim', array_intersect_key($_POST, array_flip($campos)));
    $errores = validar($datos, $responsables);
    if (!$errores) {
        $valores = array_map(fn($c) => $datos[$c] ?? '', $campos);
        if ($accion === 'crear') {
            $sql = 'INSERT INTO incidencias (' . implode(',', $campos) . ', creado_por) VALUES (' . rtrim(str_repeat('?,', count($campos)), ',') . ', ?)';
            db()->prepare($sql)->execute([...$valores, $u['id']]);
            $id = db()->lastInsertId();
            flash('ok', 'Incidencia INC-' . str_pad($id, 4, '0', STR_PAD_LEFT) . ' registrada correctamente.');
        } else {
            $id = (int)$_POST['id'];
            $sql = 'UPDATE incidencias SET ' . implode(' = ?, ', $campos) . ' = ? WHERE id = ?';
            db()->prepare($sql)->execute([...$valores, $id]);
            flash('ok', 'Incidencia INC-' . str_pad($id, 4, '0', STR_PAD_LEFT) . ' actualizada.');
        }
        header('Location: incidencias.php');
        exit;
    }
    $form = $datos + ['id' => (int)($_POST['id'] ?? 0)];
}

// ---------- Formulario: nuevo o edición ----------
if (!$form && isset($_GET['editar'])) {
    $st = db()->prepare('SELECT * FROM incidencias WHERE id = ?');
    $st->execute([(int)$_GET['editar']]);
    $form = $st->fetch() ?: null;
}
if (!$form && isset($_GET['nueva'])) {
    $form = ['id' => 0, 'tipo' => 'Falla técnica', 'prioridad' => 'Media', 'estado' => 'Abierta', 'sede' => 'Ambato'];
}

// ---------- Consulta con filtros ----------
$filtro = [
    'q'         => trim($_GET['q'] ?? ''),
    'estado'    => in_array($_GET['estado'] ?? '', ESTADOS, true) ? $_GET['estado'] : '',
    'prioridad' => in_array($_GET['prioridad'] ?? '', PRIORIDADES, true) ? $_GET['prioridad'] : '',
    'sede'      => in_array($_GET['sede'] ?? '', SEDES, true) ? $_GET['sede'] : '',
];
$where = [];
$params = [];
if ($filtro['q'] !== '') {
    $where[] = '(cliente LIKE ? OR producto LIKE ? OR descripcion LIKE ?)';
    array_push($params, ...array_fill(0, 3, '%' . $filtro['q'] . '%'));
}
foreach (['estado', 'prioridad', 'sede'] as $c) {
    if ($filtro[$c] !== '') { $where[] = "$c = ?"; $params[] = $filtro[$c]; }
}
$sql = 'SELECT * FROM incidencias' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') .
       " ORDER BY FIELD(estado,'Abierta','En proceso','Resuelta','Cerrada'), FIELD(prioridad,'Crítica','Alta','Media','Baja'), creado_en DESC";
$st = db()->prepare($sql);
$st->execute($params);
$lista = $st->fetchAll();

$resumen = array_fill_keys(ESTADOS, 0);
foreach (db()->query('SELECT estado, COUNT(*) t FROM incidencias GROUP BY estado') as $r) {
    $resumen[$r['estado']] = (int)$r['t'];
}

function opciones(array $lista, $actual): string
{
    $h = '';
    foreach ($lista as $o) {
        $h .= '<option' . ($o === $actual ? ' selected' : '') . '>' . e($o) . '</option>';
    }
    return $h;
}
function codigo($id): string { return 'INC-' . str_pad($id, 4, '0', STR_PAD_LEFT); }
function slug($t): string { return str_replace([' ', 'í'], ['', 'i'], mb_strtolower($t)); }

encabezado('Gestión de incidencias', 'incidencias');
?>
<section class="kpis cuatro">
  <?php foreach ($resumen as $estado => $total): ?>
    <a class="kpi link <?= $filtro['estado'] === $estado ? 'sel' : '' ?>" href="?estado=<?= urlencode($estado) ?>">
      <span class="kpi-t"><?= e($estado) ?></span><b class="kpi-v"><?= $total ?></b>
    </a>
  <?php endforeach; ?>
</section>

<?php if ($form !== null): ?>
<section class="card">
  <div class="card-h">
    <h2><?= $form['id'] ? 'Editar ' . codigo($form['id']) : 'Registrar nueva incidencia' ?></h2>
    <a href="incidencias.php" class="small">✕ Cancelar</a>
  </div>
  <?php if ($errores): ?>
    <div class="flash error"><b>Revise los datos:</b><ul><?php foreach ($errores as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
  <?php endif; ?>
  <form method="post" class="form-grid">
    <?= csrf_campo() ?>
    <input type="hidden" name="accion" value="<?= $form['id'] ? 'actualizar' : 'crear' ?>">
    <input type="hidden" name="id" value="<?= (int)$form['id'] ?>">
    <label>Cliente *<input name="cliente" value="<?= e($form['cliente'] ?? '') ?>" required minlength="3" maxlength="100" placeholder="Nombre o institución"></label>
    <label>Contacto (correo o teléfono) *<input name="contacto" value="<?= e($form['contacto'] ?? '') ?>" required placeholder="cliente@correo.com o 0991234567"></label>
    <label>Producto *<input name="producto" value="<?= e($form['producto'] ?? '') ?>" required maxlength="120" placeholder="Ej. Módulo LoRa SX1278"></label>
    <label>Tipo *<select name="tipo"><?= opciones(TIPOS, $form['tipo'] ?? '') ?></select></label>
    <label>Prioridad *<select name="prioridad"><?= opciones(PRIORIDADES, $form['prioridad'] ?? '') ?></select></label>
    <label>Estado *<select name="estado"><?= opciones(ESTADOS, $form['estado'] ?? '') ?></select></label>
    <label>Sede *<select name="sede"><?= opciones(SEDES, $form['sede'] ?? '') ?></select></label>
    <label>Responsable *<select name="responsable"><option value="">Seleccione…</option><?= opciones($responsables, $form['responsable'] ?? '') ?></select></label>
    <label class="span-2">Descripción del problema *<textarea name="descripcion" rows="3" required minlength="10" maxlength="1000"><?= e($form['descripcion'] ?? '') ?></textarea></label>
    <label class="span-2">Solución aplicada<textarea name="solucion" rows="2" maxlength="1000" placeholder="Obligatoria al marcar Resuelta o Cerrada"><?= e($form['solucion'] ?? '') ?></textarea></label>
    <div class="span-2 acciones"><button class="btn primary"><?= $form['id'] ? 'Guardar cambios' : 'Registrar incidencia' ?></button></div>
  </form>
</section>
<?php endif; ?>

<section class="card">
  <div class="card-h">
    <h2>Incidencias registradas <span class="muted small">(<?= count($lista) ?>)</span></h2>
    <a href="?nueva=1" class="btn primary">+ Nueva incidencia</a>
  </div>
  <form class="filtros" method="get">
    <input name="q" value="<?= e($filtro['q']) ?>" placeholder="Buscar cliente, producto o descripción">
    <select name="estado"><option value="">Todos los estados</option><?= opciones(ESTADOS, $filtro['estado']) ?></select>
    <select name="prioridad"><option value="">Todas las prioridades</option><?= opciones(PRIORIDADES, $filtro['prioridad']) ?></select>
    <select name="sede"><option value="">Ambas sedes</option><?= opciones(SEDES, $filtro['sede']) ?></select>
    <button class="btn">Filtrar</button>
    <?php if (array_filter($filtro)): ?><a href="incidencias.php" class="small">Limpiar</a><?php endif; ?>
  </form>
  <div class="tabla-wrap">
    <table class="tabla">
      <thead><tr><th>Código</th><th>Cliente</th><th>Producto</th><th>Tipo</th><th>Prioridad</th><th>Estado</th><th>Sede</th><th>Responsable</th><th>Registro</th><th></th></tr></thead>
      <tbody>
      <?php if (!$lista): ?><tr><td colspan="10" class="muted center">No hay incidencias con esos filtros.</td></tr><?php endif; ?>
      <?php foreach ($lista as $i): ?>
        <tr>
          <td><b><?= codigo($i['id']) ?></b></td>
          <td><?= e($i['cliente']) ?><small class="block muted"><?= e($i['contacto']) ?></small></td>
          <td title="<?= e($i['descripcion']) ?>"><?= e($i['producto']) ?></td>
          <td><?= e($i['tipo']) ?></td>
          <td><em class="tag p-<?= slug($i['prioridad']) ?>"><?= e($i['prioridad']) ?></em></td>
          <td><em class="tag e-<?= slug($i['estado']) ?>"><?= e($i['estado']) ?></em></td>
          <td><?= e($i['sede']) ?></td>
          <td class="small"><?= e($i['responsable']) ?></td>
          <td class="small muted"><?= date('d/m/Y H:i', strtotime($i['creado_en'])) ?></td>
          <td class="nowrap">
            <a href="?editar=<?= $i['id'] ?>" class="btn sm">Editar</a>
            <?php if (es_admin()): ?>
              <form method="post" class="inline" onsubmit="return confirm('¿Eliminar <?= codigo($i['id']) ?>? Esta acción no se puede deshacer.')">
                <?= csrf_campo() ?><input type="hidden" name="accion" value="eliminar"><input type="hidden" name="id" value="<?= $i['id'] ?>">
                <button class="btn sm danger">Eliminar</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?php pie(); ?>
