<?php
// Devuelve en JSON las métricas reales del servidor. Lo consulta el dashboard cada 3 s.
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/metricas.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (!usuario_actual()) {
    http_response_code(401);
    echo json_encode(['error' => 'Sesión expirada']);
    exit;
}
session_write_close();   // no bloquear otras peticiones de la misma sesión

$datos = [
    'hora'    => date('H:i:s'),
    'cpu'     => cpu_porcentaje(),
    'ram'     => memoria(),
    'disco'   => disco(),
    'uptime'  => tiempo_activo(),
    'sistema' => info_sistema(),
];

// Los servicios y las centrales se revisan cuando el navegador lo pide (?servicios=1)
if (!empty($_GET['servicios'])) {
    $datos['servicios'] = estado_servicios($SERVICIOS);
    $datos['centrales'] = estado_centrales($CENTRALES);
    try {
        $datos['incidencias'] = db()->query(
            "SELECT estado, COUNT(*) AS total FROM incidencias GROUP BY estado"
        )->fetchAll(PDO::FETCH_KEY_PAIR);
    } catch (PDOException $ex) {
        $datos['incidencias'] = null;
    }
}

echo json_encode($datos, JSON_UNESCAPED_UNICODE);
