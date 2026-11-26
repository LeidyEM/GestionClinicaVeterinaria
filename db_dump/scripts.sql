SET NAMES utf8mb4;
USE clinica_veterinaria;


-- Tablas
CREATE TABLE roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    rol_id INT NOT NULL,
    activo BOOLEAN NOT NULL DEFAULT 1,
    -- 1 = tiene una contraseña temporal (la generó la clínica) y debe cambiarla al iniciar sesión
    debe_cambiar_password BOOLEAN NOT NULL DEFAULT 0,
    -- Resumen SHA-256 del token de refresco vigente (NULL = sin sesión abierta)
    tkRef CHAR(64) NULL,
    FOREIGN KEY (rol_id) REFERENCES roles(id)
);

-- Administradores y recepcionistas
CREATE TABLE personal (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL UNIQUE,
    nombre_completo VARCHAR(150) NOT NULL,
    cedula VARCHAR(20) NOT NULL UNIQUE,
    telefono VARCHAR(20),
    correo VARCHAR(120) NOT NULL UNIQUE,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
);

-- Catálogo de especialidades: veterinarios y remisiones apuntan aquí, así un nombre
-- no puede quedar escrito de dos formas ("Dermatologia" / "Dermatología")
CREATE TABLE especialidades (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE veterinarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL UNIQUE,
    nombre_completo VARCHAR(150) NOT NULL,
    cedula VARCHAR(20) NOT NULL UNIQUE,
    especialidad_id INT NOT NULL,
    telefono VARCHAR(20),
    correo VARCHAR(120) NOT NULL UNIQUE,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (especialidad_id) REFERENCES especialidades(id)
);

-- Dia de la semana, 1 es lunes, etc...
CREATE TABLE horarios_veterinario (
    id INT AUTO_INCREMENT PRIMARY KEY,
    veterinario_id INT NOT NULL,
    dia_semana TINYINT NOT NULL,
    hora_inicio TIME NOT NULL,
    hora_fin TIME NOT NULL,
    UNIQUE (veterinario_id, dia_semana, hora_inicio),
    CHECK (dia_semana BETWEEN 1 AND 6),
    CHECK (hora_fin > hora_inicio),
    FOREIGN KEY (veterinario_id) REFERENCES veterinarios(id) ON DELETE CASCADE
);

CREATE TABLE ausencias_veterinario (
    id INT AUTO_INCREMENT PRIMARY KEY,
    veterinario_id INT NOT NULL,
    fecha_desde DATE NOT NULL,
    fecha_hasta DATE NOT NULL,
    motivo VARCHAR(150) NOT NULL,
    CHECK (fecha_hasta >= fecha_desde),
    FOREIGN KEY (veterinario_id) REFERENCES veterinarios(id) ON DELETE CASCADE
);

-- horario clínica
CREATE TABLE horarios_atencion (
    id INT AUTO_INCREMENT PRIMARY KEY,
    dia_semana TINYINT NOT NULL,
    hora_inicio TIME NOT NULL,
    hora_fin TIME NOT NULL,
    UNIQUE (dia_semana, hora_inicio),
    CHECK (dia_semana BETWEEN 1 AND 6),
    CHECK (hora_fin > hora_inicio)
);

-- feriados nacionales
CREATE TABLE feriados (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fecha DATE NOT NULL UNIQUE,
    nombre VARCHAR(120) NOT NULL,
    tipo ENUM('Nacional', 'Asueto Limón') NOT NULL DEFAULT 'Nacional',
    clinica_cierra BOOLEAN NOT NULL DEFAULT 1
);

-- Clientes. usuario_id es opcional: solo lo tienen quienes usan la web o la app
CREATE TABLE duenos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NULL UNIQUE,
    nombre_completo VARCHAR(150) NOT NULL,
    -- NACIONAL: cédula física de 9 dígitos. DIMEX: documento de extranjeros de 11 o 12 dígitos
    tipo_identificacion ENUM('NACIONAL', 'DIMEX') NOT NULL DEFAULT 'NACIONAL',
    cedula VARCHAR(20) NOT NULL UNIQUE,
    telefono VARCHAR(20),
    correo VARCHAR(120) UNIQUE,
    direccion VARCHAR(255),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
);

CREATE TABLE especies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(60) NOT NULL UNIQUE
);

CREATE TABLE razas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    especie_id INT NOT NULL,
    nombre VARCHAR(80) NOT NULL,
    UNIQUE (especie_id, nombre),
    FOREIGN KEY (especie_id) REFERENCES especies(id)
);

CREATE TABLE mascotas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    dueno_id INT NOT NULL,
    raza_id INT NOT NULL,
    nombre VARCHAR(80) NOT NULL,
    sexo ENUM('Macho', 'Hembra') NOT NULL,
    fecha_nacimiento DATE,
    color VARCHAR(60),
    peso_kg DECIMAL(5,2),
    foto VARCHAR(255),
    FOREIGN KEY (dueno_id) REFERENCES duenos(id),
    FOREIGN KEY (raza_id) REFERENCES razas(id)
);

CREATE TABLE servicios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL UNIQUE,
    descripcion VARCHAR(255),
    precio DECIMAL(10,2) NOT NULL,
    activo BOOLEAN NOT NULL DEFAULT 1,
    CHECK (precio >= 0)
);

