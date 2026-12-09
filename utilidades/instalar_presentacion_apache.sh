#!/usr/bin/env bash
# Instala exclusivamente la copia ficticia de presentación, sin descargas.
set -euo pipefail

KIT_DIR="$(cd -- "$(dirname -- "$0")" && pwd)"
APP_DIR=/var/www/todosparauno-presentacion
APACHE_CONF=/etc/apache2/conf-available/todosparauno-presentacion.conf
DEMO_DB=todosparauno_presentacion
DEMO_USER=tpu_presentacion

if [[ ${EUID} -ne 0 ]]; then
    echo "Ejecutá: sudo bash \"$0\""
    exit 1
fi
for programa in php mariadb openssl sha256sum a2enconf apache2ctl systemctl; do
    command -v "$programa" >/dev/null || { echo "Falta el programa: $programa. Preparalo antes del día de la presentación."; exit 1; }
done
cd -- "$KIT_DIR"
sha256sum --quiet --check MANIFIESTO.sha256
php -r 'foreach (["pdo_mysql","mbstring","fileinfo","gd"] as $e) if (!extension_loaded($e)) { fwrite(STDERR,"Falta la extensión PHP: $e\n"); exit(1); }'
systemctl is-active --quiet apache2
systemctl is-active --quiet mariadb

if [[ -e "$APP_DIR" || -e "$APACHE_CONF" ]]; then
    echo "Ya existe una instalación o configuración con ese nombre. Se conserva sin sobrescribir."
    echo "Si ya la preparaste, abrí http://localhost/todosparauno-presentacion/"
    exit 1
fi
if [[ -n "$(mariadb --user=root --protocol=socket --batch --skip-column-names --execute="SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME='$DEMO_DB'")" ]]; then
    echo "Ya existe la base de presentación. No se modificó."
    exit 1
fi
if [[ "$(mariadb --user=root --protocol=socket --batch --skip-column-names --execute="SELECT COUNT(*) FROM mysql.user WHERE User='$DEMO_USER'")" != 0 ]]; then
    echo "Ya existe el usuario de presentación. No se modificó."
    exit 1
fi

# No se usa ni se copia la configuración privada del proyecto o del VPS.
DEMO_PASS="$(openssl rand -hex 24)"
DB_SOCKET="$(mariadb --user=root --protocol=socket --batch --skip-column-names --execute='SELECT @@socket')"
install -d -m 0755 "$APP_DIR"
cp -a -- aplicacion/. "$APP_DIR/"
chown -R root:www-data "$APP_DIR"
find "$APP_DIR" -type d -exec chmod 0755 {} +
find "$APP_DIR" -type f -exec chmod 0644 {} +

# Es una base nueva y vacía: no se importa sobre la base de desarrollo.
mariadb --user=root --protocol=socket < base-demostracion.sql
printf "CREATE USER '%s'@'localhost' IDENTIFIED BY '%s';\nGRANT SELECT,INSERT,UPDATE,DELETE ON \`%s\`.* TO '%s'@'localhost';\n" \
    "$DEMO_USER" "$DEMO_PASS" "$DEMO_DB" "$DEMO_USER" | mariadb --user=root --protocol=socket

export TPU_DEMO_PASS="$DEMO_PASS" TPU_DEMO_SOCKET="$DB_SOCKET" TPU_DEMO_APP="$APP_DIR"
php -r '
$c=["dsn"=>"mysql:unix_socket=".getenv("TPU_DEMO_SOCKET").";dbname=todosparauno_presentacion;charset=utf8mb4","usuario"=>"tpu_presentacion","password"=>getenv("TPU_DEMO_PASS")];
$p=getenv("TPU_DEMO_APP")."/config/conexion.local.php";
if (file_put_contents($p,"<?php return ".var_export($c,true).";\n")===false) exit(1);
chmod($p,0640);
'
unset TPU_DEMO_PASS TPU_DEMO_SOCKET TPU_DEMO_APP DEMO_PASS
chown root:www-data "$APP_DIR/config/"*.local.php
chmod 0640 "$APP_DIR/config/"*.local.php
install -d -o www-data -g www-data -m 0700 "$APP_DIR/data/usuarios"
install -d -o www-data -g www-data -m 0750 "$APP_DIR/public_php/subidas/campanas"

# La raíz pública contiene únicamente public_php y se admite acceso local.
cat > "$APACHE_CONF" <<'CONF'
Alias /todosparauno-presentacion /var/www/todosparauno-presentacion/public_php
<Directory /var/www/todosparauno-presentacion/public_php>
    Options -Indexes
    AllowOverride All
    Require local
</Directory>
CONF
if ! apache2ctl configtest; then
    echo "La configuración no pasó la validación. No se habilitó ni recargó Apache."
    exit 1
fi
a2enconf todosparauno-presentacion >/dev/null
if ! apache2ctl configtest; then
    a2disconf todosparauno-presentacion >/dev/null
    echo "La configuración no pasó la validación. Se deshabilitó la nueva configuración; Apache sigue sin cambios."
    exit 1
fi
systemctl reload apache2
echo
echo "Copia local preparada: http://localhost/todosparauno-presentacion/"
echo "Creadora: ana@todosparauno.test | Donante: bruno@todosparauno.test"
echo "Contraseña de las cuentas ficticias: Demo2026!"
echo "La base de desarrollo y el VPS no se modificaron. No requiere Python."
