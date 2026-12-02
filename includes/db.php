<?php
// Conexión única a MariaDB mediante PDO (consultas preparadas)
require_once __DIR__ . '/../config.php';

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}

// Respaldo por si el servidor no tiene la extensión mbstring
if (!function_exists('mb_strlen')) {
    function mb_strlen($s) { return preg_match_all('/./us', (string)$s); }
    function mb_substr($s, $i, $l = null) { $c = preg_split('//u', (string)$s, -1, PREG_SPLIT_NO_EMPTY); return implode('', array_slice($c, $i, $l)); }
    function mb_strtoupper($s) { return strtoupper((string)$s); }
    function mb_strtolower($s) { return strtolower((string)$s); }
}

// Escapa texto para mostrarlo en HTML
function e($texto): string
{
    return htmlspecialchars((string)$texto, ENT_QUOTES, 'UTF-8');
}
