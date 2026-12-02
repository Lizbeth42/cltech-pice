#!/bin/bash
# =====================================================================
# CL TECH Components - Instalador del Portal PICE en Rocky Linux
# Uso (como root, dentro de /var/www/html/portal):   bash instalar.sh
# =====================================================================
set -e
cd "$(dirname "$0")"
echo "=== Instalación del Portal PICE - CL TECH Components ==="

# 1. Extensiones de PHP necesarias
echo "[1/5] Revisando extensiones de PHP..."
php -m | grep -qi pdo_mysql || dnf install -y php-mysqlnd
php -m | grep -qi mbstring  || dnf install -y php-mbstring || true

# 2. Contraseñas (no se guardan en GitHub)
echo "[2/5] Defina las contraseñas:"
read -rsp "  Contraseña para el usuario de base de datos cltech_app: " CLAVE_BD; echo
read -rsp "  Contraseña para el usuario 'admin' del portal: " CLAVE_ADMIN; echo
read -rsp "  Contraseña para el usuario 'soporte' del portal: " CLAVE_SOPORTE; echo
if [ -z "$CLAVE_BD" ] || [ -z "$CLAVE_ADMIN" ] || [ -z "$CLAVE_SOPORTE" ]; then
  echo "ERROR: ninguna contraseña puede quedar vacía."; exit 1
fi

# 3. Base de datos
echo "[3/5] Creando la base de datos cltech..."
MYSQL=(mysql -u root)
if ! "${MYSQL[@]}" -e "SELECT 1" >/dev/null 2>&1; then
  read -rsp "  Contraseña del usuario root de MariaDB: " CLAVE_ROOT; echo
  MYSQL=(mysql -u root "-p${CLAVE_ROOT}")
fi
CLAVE_SQL=${CLAVE_BD//\'/\'\'}
sed "s/CAMBIAR_CLAVE/${CLAVE_SQL//\//\\/}/" sql/cltech.sql | "${MYSQL[@]}"
HASH_A=$(php -r 'echo password_hash($argv[1], PASSWORD_DEFAULT);' "$CLAVE_ADMIN")
HASH_S=$(php -r 'echo password_hash($argv[1], PASSWORD_DEFAULT);' "$CLAVE_SOPORTE")
"${MYSQL[@]}" cltech -e "ALTER USER 'cltech_app'@'localhost' IDENTIFIED BY '${CLAVE_SQL}';
  UPDATE usuarios SET clave_hash='${HASH_A}' WHERE usuario='admin';
  UPDATE usuarios SET clave_hash='${HASH_S}' WHERE usuario='soporte';"

# 4. Archivo de configuración
echo "[4/5] Creando config.php..."
IP=$(hostname -I | awk '{print $1}')
php -r '
  $c = file_get_contents("config.example.php");
  $c = str_replace("CAMBIAR_CLAVE", addcslashes($argv[1], "\\\x27"), $c);
  $c = str_replace("http://10.10.10.128:8080", "http://" . $argv[2] . ":8080", $c);
  file_put_contents("config.php", $c);
' "$CLAVE_BD" "$IP"
chmod 640 config.php
chgrp apache config.php

# 5. Permisos y SELinux
echo "[5/5] Ajustando permisos y SELinux..."
restorecon -R . 2>/dev/null || true
setsebool -P httpd_can_network_connect 1 2>/dev/null || true
systemctl restart php-fpm 2>/dev/null || true
systemctl restart httpd

echo
echo "Listo. Abra en el navegador:  http://${IP}/portal/"
echo "Usuarios del portal: admin (administrador) y soporte (técnico)."
