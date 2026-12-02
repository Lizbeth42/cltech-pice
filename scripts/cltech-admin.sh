#!/bin/bash
# =====================================================================
#  CL TECH Components - Script de administración del servidor PICE
#  Uso:  sudo cltech-admin.sh            (menú interactivo)
#        sudo cltech-admin.sh estado     (solo muestra el estado)
#        sudo cltech-admin.sh respaldo   (solo respalda la base de datos)
# =====================================================================

SERVICIOS="httpd mariadb sshd docker firewalld"
CONTENEDORES="novatech_db novatech_wp"
BD="cltech"
DIR_RESPALDOS="/root/respaldos"
LOG="/var/log/cltech-admin.log"

VERDE="\e[32m"; ROJO="\e[31m"; AMARILLO="\e[33m"; AZUL="\e[36m"; NEGRITA="\e[1m"; FIN="\e[0m"

registrar() { echo "$(date '+%F %T') [$USER] $1" >> "$LOG"; }

titulo() {
  echo -e "\n${AZUL}${NEGRITA}=== $1 ===${FIN}"
}

requiere_root() {
  if [ "$EUID" -ne 0 ]; then
    echo -e "${ROJO}Ejecute este script con sudo o como root.${FIN}"
    exit 1
  fi
}

estado_servicios() {
  titulo "Estado de servicios - $(hostname) ($(hostname -I | awk '{print $1}'))"
  local caidos=0
  for s in $SERVICIOS; do
    if systemctl is-active --quiet "$s"; then
      printf "  %-12s ${VERDE}● activo${FIN}\n" "$s"
    else
      printf "  %-12s ${ROJO}● detenido${FIN}\n" "$s"
      caidos=$((caidos + 1))
    fi
  done
  titulo "Contenedores Docker"
  docker ps -a --format "  {{.Names}}\t{{.Status}}" 2>/dev/null || echo "  Docker no disponible"
  [ "$caidos" -gt 0 ] && echo -e "\n${AMARILLO}Hay $caidos servicio(s) detenido(s). Use la opción 3 para restaurarlos.${FIN}"
}

recursos() {
  titulo "Recursos del servidor"
  echo "  Tiempo encendido : $(uptime -p)"
  echo "  Carga (1/5/15 m) : $(cut -d' ' -f1-3 /proc/loadavg)"
  free -m | awk 'NR==2{printf "  Memoria RAM      : %s MB de %s MB (%.1f %%)\n", $3, $2, $3*100/$2}'
  df -h / | awk 'NR==2{printf "  Disco raíz       : %s de %s (%s)\n", $3, $2, $5}'
  echo "  Procesos activos : $(ps -e --no-headers | wc -l)"
  titulo "Procesos que más CPU consumen"
  ps -eo pid,user,%cpu,%mem,comm --sort=-%cpu | head -6 | sed 's/^/  /'
}

restaurar() {
  titulo "Restaurando servicios detenidos"
  for s in $SERVICIOS; do
    if ! systemctl is-active --quiet "$s"; then
      echo -n "  Iniciando $s... "
      if systemctl start "$s"; then echo -e "${VERDE}OK${FIN}"; registrar "Servicio $s iniciado";
      else echo -e "${ROJO}ERROR${FIN}"; registrar "Falló el inicio de $s"; fi
    fi
  done
  for c in $CONTENEDORES; do
    if [ "$(docker inspect -f '{{.State.Running}}' "$c" 2>/dev/null)" != "true" ]; then
      echo -n "  Iniciando contenedor $c... "
      docker start "$c" >/dev/null 2>&1 && echo -e "${VERDE}OK${FIN}" && registrar "Contenedor $c iniciado" || echo -e "${ROJO}ERROR${FIN}"
    fi
  done
  echo -e "  ${VERDE}Revisión completada.${FIN}"
}

respaldo() {
  titulo "Respaldo de la base de datos $BD"
  mkdir -p "$DIR_RESPALDOS" && chmod 700 "$DIR_RESPALDOS"
  local archivo="$DIR_RESPALDOS/${BD}_$(date +%Y%m%d_%H%M%S).sql.gz"
  local dump; dump=$(command -v mariadb-dump || command -v mysqldump)
  if [ -n "$dump" ] && (set -o pipefail; "$dump" --single-transaction "$BD" 2>/dev/null | gzip > "$archivo"); then
    echo -e "  ${VERDE}Respaldo creado:${FIN} $archivo ($(du -h "$archivo" | cut -f1))"
    registrar "Respaldo creado: $archivo"
    ls -1t "$DIR_RESPALDOS"/${BD}_*.sql.gz | tail -n +8 | xargs -r rm -f    # conserva los 7 últimos
  else
    rm -f "$archivo"
    echo -e "  ${ROJO}No se pudo crear el respaldo. ¿MariaDB está activo?${FIN}"
    registrar "Falló el respaldo de $BD"
  fi
  echo "  Respaldos disponibles:"
  ls -1sh "$DIR_RESPALDOS"/${BD}_*.sql.gz 2>/dev/null | sed 's/^/    /'
}

seguridad() {
  titulo "Últimos accesos al servidor"
  last -n 8 | sed 's/^/  /'
  titulo "Intentos fallidos de SSH (últimos 5)"
  journalctl -u sshd --no-pager 2>/dev/null | grep -i "failed password" | tail -5 | sed 's/^/  /' || true
  titulo "Últimos errores de Apache"
  tail -n 5 /var/log/httpd/error_log 2>/dev/null | sed 's/^/  /'
  titulo "Usuarios del equipo CL TECH"
  getent group cltech >/dev/null && for u in $(getent group cltech | cut -d: -f4 | tr ',' ' '); do
    echo "  $u -> $(id -nG "$u")"
  done || echo "  Aún no existe el grupo cltech"
}

menu() {
  while true; do
    echo -e "\n${NEGRITA}${AZUL}╔══════════════════════════════════════════╗"
    echo -e "║   CL TECH Components · Servidor PICE     ║"
    echo -e "╚══════════════════════════════════════════╝${FIN}"
    echo "  1) Estado de servicios y contenedores"
    echo "  2) Recursos del servidor (CPU, RAM, disco)"
    echo "  3) Restaurar servicios detenidos"
    echo "  4) Respaldar la base de datos del portal"
    echo "  5) Seguridad: accesos, errores y usuarios"
    echo "  0) Salir"
    read -rp "  Elija una opción: " op
    case "$op" in
      1) estado_servicios ;;
      2) recursos ;;
      3) restaurar ;;
      4) respaldo ;;
      5) seguridad ;;
      0) echo "  Hasta luego."; exit 0 ;;
      *) echo -e "  ${AMARILLO}Opción no válida.${FIN}" ;;
    esac
    read -rp "  Presione Enter para continuar..." _
  done
}

requiere_root
case "$1" in
  estado)   estado_servicios; recursos ;;
  respaldo) respaldo ;;
  "")       menu ;;
  *)        echo "Uso: $0 [estado|respaldo]"; exit 1 ;;
esac
