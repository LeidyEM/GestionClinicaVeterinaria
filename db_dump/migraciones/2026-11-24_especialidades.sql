SET NAMES utf8mb4;
USE clinica_veterinaria;

-- 1) Catálogo
CREATE TABLE especialidades (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL UNIQUE
);

INSERT INTO especialidades (nombre) VALUES
    ('Medicina General'), ('Cirugía'), ('Dermatología'), ('Cardiología'),
    ('Odontología'), ('Oftalmología'), ('Traumatología'), ('Animales exóticos');

INSERT IGNORE INTO especialidades (nombre)
SELECT DISTINCT TRIM(especialidad) FROM veterinarios WHERE TRIM(especialidad) <> '';

INSERT IGNORE INTO especialidades (nombre)
SELECT DISTINCT TRIM(especialidad_remitida) FROM citas
WHERE especialidad_remitida IS NOT NULL AND TRIM(especialidad_remitida) <> '';

-- 2) Veterinarios
ALTER TABLE veterinarios ADD COLUMN especialidad_id INT NULL AFTER cedula;

UPDATE veterinarios v
JOIN especialidades e ON e.nombre = TRIM(v.especialidad)
SET v.especialidad_id = e.id;

ALTER TABLE veterinarios
    MODIFY especialidad_id INT NOT NULL,
    ADD CONSTRAINT fk_veterinarios_especialidad FOREIGN KEY (especialidad_id) REFERENCES especialidades(id),
    DROP COLUMN especialidad;

-- 3) Citas (remisión)
ALTER TABLE citas ADD COLUMN especialidad_remitida_id INT NULL AFTER observaciones;

UPDATE citas c
JOIN especialidades e ON e.nombre = TRIM(c.especialidad_remitida)
SET c.especialidad_remitida_id = e.id
WHERE c.especialidad_remitida IS NOT NULL;

ALTER TABLE citas
    ADD CONSTRAINT fk_citas_especialidad_remitida FOREIGN KEY (especialidad_remitida_id) REFERENCES especialidades(id),
    DROP COLUMN especialidad_remitida;

-- 4) Procedimientos que usaban las columnas de texto
DROP PROCEDURE IF EXISTS sp_obtener_cita;
DROP PROCEDURE IF EXISTS sp_obtener_citas_mascota;
DROP PROCEDURE IF EXISTS sp_obtener_citas_veterinario;
DROP PROCEDURE IF EXISTS sp_obtener_citas_dueno;
DROP PROCEDURE IF EXISTS sp_reporte_citas_veterinario;

DELIMITER //

CREATE PROCEDURE sp_obtener_cita(IN p_cita_id INT)
BEGIN
    SELECT c.id, c.fecha_hora, c.estado, c.motivo, c.observaciones,
           er.nombre AS especialidad_remitida, c.cita_origen_id,
           c.mascota_id, m.nombre AS mascota,
           d.id AS dueno_id, d.nombre_completo AS dueno,
           c.veterinario_id, v.nombre_completo AS veterinario, ev.nombre AS especialidad,
           COALESCE((SELECT SUM(cs.precio_cobrado) FROM cita_servicios cs WHERE cs.cita_id = c.id), 0) AS total
    FROM citas c
    INNER JOIN mascotas m ON c.mascota_id = m.id
    INNER JOIN duenos d ON m.dueno_id = d.id
    INNER JOIN veterinarios v ON c.veterinario_id = v.id
    INNER JOIN especialidades ev ON v.especialidad_id = ev.id
    LEFT JOIN especialidades er ON c.especialidad_remitida_id = er.id
    WHERE c.id = p_cita_id;
END //