-- Inventario de medicamentos
-- La marca (laboratorio) va en su propia tabla para que no quede escrita de dos formas
CREATE TABLE marcas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(80) NOT NULL UNIQUE
);

-- Cada fila es un producto que se vende por unidad (una tableta, una pipeta, un frasco).
-- contenido: concentración o rango de peso ("16 mg", "Perros hasta 10 kg").
CREATE TABLE medicamentos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    marca_id INT NOT NULL,
    presentacion ENUM('Tableta', 'Tableta masticable', 'Cápsula', 'Jarabe', 'Suspensión oral',
                      'Inyectable', 'Pipeta', 'Gotas', 'Crema', 'Shampoo', 'Collar') NOT NULL,
    contenido VARCHAR(60) NOT NULL,
    precio DECIMAL(10,2) NOT NULL,
    stock INT NOT NULL DEFAULT 0,
    stock_minimo INT NOT NULL DEFAULT 5,
    activo BOOLEAN NOT NULL DEFAULT 1,
    -- Venta libre: se puede encargar en línea sin receta (antiparasitarios, por ejemplo)
    venta_libre BOOLEAN NOT NULL DEFAULT 0,
    UNIQUE KEY uq_medicamento (nombre, marca_id, presentacion, contenido),
    CHECK (precio >= 0),
    CHECK (stock >= 0),
    CHECK (stock_minimo >= 0),
    FOREIGN KEY (marca_id) REFERENCES marcas(id)
);

CREATE TABLE citas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    mascota_id INT NOT NULL,
    veterinario_id INT NOT NULL,
    fecha_hora DATETIME NOT NULL,
    motivo TEXT,
    estado ENUM('Programada', 'Atendida', 'Cancelada', 'No asistió') NOT NULL DEFAULT 'Programada',
    observaciones TEXT,
    -- El veterinario de Medicina General puede remitir la mascota a una especialidad
    especialidad_remitida_id INT NULL,
    -- La cita con el especialista guarda de qué cita viene la remisión
    cita_origen_id INT NULL,
    slot_veterinario DATETIME GENERATED ALWAYS AS (IF(estado = 'Programada', fecha_hora, NULL)) STORED,
    -- Una mascota no puede tener dos citas programadas a la misma fecha y hora
    slot_mascota DATETIME GENERATED ALWAYS AS (IF(estado = 'Programada', fecha_hora, NULL)) STORED,
    UNIQUE KEY uq_veterinario_slot (veterinario_id, slot_veterinario),
    UNIQUE KEY uq_mascota_slot (mascota_id, slot_mascota),
    INDEX idx_citas_fecha (fecha_hora),
    FOREIGN KEY (mascota_id) REFERENCES mascotas(id),
    FOREIGN KEY (veterinario_id) REFERENCES veterinarios(id),
    FOREIGN KEY (especialidad_remitida_id) REFERENCES especialidades(id),
    FOREIGN KEY (cita_origen_id) REFERENCES citas(id) ON DELETE SET NULL
);

CREATE TABLE cita_servicios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cita_id INT NOT NULL,
    servicio_id INT NOT NULL,
    precio_cobrado DECIMAL(10,2) NOT NULL,
    UNIQUE (cita_id, servicio_id),
    CHECK (precio_cobrado >= 0),
    FOREIGN KEY (cita_id) REFERENCES citas(id) ON DELETE CASCADE,
    FOREIGN KEY (servicio_id) REFERENCES servicios(id)
);

-- Receta de la cita: lo que el veterinario indicó, con la dosis.
-- entregado = 1: se vendió en la clínica (rebaja el inventario y se cobra a precio_unitario,
-- el precio de ese día). entregado = 0: el dueño lo compra afuera (sin precio).
CREATE TABLE cita_medicamentos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cita_id INT NOT NULL,
    medicamento_id INT NOT NULL,
    cantidad INT NOT NULL,
    dosis VARCHAR(255) NOT NULL,
    entregado BOOLEAN NOT NULL DEFAULT 1,
    precio_unitario DECIMAL(10,2) NULL,
    UNIQUE (cita_id, medicamento_id),
    CHECK (cantidad > 0),
    CHECK ((entregado = 1 AND precio_unitario IS NOT NULL AND precio_unitario >= 0)
        OR (entregado = 0 AND precio_unitario IS NULL)),
    FOREIGN KEY (cita_id) REFERENCES citas(id) ON DELETE CASCADE,
    FOREIGN KEY (medicamento_id) REFERENCES medicamentos(id)
);

