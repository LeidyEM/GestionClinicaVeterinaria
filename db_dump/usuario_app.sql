-- ==========================================================================
--  Usuario propio de la aplicación (se ejecuta una sola vez, al crear la base,
--  después de scripts.sql). La capa de datos ya no se conecta como root:
--  clinica_app solo puede leer, escribir y ejecutar procedimientos en
--  clinica_veterinaria; no puede borrar tablas ni ver otras bases.
--  La contraseña debe ser la misma de db_app_password.txt (si cambia una, cambie la otra).
-- ==========================================================================
CREATE USER IF NOT EXISTS 'clinica_app'@'%' IDENTIFIED BY 'zL654Gm3Bv21gzm3i4aBKPHK';
GRANT SELECT, INSERT, UPDATE, DELETE, EXECUTE ON clinica_veterinaria.* TO 'clinica_app'@'%';
FLUSH PRIVILEGES;
