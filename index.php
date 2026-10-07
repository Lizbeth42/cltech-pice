<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Empresarial</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>
    <header class="hero">
        <span class="etiqueta">Comunicaciones Avanzadas</span>
        <h1>Portal Empresarial</h1>
        <p>Plataforma de Comunicaciones Empresariales</p>

        <div class="resumen">
            <div><strong id="total-activos">0</strong><span>Componentes activos</span></div>
            <div><strong id="total-pendientes">0</strong><span>Componentes planificados</span></div>
            <div><strong id="avance">0%</strong><span>Avance del proyecto</span></div>
        </div>
        <div class="progreso"><span id="barra-avance"></span></div>
    </header>

    <main>
        <h2 class="titulo-seccion">Componentes de la plataforma</h2>

        <div class="contenedor">
            <section class="tarjeta activo">
                <div class="icono">&#128421;</div>
                <h2>Servidor</h2>
                <p>Rocky Linux 8.10 - Apache activo</p>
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

            <section class="tarjeta pendiente">
                <div class="icono">&#128202;</div>
                <h2>Dashboard</h2>
                <p>Próximamente</p>
            </section>

            <section class="tarjeta pendiente">
                <div class="icono">&#128230;</div>
                <h2>Contenedores</h2>
                <p>Próximamente</p>
            </section>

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
    </main>

    <footer>
        <strong>Universidad Técnica de Ambato</strong> · Ingeniería en Telecomunicaciones<br>
        Lizbeth Muquinche · Vinicio Chimborazo
    </footer>

    <script src="js/app.js"></script>
</body>
</html>