-- Venta de productos sin cita (el cliente llega solo a comprar).
-- dueno_id es opcional: puede ser alguien que no está registrado (su nombre va en observaciones).
-- Pedido en línea: el cliente encarga productos de venta libre ('En línea' + 'Pendiente'), las
-- unidades quedan apartadas y paga al retirar en la clínica (pasa a 'Entregada' con fecha_entrega).
CREATE TABLE ventas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fecha DATETIME NOT NULL,                 -- cuándo se registró la venta o se hizo el pedido
    fecha_entrega DATETIME NULL,             -- cuándo se pagó y entregó (cuenta como ingreso ese día)
    fecha_limite DATETIME NULL,              -- solo pedidos en línea: hasta cuándo se puede retirar (3 días hábiles)
    dueno_id INT NULL,
    usuario_id INT NOT NULL,                 -- quién registró la venta
    origen ENUM('Mostrador', 'En línea') NOT NULL DEFAULT 'Mostrador',
    estado ENUM('Pendiente', 'Entregada', 'Cancelada') NOT NULL DEFAULT 'Entregada',
    metodo_pago ENUM('Efectivo', 'Tarjeta', 'SINPE Móvil') NULL,
    observaciones VARCHAR(255) NULL,
    CHECK (estado <> 'Entregada' OR (metodo_pago IS NOT NULL AND fecha_entrega IS NOT NULL)),
    CHECK ((origen = 'En línea') = (fecha_limite IS NOT NULL)),
    INDEX idx_ventas_fecha (fecha),
    FOREIGN KEY (dueno_id) REFERENCES duenos(id) ON DELETE SET NULL,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
);

-- Productos de cada venta con el precio de ese día
CREATE TABLE venta_detalles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    venta_id INT NOT NULL,
    medicamento_id INT NOT NULL,
    cantidad INT NOT NULL,
    precio_unitario DECIMAL(10,2) NOT NULL,
    UNIQUE (venta_id, medicamento_id),
    CHECK (cantidad > 0),
    CHECK (precio_unitario >= 0),
    FOREIGN KEY (venta_id) REFERENCES ventas(id) ON DELETE CASCADE,
    FOREIGN KEY (medicamento_id) REFERENCES medicamentos(id)
);


-- Procedimientos almacenados
DELIMITER //

-- Agendar cita
-- La base solo verifica choques de agenda; el resto de reglas
-- (horario, feriados, ausencias, fecha futura) las valida la capa de negocio.
CREATE PROCEDURE sp_crear_cita(
    IN p_mascota_id INT,
    IN p_veterinario_id INT,
    IN p_fecha_hora DATETIME,
    IN p_motivo TEXT,
    OUT p_resultado VARCHAR(100),
    OUT p_cita_id INT
)
BEGIN
    DECLARE v_existe INT;
    DECLARE EXIT HANDLER FOR 1062
    BEGIN
        SET p_cita_id = NULL;
        SET p_resultado = 'Error: La hora o la mascota ya tienen una cita programada.';
    END;

    SET p_cita_id = NULL;

    SELECT COUNT(*) INTO v_existe FROM citas
    WHERE veterinario_id = p_veterinario_id
      AND fecha_hora = p_fecha_hora
      AND estado = 'Programada';

    IF v_existe > 0 THEN
        SET p_resultado = 'Error: El veterinario ya tiene una cita en ese horario.';
    ELSE
        SELECT COUNT(*) INTO v_existe FROM citas
        WHERE mascota_id = p_mascota_id
          AND fecha_hora = p_fecha_hora
          AND estado = 'Programada';

        IF v_existe > 0 THEN
            SET p_resultado = 'Error: La mascota ya tiene una cita programada a esa hora.';
        ELSE
            INSERT INTO citas (mascota_id, veterinario_id, fecha_hora, motivo)
            VALUES (p_mascota_id, p_veterinario_id, p_fecha_hora, p_motivo);
            SET p_cita_id = LAST_INSERT_ID();
            SET p_resultado = 'Cita agendada exitosamente.';
        END IF;
    END IF;
END //

-- Detalle de una cita con nombres y total cobrado
CREATE PROCEDURE sp_obtener_cita(IN p_cita_id INT)
BEGIN
    SELECT c.id, c.fecha_hora, c.estado, c.motivo, c.observaciones,
           er.nombre AS especialidad_remitida, c.cita_origen_id,
           c.mascota_id, m.nombre AS mascota,
           d.id AS dueno_id, d.nombre_completo AS dueno,
           c.veterinario_id, v.nombre_completo AS veterinario, ev.nombre AS especialidad,
           COALESCE((SELECT SUM(cs.precio_cobrado) FROM cita_servicios cs WHERE cs.cita_id = c.id), 0)
         + COALESCE((SELECT SUM(cm.cantidad * cm.precio_unitario) FROM cita_medicamentos cm
                      WHERE cm.cita_id = c.id AND cm.entregado = 1), 0) AS total
    FROM citas c
    INNER JOIN mascotas m ON c.mascota_id = m.id
    INNER JOIN duenos d ON m.dueno_id = d.id
    INNER JOIN veterinarios v ON c.veterinario_id = v.id
    INNER JOIN especialidades ev ON v.especialidad_id = ev.id
    LEFT JOIN especialidades er ON c.especialidad_remitida_id = er.id
    WHERE c.id = p_cita_id;
END //

