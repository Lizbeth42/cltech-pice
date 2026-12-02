-- =====================================================================
-- CL TECH Components - Base de datos del Portal PICE
-- Ejecutar en Rocky como root:   mysql -u root -p < sql/cltech.sql
-- =====================================================================
SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS cltech CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cltech;

-- Usuario de la aplicación (cambie la clave y póngala igual en config.php)
CREATE USER IF NOT EXISTS 'cltech_app'@'localhost' IDENTIFIED BY 'CAMBIAR_CLAVE';
GRANT SELECT, INSERT, UPDATE, DELETE ON cltech.* TO 'cltech_app'@'localhost';
FLUSH PRIVILEGES;

-- ---------- Usuarios del portal (roles diferenciados) ----------
CREATE TABLE IF NOT EXISTS usuarios (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  usuario       VARCHAR(40)  NOT NULL UNIQUE,
  nombre        VARCHAR(100) NOT NULL,
  clave_hash    VARCHAR(255) NOT NULL,
  rol           ENUM('admin','tecnico') NOT NULL DEFAULT 'tecnico',
  activo        TINYINT(1)   NOT NULL DEFAULT 1,
  ultimo_acceso DATETIME     NULL
) ENGINE=InnoDB;

-- ---------- Directorio telefónico corporativo ----------
CREATE TABLE IF NOT EXISTS directorio (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  extension    VARCHAR(5)   NOT NULL UNIQUE,
  nombre       VARCHAR(100) NOT NULL,
  departamento VARCHAR(60)  NOT NULL,
  sede         ENUM('Ambato','Quito') NOT NULL,
  central      VARCHAR(60)  NOT NULL
) ENGINE=InnoDB;

-- ---------- Aplicación: gestión de incidencias ----------
CREATE TABLE IF NOT EXISTS incidencias (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  cliente        VARCHAR(100)  NOT NULL,
  contacto       VARCHAR(120)  NOT NULL,
  producto       VARCHAR(120)  NOT NULL,
  tipo           ENUM('Garantía','Devolución','Falla técnica','Consulta técnica','Envío') NOT NULL,
  prioridad      ENUM('Baja','Media','Alta','Crítica') NOT NULL DEFAULT 'Media',
  estado         ENUM('Abierta','En proceso','Resuelta','Cerrada') NOT NULL DEFAULT 'Abierta',
  sede           ENUM('Ambato','Quito') NOT NULL,
  responsable    VARCHAR(100)  NOT NULL,
  descripcion    TEXT          NOT NULL,
  solucion       TEXT          NULL,
  creado_por     INT           NULL,
  creado_en      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado_en DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (creado_por) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------- Datos iniciales ----------
-- Las contraseñas definitivas se asignan al ejecutar instalar.sh
INSERT IGNORE INTO usuarios (usuario, nombre, clave_hash, rol) VALUES
 ('admin',   'Administrador CL TECH', '$2y$10$1cASq3m5PdstIixTQo0Zb.9ZCKpJIusSmcJ0m6APKcmYaxraE/MRy', 'admin'),
 ('soporte', 'Técnico de soporte',    '$2y$10$VFE3V8o6uaIb7mBRhtyUgO/TfRLlR9/AUXU3XGkdaHTqN/IsBW9EW', 'tecnico');

INSERT IGNORE INTO directorio (extension, nombre, departamento, sede, central) VALUES
 ('1001', 'Lizbeth Muquinche', 'Gerencia',           'Ambato', 'PBX 1 - Matriz Ambato'),
 ('1002', 'Marco Chimborazo',  'Ventas',             'Ambato', 'PBX 1 - Matriz Ambato'),
 ('2001', 'Bodega Quito',      'Bodega y despachos', 'Quito',  'PBX 2 - Sucursal Quito'),
 ('2002', 'Soporte Quito',     'Soporte técnico',    'Quito',  'PBX 2 - Sucursal Quito');

INSERT INTO incidencias (cliente, contacto, producto, tipo, prioridad, estado, sede, responsable, descripcion, solucion, creado_por)
SELECT * FROM (SELECT
 'Laboratorio de Telecomunicaciones UTA' AS c, 'laboratorio@uta.edu.ec' AS ct, 'Módulo LoRa SX1278 (433 MHz)' AS p, 'Falla técnica' AS t, 'Alta' AS pr, 'En proceso' AS e, 'Ambato' AS s, 'Soporte técnico (2002)' AS r,
 'Dos módulos no superan 50 m de alcance con la antena incluida; se solicita revisión.' AS d, NULL AS so, 1 AS u
 UNION ALL SELECT 'Carlos Pérez', '0987654321', 'Arduino UNO R3', 'Garantía', 'Media', 'Abierta', 'Quito', 'Soporte técnico (2002)',
 'La placa no es reconocida por el puerto USB tras dos días de uso.', NULL, 1
 UNION ALL SELECT 'AgroSensores Tungurahua', 'compras@agrosensores.ec', 'Sensores DHT22 (lote de 20)', 'Devolución', 'Baja', 'Resuelta', 'Ambato', 'Ventas (1002)',
 'El cliente recibió DHT11 en lugar de DHT22.', 'Se reemplazó el lote completo y se emitió nota de crédito.', 1
 UNION ALL SELECT 'María Gómez', '0991234567', 'Kit ESP32 + sensores', 'Envío', 'Crítica', 'Abierta', 'Quito', 'Bodega y despachos (2001)',
 'Pedido para feria de proyectos con 3 días de retraso en la entrega.', NULL, 1
) AS semilla
WHERE NOT EXISTS (SELECT 1 FROM incidencias);
