# CL TECH Components · Portal Empresarial PICE

Portal interno de **CL TECH Components**, distribuidora de componentes electrónicos e IoT con sedes en Ambato y Quito.
Proyecto final integrador de la asignatura **Comunicaciones Avanzadas** – Universidad Técnica de Ambato.

## Funcionalidades
| Módulo | Descripción |
|---|---|
| Inicio y cierre de sesión | Usuarios en MariaDB con contraseñas cifradas (`password_hash`) y dos roles: administrador y técnico |
| Dashboard principal | CPU, RAM, almacenamiento y tiempo de actividad **reales** del servidor, actualizados cada 3 s, con gráfico histórico |
| Estado de servicios | Apache, MariaDB, OpenSSH y WordPress (Docker); alerta automática si alguno se detiene |
| Telefonía IP | Estado de las centrales Issabel de Ambato y Quito, directorio corporativo y menú IVR |
| Gestión de incidencias | Aplicación propia con registro, consulta, filtros, modificación y eliminación (solo administrador) |

## Tecnologías
Rocky Linux 8.10 · Apache · PHP 8.2 (PDO) · MariaDB · HTML · CSS · JavaScript · Docker (WordPress) · Issabel/Asterisk · Git

## Estructura
```
portal/
├── index.php           Dashboard principal
├── login.php / logout.php
├── incidencias.php     Aplicación de gestión de incidencias (CRUD)
├── directorio.php      Telefonía IP y directorio corporativo
├── api/metricas.php    Métricas del servidor en JSON
├── includes/           Conexión, sesión, plantilla y lectura de métricas
├── css/ js/ img/
├── sql/cltech.sql      Estructura de la base de datos
├── config.example.php  Plantilla de configuración (config.php no se publica)
└── instalar.sh         Instalador para Rocky Linux
```

## Instalación
```bash
cd /var/www/html/portal
sudo bash instalar.sh
```
El instalador crea la base de datos `cltech`, pide las contraseñas, genera `config.php` y ajusta permisos y SELinux.

## Seguridad
- Las credenciales están solo en `config.php`, que está excluido del repositorio.
- Todas las consultas usan sentencias preparadas (PDO) y los formularios tienen protección CSRF.
- Solo el rol administrador puede eliminar registros.

## Integrantes
- Lizbeth Muquinche
- Marco Chimborazo