-- Citas de una mascota (historial), con servicios y total
CREATE PROCEDURE sp_obtener_citas_mascota(IN p_mascota_id INT)
BEGIN
    SELECT c.id, c.fecha_hora, c.estado, c.motivo, c.observaciones,
           er.nombre AS especialidad_remitida, c.cita_origen_id,
           v.id AS veterinario_id, v.nombre_completo AS veterinario, ev.nombre AS especialidad,
           (SELECT GROUP_CONCAT(s.nombre ORDER BY s.nombre SEPARATOR ', ')
              FROM cita_servicios cs INNER JOIN servicios s ON cs.servicio_id = s.id
             WHERE cs.cita_id = c.id) AS servicios,
           (SELECT GROUP_CONCAT(CONCAT(md.nombre, ' ', md.contenido, ' (x', cm.cantidad, '): ', cm.dosis,
                                       IF(cm.entregado = 1, '', ' [comprar afuera]'))
                                ORDER BY md.nombre SEPARATOR '; ')
              FROM cita_medicamentos cm INNER JOIN medicamentos md ON cm.medicamento_id = md.id
             WHERE cm.cita_id = c.id) AS medicamentos,
           COALESCE((SELECT SUM(cs.precio_cobrado) FROM cita_servicios cs WHERE cs.cita_id = c.id), 0)
         + COALESCE((SELECT SUM(cm.cantidad * cm.precio_unitario) FROM cita_medicamentos cm
                      WHERE cm.cita_id = c.id AND cm.entregado = 1), 0) AS total
    FROM citas c
    INNER JOIN veterinarios v ON c.veterinario_id = v.id
    INNER JOIN especialidades ev ON v.especialidad_id = ev.id
    LEFT JOIN especialidades er ON c.especialidad_remitida_id = er.id
    WHERE c.mascota_id = p_mascota_id
    ORDER BY c.fecha_hora DESC;
END //

-- Citas de un veterinario (su agenda)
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

-- Citas de un dueño (todas sus mascotas), con servicios y total
CREATE PROCEDURE sp_obtener_citas_dueno(IN p_dueno_id INT)
BEGIN
    SELECT c.id, c.fecha_hora, c.estado, c.motivo, c.observaciones,
           er.nombre AS especialidad_remitida, c.cita_origen_id,
           m.id AS mascota_id, m.nombre AS mascota,
           v.id AS veterinario_id, v.nombre_completo AS veterinario, ev.nombre AS especialidad,
           (SELECT GROUP_CONCAT(s.nombre ORDER BY s.nombre SEPARATOR ', ')
              FROM cita_servicios cs INNER JOIN servicios s ON cs.servicio_id = s.id
             WHERE cs.cita_id = c.id) AS servicios,
           (SELECT GROUP_CONCAT(CONCAT(md.nombre, ' ', md.contenido, ' (x', cm.cantidad, '): ', cm.dosis,
                                       IF(cm.entregado = 1, '', ' [comprar afuera]'))
                                ORDER BY md.nombre SEPARATOR '; ')
              FROM cita_medicamentos cm INNER JOIN medicamentos md ON cm.medicamento_id = md.id
             WHERE cm.cita_id = c.id) AS medicamentos,
           COALESCE((SELECT SUM(cs.precio_cobrado) FROM cita_servicios cs WHERE cs.cita_id = c.id), 0)
         + COALESCE((SELECT SUM(cm.cantidad * cm.precio_unitario) FROM cita_medicamentos cm
                      WHERE cm.cita_id = c.id AND cm.entregado = 1), 0) AS total
    FROM citas c
    INNER JOIN mascotas m ON c.mascota_id = m.id
    INNER JOIN veterinarios v ON c.veterinario_id = v.id
    INNER JOIN especialidades ev ON v.especialidad_id = ev.id
    LEFT JOIN especialidades er ON c.especialidad_remitida_id = er.id
    WHERE m.dueno_id = p_dueno_id
    ORDER BY c.fecha_hora DESC;
END //

-- Citas programadas de un día (la capa de negocio calcula con esto las horas libres)
CREATE PROCEDURE sp_agenda_dia(IN p_fecha DATE)
BEGIN
    SELECT c.id, c.fecha_hora, c.veterinario_id, c.mascota_id
    FROM citas c
    WHERE DATE(c.fecha_hora) = p_fecha AND c.estado = 'Programada'
    ORDER BY c.fecha_hora;
END //


-- Reportes
-- 1) Citas por período y estado (p_agrupacion: 'dia' o 'mes')
CREATE PROCEDURE sp_reporte_citas_periodo(
    IN p_desde DATE, IN p_hasta DATE, IN p_agrupacion VARCHAR(10))
BEGIN
    SELECT t.periodo,
           SUM(t.estado = 'Programada') AS programadas,
           SUM(t.estado = 'Atendida') AS atendidas,
           SUM(t.estado = 'Cancelada') AS canceladas,
           SUM(t.estado = 'No asistió') AS no_asistio,
           COUNT(*) AS total,
           ROUND(100 * SUM(t.estado = 'No asistió') / COUNT(*), 2) AS porcentaje_no_asistio
    FROM (
        SELECT DATE_FORMAT(fecha_hora, IF(p_agrupacion = 'mes', '%Y-%m', '%Y-%m-%d')) AS periodo, estado
        FROM citas
        WHERE DATE(fecha_hora) BETWEEN p_desde AND p_hasta
    ) t
    GROUP BY t.periodo
    ORDER BY t.periodo;
END //

