archivo="/run/secrets/db_app_password"
if [ ! -s "$archivo" ]; then
    echo "usuario_app.sh: falta el secreto db_app_password" >&2
    exit 1
fi

clave="$(cat "$archivo")"
clave="${clave//$'\r'/}"     
clave="${clave//\'/\'\'}"        

sql="CREATE USER IF NOT EXISTS 'clinica_app'@'%' IDENTIFIED BY '${clave}';
ALTER USER 'clinica_app'@'%' IDENTIFIED BY '${clave}';
GRANT SELECT, INSERT, UPDATE, DELETE, EXECUTE ON clinica_veterinaria.* TO 'clinica_app'@'%';
FLUSH PRIVILEGES;"


if declare -F docker_process_sql > /dev/null; then
    docker_process_sql --database=mysql <<< "$sql"
else
    MYSQL_PWD="$(cat "${MYSQL_ROOT_PASSWORD_FILE:-/run/secrets/db_password}")" \
        mysql --protocol=socket -uroot --database=mysql <<< "$sql"
fi

echo "usuario_app.sh: usuario clinica_app creado"

#las contraseñas de los usuarios de prueba, quedan como temporales y hay que cambiarlas al entrar
if [ "${CONTRASENAS_TEMPORALES:-0}" = "1" ]; then
    temporal="/docker-entrypoint-initdb.d/produccion/contrasenas_temporales.sql"
    if declare -F docker_process_sql > /dev/null; then
        docker_process_sql < "$temporal"
    else
        MYSQL_PWD="$(cat "${MYSQL_ROOT_PASSWORD_FILE:-/run/secrets/db_password}")" \
            mysql --protocol=socket -uroot < "$temporal"
    fi
    echo "usuario_app.sh: contraseñas de prueba marcadas como temporales"
    unset temporal
fi

unset archivo clave sql
