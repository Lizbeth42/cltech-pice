<?php
// Lee el estado de los contenedores Docker generado por la tarea programada.
function leer_contenedores() {
    $archivo = __DIR__ . '/data/contenedores.txt';
    $lista = [];
    if (!is_readable($archivo)) {
        return ['lista' => [], 'edad' => null];
    }
    foreach (file($archivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $linea) {
        $p = explode('|', $linea);
        if (count($p) < 5) { continue; }
        $lista[] = [
            'nombre'  => $p[0],
            'imagen'  => $p[1],
            'estado'  => $p[2],
            'detalle' => $p[3],
            'puertos' => $p[4],
        ];
    }
    return ['lista' => $lista, 'edad' => time() - filemtime($archivo)];
}