-- 2) Servicios más solicitados e ingresos (solo citas atendidas)
CREATE PROCEDURE sp_reporte_servicios(IN p_desde DATE, IN p_hasta DATE)
BEGIN
    SELECT s.id AS servicio_id, s.nombre AS servicio,
           COUNT(cs.id) AS veces_solicitado,
           SUM(cs.precio_cobrado) AS ingresos
    FROM cita_servicios cs
    INNER JOIN citas c ON cs.cita_id = c.id
    INNER JOIN servicios s ON cs.servicio_id = s.id
    WHERE c.estado = 'Atendida' AND DATE(c.fecha_hora) BETWEEN p_desde AND p_hasta
    GROUP BY s.id, s.nombre
    ORDER BY veces_solicitado DESC, ingresos DESC;
END //

-- 3) Ingresos por mes de un año: citas atendidas (servicios + medicamentos entregados)
--    más las ventas de mostrador entregadas
CREATE PROCEDURE sp_reporte_ingresos_mensuales(IN p_anio INT)
BEGIN
    SELECT t.mes,
           SUM(t.es_cita) AS citas_atendidas,
           SUM(1 - t.es_cita) AS ventas,
           SUM(t.monto) AS ingresos
    FROM (
        SELECT MONTH(c.fecha_hora) AS mes, 1 AS es_cita,
               COALESCE((SELECT SUM(cs.precio_cobrado) FROM cita_servicios cs WHERE cs.cita_id = c.id), 0)
             + COALESCE((SELECT SUM(cm.cantidad * cm.precio_unitario) FROM cita_medicamentos cm
                          WHERE cm.cita_id = c.id AND cm.entregado = 1), 0) AS monto
        FROM citas c
        WHERE c.estado = 'Atendida' AND YEAR(c.fecha_hora) = p_anio
        UNION ALL
        SELECT MONTH(v.fecha_entrega), 0,
               COALESCE((SELECT SUM(vd.cantidad * vd.precio_unitario) FROM venta_detalles vd WHERE vd.venta_id = v.id), 0)
        FROM ventas v
        WHERE v.estado = 'Entregada' AND YEAR(v.fecha_entrega) = p_anio
    ) t
    GROUP BY t.mes
    ORDER BY t.mes;
END //

-- 4) Citas por veterinario (carga de trabajo)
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

-- 5) Mascotas por especie
CREATE PROCEDURE sp_reporte_mascotas_especie()
BEGIN
    SELECT e.id AS especie_id, e.nombre AS especie, COUNT(m.id) AS total
    FROM especies e
    LEFT JOIN razas r ON r.especie_id = e.id
    LEFT JOIN mascotas m ON m.raza_id = r.id
    GROUP BY e.id, e.nombre
    ORDER BY total DESC, e.nombre;
END //

DELIMITER ;


-- Datos iniciales para no estar insertando siempre
INSERT INTO roles (nombre) VALUES ('Administrador'), ('Recepcionista'), ('Veterinario'), ('Cliente');

INSERT INTO usuarios (username, password, rol_id, activo) VALUES
    ('administrador',  '$2y$10$bysJ82EcOypSdzKHjf4DgOUIEDo5J83ENpDgsjs/a5QH.d54cjOhC', 1, 1),
    ('recepcion',      '$2y$10$bysJ82EcOypSdzKHjf4DgOUIEDo5J83ENpDgsjs/a5QH.d54cjOhC', 2, 1),
    ('danielamora',    '$2y$10$bysJ82EcOypSdzKHjf4DgOUIEDo5J83ENpDgsjs/a5QH.d54cjOhC', 3, 1),
    ('andresvargas',   '$2y$10$bysJ82EcOypSdzKHjf4DgOUIEDo5J83ENpDgsjs/a5QH.d54cjOhC', 3, 1),
    ('sofiachaves',    '$2y$10$bysJ82EcOypSdzKHjf4DgOUIEDo5J83ENpDgsjs/a5QH.d54cjOhC', 3, 1),
    ('marialopez',     '$2y$10$bysJ82EcOypSdzKHjf4DgOUIEDo5J83ENpDgsjs/a5QH.d54cjOhC', 4, 1),
    ('carlosrojas',    '$2y$10$bysJ82EcOypSdzKHjf4DgOUIEDo5J83ENpDgsjs/a5QH.d54cjOhC', 4, 1);

INSERT INTO personal (usuario_id, nombre_completo, cedula, telefono, correo) VALUES
    (1, 'Laura Jiménez Soto',  '701230456', '8800-1101', 'laura.jimenez@clinicavet.cr'),
    (2, 'Pablo Araya Campos',  '702340567', '8800-1102', 'pablo.araya@clinicavet.cr');

-- Misma lista que Business/src/Services/Especialidades.php (el id 1 es Medicina General)
INSERT INTO especialidades (nombre) VALUES
    ('Medicina General'), ('Cirugía'), ('Dermatología'), ('Cardiología'),
    ('Odontología'), ('Oftalmología'), ('Traumatología'), ('Animales exóticos');

INSERT INTO veterinarios (usuario_id, nombre_completo, cedula, especialidad_id, telefono, correo) VALUES
    (3, 'Daniela Mora Quirós',  '703450678', (SELECT id FROM especialidades WHERE nombre = 'Medicina General'), '8800-2201', 'daniela.mora@clinicavet.cr'),
    (4, 'Andrés Vargas Pérez',  '704560789', (SELECT id FROM especialidades WHERE nombre = 'Cirugía'),          '8800-2202', 'andres.vargas@clinicavet.cr'),
    (5, 'Sofía Chaves Brown',   '705670890', (SELECT id FROM especialidades WHERE nombre = 'Dermatología'),     '8800-2203', 'sofia.chaves@clinicavet.cr');

