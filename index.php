<?php $ip = $_SERVER['SERVER_ADDR'] ?? 'No disponible'; ?>
<?php require __DIR__ . "/datos.php"; $docker = leer_contenedores(); $corriendo = count(array_filter($docker["lista"], function ($c) { return $c["estado"] === "running"; })); ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Empresarial</title>
    <link rel="stylesheet" href="css/estilos.css?v=5">
</head>
<body>
    <div class="barra-superior">Universidad Técnica de Ambato · Ingeniería en Telecomunicaciones</div>

    <header class="hero">
        <span class="etiqueta">Comunicaciones Avanzadas</span>
        <h1>Portal Empresarial</h1>
        <p>Plataforma de Comunicaciones Empresariales</p>

        <div class="ip-servidor">
            <span class="punto"></span> Servidor: <strong><?= htmlspecialchars($ip) ?></strong>
        </div>

        <div class="grafica">
            <svg viewBox="0 0 140 140" class="dona" role="img" aria-label="Estado de los componentes">
                <circle class="dona-fondo" cx="70" cy="70" r="54" transform="rotate(-90 70 70)"></circle>
                <circle class="dona-activo" id="dona-activo" cx="70" cy="70" r="54" transform="rotate(-90 70 70)"></circle>
                <text x="70" y="70" id="dona-texto">0/0</text>
            </svg>
            <ul class="leyenda">
                <li><span class="color verde"></span><strong id="total-activos">0</strong> Activos</li>
                <li><span class="color naranja"></span><strong id="total-pendientes">0</strong> Pendientes</li>
            </ul>
        </div>
    </header>

    <main>
        <h2 class="titulo-seccion">Componentes de la plataforma</h2>

        <div class="contenedor">
            <section class="tarjeta activo">
                <div class="icono">&#128421;</div>
                <h2>Servidor</h2>
                <p>Rocky Linux 8.10 - Apache activo</p>
                <span class="ip">IP: <?= htmlspecialchars($ip) ?></span>
            </section>

            <section class="tarjeta activo">
                <div class="icono">&#127760;</div>
                <h2>Red</h2>
                <p>Configuración de red operativa</p>
            </section>

            <section class="tarjeta activo">
                <div class="icono">&#128190;</div>
                <h2>Base de datos</h2>
                <p>MariaDB en funcionamiento</p>
            </section>

            <a class="enlace-tarjeta" href="dashboard.php">
            <section class="tarjeta activo">
                <div class="icono">&#128202;</div>
                <h2>Dashboard</h2>
                <p>Monitoreo del servidor en tiempo real</p>
                <span class="ver">Abrir dashboard &rarr;</span>
            </section>
            </a>

            <a class="enlace-tarjeta" href="dashboard.php#contenedores">
            <section class="tarjeta activo">
                <div class="icono">&#128230;</div>
                <h2>Contenedores</h2>
                <p>Docker · <?= $corriendo ?> en ejecución</p>
                <span class="ver">Ver detalle &rarr;</span>
            </section>
            </a>

            <section class="tarjeta pendiente">
                <div class="icono">&#128225;</div>
                <h2>IoT</h2>
                <p>Próximamente</p>
            </section>

            <section class="tarjeta pendiente">
                <div class="icono">&#128222;</div>
                <h2>Telefonía IP</h2>
                <p>Próximamente</p>
            </section>
        </div>

        <h2 class="titulo-seccion">Accesos rápidos</h2>
        <div class="accesos">
            <a class="acceso" href="dashboard.php">
                <span class="acceso-icono">&#128202;</span>
                <span><strong>Dashboard</strong><small>Monitoreo del servidor</small></span>
            </a>
            <a class="acceso" href="http://<?= htmlspecialchars($ip) ?>:8080/">
                <span class="acceso-icono">&#127970;</span>
                <span><strong>Sitio NOVATECH</strong><small>WordPress en Docker · puerto 8080</small></span>
            </a>
            <a class="acceso" href="http://<?= htmlspecialchars($ip) ?>:8080/wp-admin/">
                <span class="acceso-icono">&#128736;</span>
                <span><strong>Administración NOVATECH</strong><small>Panel de WordPress (Docker)</small></span>
            </a>
            <a class="acceso" href="http://<?= htmlspecialchars($ip) ?>/wordpress/">
                <span class="acceso-icono">&#128221;</span>
                <span><strong>WordPress del servidor</strong><small>Instalación de la Práctica 3</small></span>
            </a>
        </div>
    </main>

    <footer>
        <strong>Lizbeth Muquinche</strong> · Comunicaciones Avanzadas
    </footer>

    <script src="js/app.js?v=2"></script>
</body>
</html>
