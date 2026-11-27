#!/bin/bash
# ==========================================================================
#  Usuario propio de la aplicación (se ejecuta una sola vez, al crear la base,
#  después de scripts.sql: MySQL corre los archivos en orden alfabético).
#  La capa de datos no se conecta como root: clinica_app solo puede leer,
#  escribir y ejecutar procedimientos en clinica_veterinaria; no puede borrar
#  tablas ni ver otras bases.
#
#  La contraseña NO está escrita aquí: se lee del secreto de Docker
#  db_app_password (archivo db_app_password.txt, que no se sube a git).
#  Es la misma que usa la capa de datos, así que nunca quedan distintas.
# ==========================================================================
archivo="/run/secrets/db_app_password"
if [ ! -s "$archivo" ]; then
    echo "usuario_app.sh: falta el secreto db_app_password" >&2
    exit 1
fi

clave="$(cat "$archivo")"
clave="${clave//$'\r'/}"          # por si el .txt se guardó en Windows con CRLF
clave="${clave//\'/\'\'}"         # escapa comillas simples para SQL

sql="CREATE USER IF NOT EXISTS 'clinica_app'@'%' IDENTIFIED BY '${clave}';
ALTER USER 'clinica_app'@'%' IDENTIFIED BY '${clave}';
GRANT SELECT, INSERT, UPDATE, DELETE, EXECUTE ON clinica_veterinaria.* TO 'clinica_app'@'%';
FLUSH PRIVILEGES;"

# Si el entrypoint de MySQL "carga" este archivo, usa su función; si lo ejecuta aparte
# (en Windows los archivos suelen verse como ejecutables), se conecta como root por el socket.
if declare -F docker_process_sql > /dev/null; then
    docker_process_sql --database=mysql <<< "$sql"
else
    MYSQL_PWD="$(cat "${MYSQL_ROOT_PASSWORD_FILE:-/run/secrets/db_password}")" \
        mysql --protocol=socket -uroot --database=mysql <<< "$sql"
fi

echo "usuario_app.sh: usuario clinica_app creado"
unset archivo clave sql