-- Horario de la clínica: lunes a sábado, 8:00-12:00 y 13:00-17:00
INSERT INTO horarios_atencion (dia_semana, hora_inicio, hora_fin)
SELECT d.dia, b.ini, b.fin
FROM (SELECT 1 AS dia UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6) d
CROSS JOIN (SELECT '08:00:00' AS ini, '12:00:00' AS fin UNION ALL SELECT '13:00:00', '17:00:00') b;

-- Horarios de los veterinarios
-- Mora: lunes a viernes, jornada completa
-- Vargas: martes a sábado, jornada completa
-- Chaves: lunes, miércoles y viernes completo; sábado solo en la mañana
INSERT INTO horarios_veterinario (veterinario_id, dia_semana, hora_inicio, hora_fin)
SELECT 1, d.dia, b.ini, b.fin
FROM (SELECT 1 AS dia UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5) d
CROSS JOIN (SELECT '08:00:00' AS ini, '12:00:00' AS fin UNION ALL SELECT '13:00:00', '17:00:00') b;

INSERT INTO horarios_veterinario (veterinario_id, dia_semana, hora_inicio, hora_fin)
SELECT 2, d.dia, b.ini, b.fin
FROM (SELECT 2 AS dia UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6) d
CROSS JOIN (SELECT '08:00:00' AS ini, '12:00:00' AS fin UNION ALL SELECT '13:00:00', '17:00:00') b;

INSERT INTO horarios_veterinario (veterinario_id, dia_semana, hora_inicio, hora_fin)
SELECT 3, d.dia, b.ini, b.fin
FROM (SELECT 1 AS dia UNION ALL SELECT 3 UNION ALL SELECT 5) d
CROSS JOIN (SELECT '08:00:00' AS ini, '12:00:00' AS fin UNION ALL SELECT '13:00:00', '17:00:00') b;
INSERT INTO horarios_veterinario (veterinario_id, dia_semana, hora_inicio, hora_fin)
VALUES (3, 6, '08:00:00', '12:00:00');

INSERT INTO ausencias_veterinario (veterinario_id, fecha_desde, fecha_hasta, motivo) VALUES
    (3, '2026-12-14', '2026-12-18', 'Vacaciones'),
    (2, '2026-11-24', '2026-11-25', 'Incapacidad');

-- Feriados 2026
INSERT INTO feriados (fecha, nombre, tipo, clinica_cierra) VALUES
    ('2026-01-01', 'Año Nuevo',                          'Nacional', 1),
    ('2026-04-02', 'Jueves Santo',                       'Nacional', 1),
    ('2026-04-03', 'Viernes Santo',                      'Nacional', 1),
    ('2026-05-01', 'Día del Trabajador',                 'Nacional', 1),
    ('2026-09-15', 'Día de la Independencia',            'Nacional', 1),
    ('2026-12-01', 'Día de la Abolición del Ejército',   'Nacional', 1),
    ('2026-12-25', 'Navidad',                            'Nacional', 1),
    ('2026-08-31', 'Día de la Persona Negra y la Cultura Afrocostarricense', 'Asueto Limón', 0);

INSERT INTO especies (nombre) VALUES ('Perro'), ('Gato'), ('Ave'), ('Conejo'), ('Hámster'), ('Reptil');

INSERT INTO razas (especie_id, nombre)
SELECT e.id, r.nombre FROM especies e
JOIN (
    SELECT 'Perro' AS especie, 'Mestizo' AS nombre UNION ALL
    SELECT 'Perro', 'Labrador Retriever' UNION ALL
    SELECT 'Perro', 'Pastor Alemán' UNION ALL
    SELECT 'Perro', 'Chihuahua' UNION ALL
    SELECT 'Perro', 'Pitbull' UNION ALL
    SELECT 'Perro', 'Poodle' UNION ALL
    SELECT 'Gato', 'Mestizo' UNION ALL
    SELECT 'Gato', 'Siamés' UNION ALL
    SELECT 'Gato', 'Persa' UNION ALL
    SELECT 'Ave', 'Mestizo' UNION ALL
    SELECT 'Ave', 'Periquito' UNION ALL
    SELECT 'Ave', 'Cacatúa' UNION ALL
    SELECT 'Conejo', 'Mestizo' UNION ALL
    SELECT 'Conejo', 'Cabeza de León' UNION ALL
    SELECT 'Hámster', 'Sirio' UNION ALL
    SELECT 'Reptil', 'Tortuga' UNION ALL
    SELECT 'Reptil', 'Iguana'
) r ON r.especie = e.nombre;