CREATE PROCEDURE sp_obtener_citas_mascota(IN p_mascota_id INT)
BEGIN
    SELECT c.id, c.fecha_hora, c.estado, c.motivo, c.observaciones,
           er.nombre AS especialidad_remitida, c.cita_origen_id,
           v.id AS veterinario_id, v.nombre_completo AS veterinario, ev.nombre AS especialidad,
           (SELECT GROUP_CONCAT(s.nombre ORDER BY s.nombre SEPARATOR ', ')
              FROM cita_servicios cs INNER JOIN servicios s ON cs.servicio_id = s.id
             WHERE cs.cita_id = c.id) AS servicios,
           COALESCE((SELECT SUM(cs.precio_cobrado) FROM cita_servicios cs WHERE cs.cita_id = c.id), 0) AS total
    FROM citas c
    INNER JOIN veterinarios v ON c.veterinario_id = v.id
    INNER JOIN especialidades ev ON v.especialidad_id = ev.id
    LEFT JOIN especialidades er ON c.especialidad_remitida_id = er.id
    WHERE c.mascota_id = p_mascota_id
    ORDER BY c.fecha_hora DESC;
END //

CREATE PROCEDURE sp_obtener_citas_veterinario(IN p_veterinario_id INT)
BEGIN
    SELECT c.id, c.fecha_hora, c.estado, c.motivo, c.observaciones,
           er.nombre AS especialidad_remitida, c.cita_origen_id,
           m.id AS mascota_id, m.nombre AS mascota,
           d.id AS dueno_id, d.nombre_completo AS dueno
    FROM citas c
    INNER JOIN mascotas m ON c.mascota_id = m.id
    INNER JOIN duenos d ON m.dueno_id = d.id
    LEFT JOIN especialidades er ON c.especialidad_remitida_id = er.id
    WHERE c.veterinario_id = p_veterinario_id
    ORDER BY c.fecha_hora DESC;
END //

CREATE PROCEDURE sp_obtener_citas_dueno(IN p_dueno_id INT)
BEGIN
    SELECT c.id, c.fecha_hora, c.estado, c.motivo, c.observaciones,
           er.nombre AS especialidad_remitida, c.cita_origen_id,
           m.id AS mascota_id, m.nombre AS mascota,
           v.id AS veterinario_id, v.nombre_completo AS veterinario, ev.nombre AS especialidad,
           (SELECT GROUP_CONCAT(s.nombre ORDER BY s.nombre SEPARATOR ', ')
              FROM cita_servicios cs INNER JOIN servicios s ON cs.servicio_id = s.id
             WHERE cs.cita_id = c.id) AS servicios,
           COALESCE((SELECT SUM(cs.precio_cobrado) FROM cita_servicios cs WHERE cs.cita_id = c.id), 0) AS total
    FROM citas c
    INNER JOIN mascotas m ON c.mascota_id = m.id
    INNER JOIN veterinarios v ON c.veterinario_id = v.id
    INNER JOIN especialidades ev ON v.especialidad_id = ev.id
    LEFT JOIN especialidades er ON c.especialidad_remitida_id = er.id
    WHERE m.dueno_id = p_dueno_id
    ORDER BY c.fecha_hora DESC;
END //

CREATE PROCEDURE sp_reporte_citas_veterinario(IN p_desde DATE, IN p_hasta DATE)
BEGIN
    SELECT v.id AS veterinario_id, v.nombre_completo AS veterinario, ev.nombre AS especialidad,
           COUNT(c.id) AS total,
           COALESCE(SUM(c.estado = 'Programada'), 0) AS programadas,
           COALESCE(SUM(c.estado = 'Atendida'), 0) AS atendidas,
           COALESCE(SUM(c.estado = 'Cancelada'), 0) AS canceladas,
           COALESCE(SUM(c.estado = 'No asistió'), 0) AS no_asistio
    FROM veterinarios v
    INNER JOIN especialidades ev ON v.especialidad_id = ev.id
    LEFT JOIN citas c ON c.veterinario_id = v.id
         AND DATE(c.fecha_hora) BETWEEN p_desde AND p_hasta
    GROUP BY v.id, v.nombre_completo, ev.nombre
    ORDER BY total DESC, v.nombre_completo;
END //

DELIMITER ;
