<?php
// Plantilla común: barra lateral, cabecera y pie del Portal PICE
function encabezado(string $titulo, string $activo): void
{
    $u = usuario_actual();
    $menu = [
        'dashboard'   => ['index.php',       'Dashboard',            '▦'],
        'incidencias' => ['incidencias.php', 'Incidencias',          '⚑'],
        'directorio'  => ['directorio.php',  'Telefonía IP',         '☎'],
    ];
    $flash = tomar_flash();
    ?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titulo) ?> | <?= e(EMPRESA) ?></title>
<link rel="icon" href="img/icono.png">
<link rel="stylesheet" href="css/cltech.css">
</head>
<body>
<div class="app">
  <aside class="sidebar" id="sidebar">
    <a class="brand" href="index.php">
      <img src="img/icono.png" alt="">
      <span>CL TECH<small>Portal PICE</small></span>
    </a>
    <nav>
      <?php foreach ($menu as $clave => [$url, $texto, $icono]): ?>
        <a href="<?= $url ?>" class="<?= $clave === $activo ? 'on' : '' ?>"><i><?= $icono ?></i><?= $texto ?></a>
      <?php endforeach; ?>
      <a href="<?= e(URL_WORDPRESS) ?>" target="_blank" rel="noopener"><i>◎</i>Sitio web</a>
    </nav>
    <div class="user">
      <div class="avatar"><?= e(mb_strtoupper(mb_substr($u['nombre'], 0, 1))) ?></div>
      <div><b><?= e($u['nombre']) ?></b><small><?= $u['rol'] === 'admin' ? 'Administrador' : 'Técnico de soporte' ?></small></div>
      <a href="logout.php" class="salir" title="Cerrar sesión">⏻</a>
    </div>
  </aside>
  <main class="main">
    <header class="top">
      <button class="menu-btn" onclick="document.getElementById('sidebar').classList.toggle('open')" aria-label="Menú">☰</button>
      <h1><?= e($titulo) ?></h1>
      <div class="top-right"><span class="live"><span class="dot"></span>Servidor <?= e($_SERVER['SERVER_ADDR'] ?? '') ?></span></div>
    </header>
    <?php if ($flash): ?>
      <div class="flash <?= e($flash['tipo']) ?>"><?= e($flash['mensaje']) ?></div>
    <?php endif; ?>
<?php
}

function pie(string $script = ''): void
{
    ?>
    <footer class="foot"><?= e(EMPRESA) ?> · Plataforma Inteligente de Comunicaciones Empresariales · <?= date('Y') ?></footer>
  </main>
</div>
<?php if ($script): ?><script src="<?= e($script) ?>"></script><?php endif; ?>
</body>
</html>
<?php
}