-- Vacunación y desparasitación cobran solo la aplicación: la vacuna o el antiparasitario se cobran
-- aparte desde el inventario (así el precio depende del producto y del peso de la mascota).
-- Precios en colones. Nunca por debajo de las tarifas mínimas recomendadas por el Colegio de
-- Médicos Veterinarios de Costa Rica (vigentes desde enero 2025) y un poco más bajos que lo
-- que cobra una clínica privada promedio, sobre todo en la GAM.
INSERT INTO servicios (nombre, descripcion, precio) VALUES
    ('Consulta general',      'Revisión clínica completa de la mascota',        22000.00),
    ('Vacunación',            'Revisión y aplicación de la vacuna (la vacuna se cobra aparte)',    8000.00),
    ('Desparasitación',       'Aplicación de antiparasitario según peso (el producto se cobra aparte)', 6000.00),
    ('Baño y peluquería',     'Baño medicado y corte de pelo',                  14000.00),
    ('Cirugía menor',         'Procedimientos quirúrgicos ambulatorios',        55000.00),
    ('Limpieza dental',       'Profilaxis dental con ultrasonido',              50000.00),
    ('Examen de laboratorio', 'Hemograma y química sanguínea',                  72000.00),
    ('Esterilización',        'Castración u ovariohisterectomía',               68000.00),
    ('Radiografía',           'Estudio radiográfico digital',                   40000.00),
    ('Microchip',             'Implante e inscripción de microchip',            20000.00);

-- Medicamentos con precios por unidad tomados de tiendas veterinarias de Costa Rica (2025-2026),
-- un poco por debajo de la referencia. El stock ya descuenta lo vendido en las citas de ejemplo.
INSERT INTO marcas (nombre) VALUES ('Bayer'), ('MSD Salud Animal'), ('Zoetis'), ('Virbac'), ('Genérico');
-- Vacunas: aplicación + vacuna queda igual o por encima del mínimo del Colegio
-- (múltiple: ₡8.000 + ₡11.500 = ₡19.500; antirrábica: ₡8.000 + ₡7.000 = ₡15.000)

INSERT INTO medicamentos (nombre, marca_id, presentacion, contenido, precio, stock, stock_minimo, venta_libre)
SELECT m.nombre, ma.id, m.presentacion, m.contenido, m.precio, m.stock, m.minimo,
       -- Venta libre: los antiparasitarios. Apoquel, meloxicam y las vacunas necesitan al veterinario.
       m.nombre IN ('Drontal Plus', 'Bravecto', 'Bravecto 1M Triple', 'Endogard')
FROM (
    SELECT 1 AS n, 'Drontal Plus' AS nombre, 'Bayer' AS marca, 'Tableta' AS presentacion, 'Perros hasta 10 kg' AS contenido, 1550.00 AS precio, 40 AS stock, 10 AS minimo UNION ALL
    SELECT 2, 'Drontal Plus',       'Bayer',            'Tableta',            'Perros hasta 35 kg',           4000.00,  24,  8 UNION ALL
    SELECT 3, 'Bravecto',           'MSD Salud Animal', 'Tableta masticable', 'Perros 2-4,5 kg (12 semanas)', 18900.00,  6,  3 UNION ALL
    SELECT 4, 'Bravecto 1M Triple', 'MSD Salud Animal', 'Tableta masticable', 'Perros 10-20 kg (1 mes)',      7600.00,  15,  5 UNION ALL
    SELECT 5, 'Bravecto',           'MSD Salud Animal', 'Pipeta',             'Gatos 2,8-6,25 kg (12 semanas)', 18400.00, 2, 3 UNION ALL
    SELECT 6, 'Apoquel',            'Zoetis',           'Tableta',            '5,4 mg',                       1700.00,  60, 20 UNION ALL
    SELECT 7, 'Apoquel',            'Zoetis',           'Tableta',            '16 mg',                        1800.00,  12, 20 UNION ALL
    SELECT 8, 'Endogard',           'Virbac',           'Tableta',            'Perros hasta 2,5 kg',          1300.00,  30, 10 UNION ALL
    SELECT 9, 'Meloxicam',          'Genérico',         'Tableta',            '1 mg',                          400.00, 100, 30 UNION ALL
    SELECT 10, 'Nobivac DHPPi+L',   'MSD Salud Animal', 'Inyectable',         'Vacuna múltiple perros, 1 dosis', 11500.00, 19, 5 UNION ALL
    SELECT 11, 'Nobivac Rabies',    'MSD Salud Animal', 'Inyectable',         'Antirrábica, 1 dosis',           7000.00,  25, 5 UNION ALL
    SELECT 12, 'Felocell 3',        'Zoetis',           'Inyectable',         'Vacuna triple felina, 1 dosis', 11000.00,  12, 4
) m
JOIN marcas ma ON ma.nombre = m.marca
ORDER BY m.n;

INSERT INTO duenos (usuario_id, nombre_completo, cedula, telefono, correo, direccion) VALUES
    (6,    'María López Fernández', '706780901', '8800-3301', 'maria.lopez@correo.cr',  'Limón centro, 200 m norte del Parque Vargas'),
    (7,    'Carlos Rojas Mena',     '707890012', '8800-3302', 'carlos.rojas@correo.cr', 'Cieneguita, Limón'),
    (NULL, 'Elena Brown Salas',     '708900123', '8800-3303', NULL,                      'Barrio Roosevelt, Limón');

