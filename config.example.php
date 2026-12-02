<?php
/*
 * CL TECH Components - Portal PICE
 * Copie este archivo como config.php y cambie los valores.
 * config.php NO se sube a GitHub (está en .gitignore).
 */

// ---------- Base de datos (MariaDB del servidor Rocky) ----------
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'cltech');
define('DB_USER', 'cltech_app');
define('DB_PASS', 'CAMBIAR_CLAVE');

// ---------- Empresa ----------
define('EMPRESA', 'CL TECH Components');
define('URL_WORDPRESS', 'http://10.10.10.128:8080');

// ---------- Servicios que vigila el dashboard ----------
// critico = true: si se cae, el dashboard muestra alerta roja.
$SERVICIOS = [
    ['nombre' => 'Apache (web)',       'host' => '127.0.0.1', 'puerto' => 80,   'critico' => true],
    ['nombre' => 'MariaDB',            'host' => '127.0.0.1', 'puerto' => 3306, 'critico' => true],
    ['nombre' => 'OpenSSH',            'host' => '127.0.0.1', 'puerto' => 22,   'critico' => false],
    ['nombre' => 'WordPress (Docker)', 'host' => '127.0.0.1', 'puerto' => 8080, 'critico' => false],
];

// ---------- Centrales telefónicas Issabel / Asterisk ----------
// Escriba la IP de cada central. Si la deja vacía, aparece "Por configurar".
// Se comprueba el puerto web de Issabel (443).
$CENTRALES = [
    ['nombre' => 'PBX 1 - Matriz Ambato',  'ip' => '', 'puerto' => 443, 'rango' => '1001 - 1002'],
    ['nombre' => 'PBX 2 - Sucursal Quito', 'ip' => '', 'puerto' => 443, 'rango' => '2001 - 2002'],
];