INSERT INTO mascotas (dueno_id, raza_id, nombre, sexo, fecha_nacimiento, color, peso_kg)
SELECT d.id, r.id, m.nombre, m.sexo, m.nacimiento, m.color, m.peso
FROM (
    SELECT 1 AS n, '706780901' AS cedula, 'Perro' AS especie, 'Labrador Retriever' AS raza, 'Max' AS nombre, 'Macho' AS sexo, '2021-03-10' AS nacimiento, 'Dorado' AS color, 28.50 AS peso UNION ALL
    SELECT 2, '706780901', 'Gato', 'Siamés', 'Luna', 'Hembra', '2022-07-22', 'Crema', 4.10 UNION ALL
    SELECT 3, '707890012', 'Perro', 'Mestizo', 'Rocky', 'Macho', '2019-11-05', 'Negro', 18.00 UNION ALL
    SELECT 4, '708900123', 'Gato', 'Mestizo', 'Nala', 'Hembra', '2023-01-15', 'Gris', 3.80 UNION ALL
    SELECT 5, '708900123', 'Ave', 'Periquito', 'Kiwi', 'Macho', '2024-02-01', 'Verde', 0.04
) m
JOIN duenos d ON d.cedula = m.cedula
JOIN especies e ON e.nombre = m.especie
JOIN razas r ON r.especie_id = e.id AND r.nombre = m.raza
ORDER BY m.n;

-- Citas (historial para que los reportes tengan datos)
INSERT INTO citas (mascota_id, veterinario_id, fecha_hora, motivo, estado, observaciones) VALUES
    (1, 1, '2026-07-06 09:00:00', 'Vacunación anual',          'Atendida',   'Esquema al día. Peso estable.'),
    (2, 3, '2026-07-22 10:30:00', 'Picazón y caída de pelo',   'Atendida',   'Dermatitis alérgica. Se receta shampoo medicado.'),
    (3, 2, '2026-08-11 14:00:00', 'Revisión de cojera',        'Atendida',   'Esguince leve. Reposo por 10 días.'),
    (4, 1, '2026-08-25 08:30:00', 'Consulta de rutina',        'Cancelada',  NULL),
    (1, 1, '2026-09-09 15:00:00', 'Control de peso',           'Atendida',   'Se recomienda ajustar la porción de alimento.'),
    (5, 1, '2026-09-14 11:00:00', 'Revisión general',          'No asistió', NULL),
    (3, 2, '2026-09-22 09:30:00', 'Limpieza dental',           'Atendida',   'Se retiró sarro. Sin extracciones.'),
    (2, 3, '2026-10-07 13:30:00', 'Control de dermatitis',     'Atendida',   'Mejoría notable.'),
    (4, 2, '2026-10-13 10:00:00', 'Esterilización',            'Atendida',   'Cirugía sin complicaciones.'),
    (1, 1, '2026-11-03 09:00:00', 'Desparasitación',           'Programada', NULL),
    (3, 2, '2026-11-05 14:30:00', 'Control posoperatorio',     'Programada', NULL);

INSERT INTO cita_servicios (cita_id, servicio_id, precio_cobrado) VALUES
    (1, 1, 22000.00), (1, 2, 8000.00),
    (2, 1, 22000.00), (2, 3, 6000.00),
    (3, 1, 22000.00), (3, 9, 40000.00),
    (5, 1, 22000.00),
    (7, 6, 50000.00),
    (8, 1, 22000.00),
    (9, 7, 72000.00), (9, 8, 68000.00);

-- Recetas de las citas atendidas (la de la cita 3 se compra afuera: sin precio)
INSERT INTO cita_medicamentos (cita_id, medicamento_id, cantidad, dosis, entregado, precio_unitario) VALUES
    (1, 2,  1, '1 tableta, dosis única. Repetir en 3 meses',            1, 4000.00),
    (1, 10, 1, 'Refuerzo anual. Próxima dosis en 12 meses',            1, 11500.00),
    (2, 5,  1, '1 pipeta en la nuca, dosis única',                      1, 18400.00),
    (3, 9, 14, '2 tabletas cada 24 horas por 7 días, con comida',       0, NULL);

-- Ventas de mostrador (sin cita). El stock de arriba ya las descuenta.
-- La 3 es un pedido en línea de María López (usuario 6) que retiró y pagó al día siguiente
INSERT INTO ventas (fecha, fecha_entrega, fecha_limite, dueno_id, usuario_id, origen, estado, metodo_pago, observaciones) VALUES
    ('2026-10-20 10:15:00', '2026-10-20 10:15:00', NULL,                  2,    2, 'Mostrador', 'Entregada', 'Efectivo',    NULL),
    ('2026-11-10 16:40:00', '2026-11-10 16:40:00', NULL,                  NULL, 2, 'Mostrador', 'Entregada', 'SINPE Móvil', 'Cliente de paso: Ana Mora'),
    ('2026-11-16 20:05:00', '2026-11-17 09:30:00', '2026-11-19 17:00:00', 1,    6, 'En línea',  'Entregada', 'Tarjeta',     NULL);

INSERT INTO venta_detalles (venta_id, medicamento_id, cantidad, precio_unitario) VALUES
    (1, 2, 2, 4000.00),
    (2, 4, 1, 7600.00),
    (2, 8, 2, 1300.00),
    (3, 2, 1, 4000.00);