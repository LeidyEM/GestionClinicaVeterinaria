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
-- Categorías del catálogo (antipulgas, antibióticos, vacunas…): agrupan los productos en la tienda
CREATE TABLE categorias_medicamento (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(60) NOT NULL UNIQUE
);

-- La marca (laboratorio) va en su propia tabla para que no quede escrita de dos formas
CREATE TABLE marcas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(80) NOT NULL UNIQUE
);

-- Cada fila es un producto que se vende por unidad (una tableta, una pipeta, un frasco).
-- contenido: concentración o rango de peso ("16 mg", "Perros hasta 10 kg").
-- peso_min_kg / peso_max_kg: rango de peso del animal al que va dirigido (NULL = sin límite);
-- sirve para filtrar "lo que le sirve a mi mascota". Las especies van en medicamento_especies.
-- imagen: ruta dentro de Presentation/public/imagenes (ej. medicamentos/antipulgas-garrapatas/nexgard-2-4kg-perro.webp)
CREATE TABLE medicamentos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    marca_id INT NOT NULL,
    categoria_id INT NOT NULL,
    presentacion ENUM('Tableta', 'Tableta masticable', 'Cápsula', 'Jarabe', 'Suspensión oral', 'Solución oral',
                      'Solución', 'Inyectable', 'Pipeta', 'Gotas', 'Crema', 'Pomada', 'Gel', 'Pasta', 'Polvo',
                      'Spray', 'Shampoo', 'Collar', 'Implante') NOT NULL,
    contenido VARCHAR(60) NOT NULL,
    descripcion VARCHAR(255) NULL,
    imagen VARCHAR(255) NULL,
    peso_min_kg DECIMAL(6,2) NULL,
    peso_max_kg DECIMAL(6,2) NULL,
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
    CHECK (peso_min_kg IS NULL OR peso_min_kg >= 0),
    CHECK (peso_min_kg IS NULL OR peso_max_kg IS NULL OR peso_min_kg <= peso_max_kg),
    FOREIGN KEY (marca_id) REFERENCES marcas(id),
    FOREIGN KEY (categoria_id) REFERENCES categorias_medicamento(id)
);

-- Especies para las que sirve cada medicamento (muchos a muchos: un producto puede ser para perros y gatos)
CREATE TABLE medicamento_especies (
    medicamento_id INT NOT NULL,
    especie_id INT NOT NULL,
    PRIMARY KEY (medicamento_id, especie_id),
    FOREIGN KEY (medicamento_id) REFERENCES medicamentos(id) ON DELETE CASCADE,
    FOREIGN KEY (especie_id) REFERENCES especies(id)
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

-- 2b) Productos más vendidos: suma lo vendido sin cita (mostrador y pedidos en línea ya entregados,
--     por fecha de entrega) y lo entregado en citas atendidas. Separa las unidades de cada origen.
CREATE PROCEDURE sp_reporte_productos(IN p_desde DATE, IN p_hasta DATE)
BEGIN
    SELECT m.id AS medicamento_id, m.nombre, m.contenido, ma.nombre AS marca, cm.nombre AS categoria, m.imagen,
           SUM(t.unidades) AS unidades,
           SUM(IF(t.origen = 'Venta', t.unidades, 0)) AS unidades_venta,
           SUM(IF(t.origen = 'Cita', t.unidades, 0)) AS unidades_cita,
           SUM(t.monto) AS ingresos
    FROM (
        SELECT vd.medicamento_id, 'Venta' AS origen, vd.cantidad AS unidades, vd.cantidad * vd.precio_unitario AS monto
        FROM venta_detalles vd
        INNER JOIN ventas v ON vd.venta_id = v.id
        WHERE v.estado = 'Entregada' AND DATE(v.fecha_entrega) BETWEEN p_desde AND p_hasta
        UNION ALL
        SELECT cme.medicamento_id, 'Cita', cme.cantidad, cme.cantidad * cme.precio_unitario
        FROM cita_medicamentos cme
        INNER JOIN citas c ON cme.cita_id = c.id
        WHERE cme.entregado = 1 AND c.estado = 'Atendida' AND DATE(c.fecha_hora) BETWEEN p_desde AND p_hasta
    ) t
    INNER JOIN medicamentos m ON t.medicamento_id = m.id
    INNER JOIN marcas ma ON m.marca_id = ma.id
    INNER JOIN categorias_medicamento cm ON m.categoria_id = cm.id
    GROUP BY m.id, m.nombre, m.contenido, ma.nombre, cm.nombre, m.imagen
    ORDER BY unidades DESC, ingresos DESC;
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

-- Catálogo de medicamentos: precios por unidad tomados de tiendas veterinarias de Costa Rica (2025-2026),
-- un poco por debajo de la referencia. El stock ya descuenta lo vendido en las citas de ejemplo.
-- Venta libre = se puede encargar en línea; los que necesitan receta o los aplica el veterinario no.
-- Vacunas: aplicación + vacuna queda igual o por encima del mínimo del Colegio
-- (múltiple: ₡8.000 + ₡11.500 = ₡19.500; antirrábica: ₡8.000 + ₡7.000 = ₡15.000)
INSERT INTO categorias_medicamento (nombre) VALUES
    ('Antibióticos'),
    ('Antiinflamatorios y dolor'),
    ('Antiparasitarios para exóticos'),
    ('Antipulgas y garrapatas'),
    ('Desparasitantes internos'),
    ('Digestivo'),
    ('Gusano del corazón'),
    ('Oídos y ojos'),
    ('Piel, alergias y hongos'),
    ('Vacunas e implantes'),
    ('Vitaminas y recuperación');

INSERT INTO marcas (nombre) VALUES
    ('Bayer'),
    ('MSD Salud Animal'),
    ('Zoetis'),
    ('Virbac'),
    ('Genérico'),
    ('Boehringer Ingelheim'),
    ('Vetafarm'),
    ('Chanelle'),
    ('Elanco'),
    ('Purina'),
    ('Hipra'),
    ('Holliday-Scott'),
    ('Oxbow'),
    ('Kaytee'),
    ('Nekton'),
    ('Zoo Med'),
    ('Labovet');

-- Los id se dan explícitos: las recetas y ventas de ejemplo usan los primeros
INSERT INTO medicamentos (id, nombre, marca_id, categoria_id, presentacion, contenido, descripcion, imagen,
                          peso_min_kg, peso_max_kg, precio, stock, stock_minimo, venta_libre) VALUES
    (1, 'Drontal Plus', (SELECT id FROM marcas WHERE nombre = 'Bayer'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Desparasitantes internos'),
        'Tableta', 'Perros hasta 10 kg',
        'Desparasitante interno de amplio espectro contra lombrices redondas y planas. Una tableta por cada 10 kg.',
        'medicamentos/desparasitantes-internos/drontal-plus-10kg-perro.webp', NULL, 10.00, 1550.00, 40, 10, 1),
    (2, 'Drontal Plus', (SELECT id FROM marcas WHERE nombre = 'Bayer'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Desparasitantes internos'),
        'Tableta', 'Perros hasta 35 kg',
        'Desparasitante interno de amplio espectro para perros grandes. Una tableta por cada 35 kg.',
        'medicamentos/desparasitantes-internos/drontal-plus-35kg-perro.webp', 10.00, 35.00, 4000.00, 24, 8, 1),
    (3, 'Bravecto', (SELECT id FROM marcas WHERE nombre = 'MSD Salud Animal'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antipulgas y garrapatas'),
        'Tableta masticable', 'Perros 2-4,5 kg (12 semanas)',
        'Una sola tableta masticable protege contra pulgas y garrapatas durante 12 semanas.',
        'medicamentos/antipulgas-garrapatas/antipulgas-bravecto-2-4-5kg-perro.webp', 2.00, 4.50, 18900.00, 6, 3, 1),
    (4, 'Bravecto 1M Triple', (SELECT id FROM marcas WHERE nombre = 'MSD Salud Animal'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antipulgas y garrapatas'),
        'Tableta masticable', 'Perros 10-20 kg (1 mes)',
        'Protección mensual contra pulgas, garrapatas, gusanos intestinales y gusano del corazón.',
        'medicamentos/antipulgas-garrapatas/bravecto-1m-triple-10-20kg-perro.webp', 10.00, 20.00, 7600.00, 15, 5, 1),
    (5, 'Bravecto', (SELECT id FROM marcas WHERE nombre = 'MSD Salud Animal'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antipulgas y garrapatas'),
        'Pipeta', 'Gatos 2,8-6,25 kg (12 semanas)',
        'Pipeta para la nuca: protege al gato contra pulgas y garrapatas durante 12 semanas.',
        'medicamentos/antipulgas-garrapatas/antipulgas-bravecto-2-8-6-25kg-gato.webp', 2.80, 6.25, 18400.00, 2, 3, 1),
    (6, 'Apoquel', (SELECT id FROM marcas WHERE nombre = 'Zoetis'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Piel, alergias y hongos'),
        'Tableta', '5,4 mg',
        'Alivia la picazón y la inflamación por alergias y dermatitis. La dosis la indica el veterinario según el peso.',
        'medicamentos/piel-alergias-hongos/apoquel-5-4mg-perro.webp', NULL, NULL, 1700.00, 60, 20, 0),
    (7, 'Apoquel', (SELECT id FROM marcas WHERE nombre = 'Zoetis'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Piel, alergias y hongos'),
        'Tableta', '16 mg',
        'Alivia la picazón por alergias en perros grandes. La dosis la indica el veterinario según el peso.',
        'medicamentos/piel-alergias-hongos/apoquel-16mg-perro.webp', NULL, NULL, 1800.00, 12, 20, 0),
    (8, 'Endogard', (SELECT id FROM marcas WHERE nombre = 'Virbac'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Desparasitantes internos'),
        'Tableta', 'Perros hasta 2,5 kg',
        'Desparasitante interno para cachorros y perros miniatura. Elimina lombrices y previene el gusano del corazón.',
        'medicamentos/desparasitantes-internos/endogard-2-5kg-perro.webp', NULL, 2.50, 1300.00, 30, 10, 1),
    (9, 'Meloxicam', (SELECT id FROM marcas WHERE nombre = 'Genérico'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antiinflamatorios y dolor'),
        'Tableta', '1 mg',
        'Antiinflamatorio y analgésico para dolor articular o después de una cirugía.',
        'medicamentos/antiinflamatorios/meloxicam-1mg-perro.webp', NULL, NULL, 400.00, 100, 30, 0),
    (10, 'Nobivac DHPPi+L', (SELECT id FROM marcas WHERE nombre = 'MSD Salud Animal'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Vacunas e implantes'),
        'Inyectable', 'Vacuna múltiple perros, 1 dosis',
        'Vacuna múltiple contra moquillo, hepatitis, parvovirus, parainfluenza y leptospirosis. La aplica el veterinario.',
        'medicamentos/vacunas-implantes/nobivac-dhppi-l.webp', NULL, NULL, 11500.00, 19, 5, 0),
    (11, 'Nobivac Rabies', (SELECT id FROM marcas WHERE nombre = 'MSD Salud Animal'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Vacunas e implantes'),
        'Inyectable', 'Antirrábica, 1 dosis',
        'Vacuna antirrábica para perros y gatos. La aplica el veterinario.',
        'medicamentos/vacunas-implantes/nobivac-rabies.webp', NULL, NULL, 7000.00, 25, 5, 0),
    (12, 'Felocell 3', (SELECT id FROM marcas WHERE nombre = 'Zoetis'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Vacunas e implantes'),
        'Inyectable', 'Vacuna triple felina, 1 dosis',
        'Vacuna triple felina contra rinotraqueítis, calicivirus y panleucopenia. La aplica el veterinario.',
        'medicamentos/vacunas-implantes/felocell-3.webp', NULL, NULL, 11000.00, 12, 4, 0),
    (13, 'Baytril', (SELECT id FROM marcas WHERE nombre = 'Bayer'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antibióticos'),
        'Tableta', '15 mg (enrofloxacina)',
        'Antibiótico de amplio espectro para infecciones respiratorias, urinarias y de piel en gatos y perros pequeños.',
        'medicamentos/antibioticos/baytril-15mg-enrofloxacina-perro-gato.webp', NULL, NULL, 650.00, 60, 20, 0),
    (14, 'Baytril', (SELECT id FROM marcas WHERE nombre = 'Bayer'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antibióticos'),
        'Tableta', '50 mg (enrofloxacina)',
        'Antibiótico de amplio espectro para infecciones respiratorias, urinarias y de piel.',
        'medicamentos/antibioticos/baytril-50mg-enrofloxacina-perro-gato.webp', NULL, NULL, 950.00, 60, 20, 0),
    (15, 'Baytril', (SELECT id FROM marcas WHERE nombre = 'Bayer'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antibióticos'),
        'Tableta', '150 mg (enrofloxacina)',
        'Antibiótico de amplio espectro para perros medianos y grandes.',
        'medicamentos/antibioticos/baytril-150mg-enrofloxacina-perro.webp', NULL, NULL, 1600.00, 40, 15, 0),
    (16, 'Cefalexina', (SELECT id FROM marcas WHERE nombre = 'Genérico'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antibióticos'),
        'Cápsula', '250 mg',
        'Antibiótico para infecciones de piel, heridas y vías urinarias.',
        'medicamentos/antibioticos/cefalexina-250mg.webp', NULL, NULL, 350.00, 100, 30, 0),
    (17, 'Cefalexina', (SELECT id FROM marcas WHERE nombre = 'Genérico'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antibióticos'),
        'Cápsula', '500 mg',
        'Antibiótico para infecciones de piel, heridas y vías urinarias en perros medianos y grandes.',
        'medicamentos/antibioticos/cefalexina-500mg.webp', NULL, NULL, 550.00, 100, 30, 0),
    (18, 'Cefalexina', (SELECT id FROM marcas WHERE nombre = 'Genérico'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antibióticos'),
        'Suspensión oral', '250 mg/5 ml, frasco 60 ml',
        'Antibiótico líquido, más fácil de dar a gatos y cachorros.',
        'medicamentos/antibioticos/cefalexina-suspension.webp', NULL, NULL, 6500.00, 15, 5, 0),
    (19, 'Ceftazidima', (SELECT id FROM marcas WHERE nombre = 'Genérico'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antibióticos'),
        'Inyectable', '1 g, vial',
        'Antibiótico inyectable muy usado en reptiles para infecciones respiratorias y de la boca. Lo aplica el veterinario.',
        'medicamentos/antibioticos/ceftazidima.webp', NULL, NULL, 8500.00, 10, 3, 0),
    (20, 'Doxiciclina', (SELECT id FROM marcas WHERE nombre = 'Genérico'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antibióticos'),
        'Tableta', '100 mg',
        'Antibiótico para enfermedades transmitidas por garrapatas (ehrlichia) e infecciones respiratorias.',
        'medicamentos/antibioticos/doxiciclina-100mg-generico.webp', NULL, NULL, 450.00, 80, 20, 0),
    (21, 'Doxyvet', (SELECT id FROM marcas WHERE nombre = 'Genérico'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antibióticos'),
        'Polvo', 'Doxiciclina para aves, sobre',
        'Antibiótico en polvo que se disuelve en el agua de bebida, para psitacosis e infecciones respiratorias en aves.',
        'medicamentos/antibioticos/doxiciclina-para-aves-doxyvet.webp', NULL, NULL, 7500.00, 12, 4, 0),
    (22, 'Enrofloxacina', (SELECT id FROM marcas WHERE nombre = 'Genérico'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antibióticos'),
        'Solución oral', '2,5 %, frasco 30 ml',
        'Antibiótico líquido para aves, conejos, roedores y reptiles. Se dosifica según el peso.',
        'medicamentos/antibioticos/enrofloxacina-solucion-oral.webp', NULL, NULL, 6900.00, 12, 4, 0),
    (23, 'Metronidazol', (SELECT id FROM marcas WHERE nombre = 'Genérico'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antibióticos'),
        'Tableta', '250 mg',
        'Para diarreas por giardias y otras infecciones intestinales.',
        'medicamentos/antibioticos/metronidazol250mg.webp', NULL, NULL, 300.00, 100, 30, 0),
    (24, 'Metronidazol', (SELECT id FROM marcas WHERE nombre = 'Genérico'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antibióticos'),
        'Suspensión oral', '125 mg/5 ml, frasco 120 ml',
        'Metronidazol líquido para giardias y diarreas, más fácil de dar a gatos y cachorros.',
        'medicamentos/antibioticos/metronidazol-suspension.webp', NULL, NULL, 5900.00, 15, 5, 0),
    (25, 'Synulox', (SELECT id FROM marcas WHERE nombre = 'Zoetis'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antibióticos'),
        'Tableta', '50 mg (amoxicilina + ácido clavulánico)',
        'Antibiótico para infecciones de piel, heridas, dientes y vías urinarias en gatos y perros pequeños.',
        'medicamentos/antibioticos/synulox-50mg-perro-gato.webp', NULL, NULL, 700.00, 60, 20, 0),
    (26, 'Synulox', (SELECT id FROM marcas WHERE nombre = 'Zoetis'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antibióticos'),
        'Tableta', '250 mg (amoxicilina + ácido clavulánico)',
        'Antibiótico para infecciones de piel, heridas, dientes y vías urinarias.',
        'medicamentos/antibioticos/synulox-250mg-zoetis-perro-gato.webp', NULL, NULL, 1800.00, 40, 15, 0),
    (27, 'Synulox', (SELECT id FROM marcas WHERE nombre = 'Zoetis'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antibióticos'),
        'Tableta', '500 mg (amoxicilina + ácido clavulánico)',
        'Antibiótico para perros grandes con infecciones de piel, heridas o vías urinarias.',
        'medicamentos/antibioticos/synulox-500mg-zoetis-perro-gato.webp', NULL, NULL, 3100.00, 30, 10, 0),
    (28, 'Meloxicam', (SELECT id FROM marcas WHERE nombre = 'Genérico'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antiinflamatorios y dolor'),
        'Tableta', '2 mg',
        'Antiinflamatorio y analgésico para dolor articular o después de una cirugía.',
        'medicamentos/antiinflamatorios/meloxicam2mg-perro.webp', NULL, NULL, 600.00, 80, 20, 0),
    (29, 'Metacam', (SELECT id FROM marcas WHERE nombre = 'Boehringer Ingelheim'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antiinflamatorios y dolor'),
        'Suspensión oral', '0,5 mg/ml, frasco 15 ml',
        'Antiinflamatorio en gotas para gatos y conejos: alivia el dolor y la inflamación. Viene con jeringa dosificadora.',
        'medicamentos/antiinflamatorios/metacam0-5mg-15ml.webp', NULL, NULL, 9800.00, 10, 4, 0),
    (30, 'Metacam', (SELECT id FROM marcas WHERE nombre = 'Boehringer Ingelheim'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antiinflamatorios y dolor'),
        'Suspensión oral', '1,5 mg/ml, frasco 10 ml',
        'Antiinflamatorio líquido para perros con dolor articular o artrosis. Se dosifica según el peso.',
        'medicamentos/antiinflamatorios/metacam1-5mg-10ml-perro.webp', NULL, NULL, 9500.00, 10, 4, 0),
    (31, 'Metacam', (SELECT id FROM marcas WHERE nombre = 'Boehringer Ingelheim'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antiinflamatorios y dolor'),
        'Suspensión oral', '1,5 mg/ml, frasco 32 ml',
        'Antiinflamatorio líquido para tratamientos largos de artrosis en perros.',
        'medicamentos/antiinflamatorios/metacam1-5mg-32ml-1-perro.webp', NULL, NULL, 17500.00, 8, 3, 0),
    (32, 'Previcox', (SELECT id FROM marcas WHERE nombre = 'Boehringer Ingelheim'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antiinflamatorios y dolor'),
        'Tableta masticable', '57 mg',
        'Antiinflamatorio para el dolor de artrosis y después de cirugías en perros pequeños y medianos.',
        'medicamentos/antiinflamatorios/previcox57mg-perro.webp', NULL, NULL, 1300.00, 60, 20, 0),
    (33, 'Previcox', (SELECT id FROM marcas WHERE nombre = 'Boehringer Ingelheim'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antiinflamatorios y dolor'),
        'Tableta masticable', '227 mg',
        'Antiinflamatorio para el dolor de artrosis en perros grandes.',
        'medicamentos/antiinflamatorios/previcox227mg-perro.webp', NULL, NULL, 2900.00, 40, 15, 0),
    (34, 'Rimadyl', (SELECT id FROM marcas WHERE nombre = 'Zoetis'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antiinflamatorios y dolor'),
        'Tableta masticable', '25 mg (carprofeno)',
        'Antiinflamatorio para dolor articular y posoperatorio en perros pequeños.',
        'medicamentos/antiinflamatorios/rimadyl25mg-perro.webp', NULL, NULL, 900.00, 60, 20, 0),
    (35, 'Rimadyl', (SELECT id FROM marcas WHERE nombre = 'Zoetis'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antiinflamatorios y dolor'),
        'Tableta masticable', '75 mg (carprofeno)',
        'Antiinflamatorio para dolor articular y posoperatorio en perros medianos.',
        'medicamentos/antiinflamatorios/rimadyl75mg-perro.webp', NULL, NULL, 1500.00, 60, 20, 0),
    (36, 'Rimadyl', (SELECT id FROM marcas WHERE nombre = 'Zoetis'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antiinflamatorios y dolor'),
        'Tableta masticable', '100 mg (carprofeno)',
        'Antiinflamatorio para dolor articular y posoperatorio en perros grandes.',
        'medicamentos/antiinflamatorios/rimadyl100mg-perro.webp', NULL, NULL, 1800.00, 40, 15, 0),
    (37, 'Ivermectina', (SELECT id FROM marcas WHERE nombre = 'Genérico'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antiparasitarios para exóticos'),
        'Inyectable', '1 %, frasco 10 ml',
        'Contra ácaros, sarna y parásitos internos en aves, conejos y roedores. Dosis muy pequeñas: solo con indicación del veterinario.',
        'medicamentos/antiparasitarios-exoticos/ivermectina.webp', NULL, NULL, 6500.00, 10, 3, 0),
    (38, 'Scatt', (SELECT id FROM marcas WHERE nombre = 'Vetafarm'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antiparasitarios para exóticos'),
        'Gotas', 'Moxidectina, frasco 30 ml',
        'Gotas para la piel del ave contra ácaros, piojos y parásitos internos.',
        'medicamentos/antiparasitarios-exoticos/scatt-ave.webp', NULL, NULL, 9500.00, 8, 3, 0),
    (39, 'Spray antiácaros y antipiojos', (SELECT id FROM marcas WHERE nombre = 'Genérico'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antiparasitarios para exóticos'),
        'Spray', 'Aves, 150 ml',
        'Elimina ácaros y piojos del ave, la jaula y los nidos.',
        'medicamentos/antiparasitarios-exoticos/spray-antiacaros-antipiojos-para-aves.webp', NULL, NULL, 6900.00, 15, 5, 1),
    (40, 'Spray contra ácaros', (SELECT id FROM marcas WHERE nombre = 'Genérico'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antiparasitarios para exóticos'),
        'Spray', 'Reptiles, 250 ml',
        'Elimina ácaros del reptil y del terrario siguiendo las indicaciones de la etiqueta.',
        'medicamentos/antiparasitarios-exoticos/spray-contra-acaros-para-reptiles.webp', NULL, NULL, 7900.00, 10, 4, 1),
    (41, 'Xeno 50-mini', (SELECT id FROM marcas WHERE nombre = 'Chanelle'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antiparasitarios para exóticos'),
        'Pipeta', 'Mascotas pequeñas, 3 pipetas',
        'Pipeta de ivermectina para conejos, hámsteres, cobayos y aves pequeñas contra ácaros y piojos.',
        'medicamentos/antiparasitarios-exoticos/xeno-50.webp', NULL, NULL, 5500.00, 12, 4, 0),
    (42, 'Bravecto', (SELECT id FROM marcas WHERE nombre = 'MSD Salud Animal'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antipulgas y garrapatas'),
        'Tableta masticable', 'Perros 4,5-10 kg (12 semanas)',
        'Una sola tableta masticable protege contra pulgas y garrapatas durante 12 semanas.',
        'medicamentos/antipulgas-garrapatas/antipulgas-bravecto-4-5-10kg-perro.webp', 4.50, 10.00, 21500.00, 10, 3, 1),
    (43, 'Bravecto', (SELECT id FROM marcas WHERE nombre = 'MSD Salud Animal'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antipulgas y garrapatas'),
        'Tableta masticable', 'Perros 10-20 kg (12 semanas)',
        'Una sola tableta masticable protege contra pulgas y garrapatas durante 12 semanas.',
        'medicamentos/antipulgas-garrapatas/antipulgas-bravecto-10-20kg-perro.webp', 10.00, 20.00, 24500.00, 10, 3, 1),
    (44, 'Bravecto', (SELECT id FROM marcas WHERE nombre = 'MSD Salud Animal'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antipulgas y garrapatas'),
        'Tableta masticable', 'Perros 20-40 kg (12 semanas)',
        'Una sola tableta masticable protege contra pulgas y garrapatas durante 12 semanas.',
        'medicamentos/antipulgas-garrapatas/antipulgas-bravecto-20-40kg-perro.webp', 20.00, 40.00, 27900.00, 8, 3, 1),
    (45, 'Bravecto', (SELECT id FROM marcas WHERE nombre = 'MSD Salud Animal'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antipulgas y garrapatas'),
        'Tableta masticable', 'Perros 40-56 kg (12 semanas)',
        'Una sola tableta masticable protege contra pulgas y garrapatas durante 12 semanas.',
        'medicamentos/antipulgas-garrapatas/antipulgas-bravecto-40-56kg-perro.webp', 40.00, 56.00, 31500.00, 4, 2, 1),
    (46, 'Bravecto', (SELECT id FROM marcas WHERE nombre = 'MSD Salud Animal'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antipulgas y garrapatas'),
        'Pipeta', 'Gatos 1,2-2,8 kg (12 semanas)',
        'Pipeta para la nuca: protege al gato contra pulgas y garrapatas durante 12 semanas.',
        'medicamentos/antipulgas-garrapatas/antipulgas-bravecto-1-2-2-8kg-gato.webp', 1.20, 2.80, 17500.00, 6, 3, 1),
    (47, 'Bravecto', (SELECT id FROM marcas WHERE nombre = 'MSD Salud Animal'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antipulgas y garrapatas'),
        'Pipeta', 'Gatos 6,25-12,5 kg (12 semanas)',
        'Pipeta para la nuca: protege al gato contra pulgas y garrapatas durante 12 semanas.',
        'medicamentos/antipulgas-garrapatas/antipulgas-bravecto-6-25-12-5kg-gato.webp', 6.25, 12.50, 21900.00, 4, 2, 1),
    (48, 'NexGard', (SELECT id FROM marcas WHERE nombre = 'Boehringer Ingelheim'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antipulgas y garrapatas'),
        'Tableta masticable', 'Perros 2-4 kg (1 mes)',
        'Tableta masticable sabor carne que protege contra pulgas y garrapatas durante un mes.',
        'medicamentos/antipulgas-garrapatas/nexgard-2-4kg-perro.webp', 2.00, 4.00, 7900.00, 20, 6, 1),
    (49, 'NexGard', (SELECT id FROM marcas WHERE nombre = 'Boehringer Ingelheim'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antipulgas y garrapatas'),
        'Tableta masticable', 'Perros 4-10 kg (1 mes)',
        'Tableta masticable sabor carne que protege contra pulgas y garrapatas durante un mes.',
        'medicamentos/antipulgas-garrapatas/nexgard-4-10-kg-perro.webp', 4.00, 10.00, 8900.00, 24, 6, 1),
    (50, 'NexGard', (SELECT id FROM marcas WHERE nombre = 'Boehringer Ingelheim'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antipulgas y garrapatas'),
        'Tableta masticable', 'Perros 10,1-25 kg (1 mes)',
        'Tableta masticable sabor carne que protege contra pulgas y garrapatas durante un mes.',
        'medicamentos/antipulgas-garrapatas/nexgard-10-1-25kg-perro.webp', 10.10, 25.00, 9900.00, 24, 6, 1),
    (51, 'NexGard', (SELECT id FROM marcas WHERE nombre = 'Boehringer Ingelheim'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antipulgas y garrapatas'),
        'Tableta masticable', 'Perros 25-50 kg (1 mes)',
        'Tableta masticable sabor carne que protege contra pulgas y garrapatas durante un mes.',
        'medicamentos/antipulgas-garrapatas/nexgard-25-50kg-perro.webp', 25.00, 50.00, 11500.00, 18, 6, 1),
    (52, 'NexGard Spectra', (SELECT id FROM marcas WHERE nombre = 'Boehringer Ingelheim'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antipulgas y garrapatas'),
        'Tableta masticable', 'XS: perros 2-3,5 kg (1 mes)',
        'Protección mensual completa: pulgas, garrapatas, ácaros, lombrices intestinales y gusano del corazón.',
        'medicamentos/antipulgas-garrapatas/nexgardspectraxs-2-3-5kg-perro.webp', 2.00, 3.50, 10500.00, 12, 4, 1),
    (53, 'NexGard Spectra', (SELECT id FROM marcas WHERE nombre = 'Boehringer Ingelheim'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antipulgas y garrapatas'),
        'Tableta masticable', 'S: perros 3,5-7,5 kg (1 mes)',
        'Protección mensual completa: pulgas, garrapatas, ácaros, lombrices intestinales y gusano del corazón.',
        'medicamentos/antipulgas-garrapatas/nexgardspectras-3-5-7-5kg-perro.webp', 3.50, 7.50, 11500.00, 12, 4, 1),
    (54, 'NexGard Spectra', (SELECT id FROM marcas WHERE nombre = 'Boehringer Ingelheim'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antipulgas y garrapatas'),
        'Tableta masticable', 'M: perros 7,5-15 kg (1 mes)',
        'Protección mensual completa: pulgas, garrapatas, ácaros, lombrices intestinales y gusano del corazón.',
        'medicamentos/antipulgas-garrapatas/nexgardspectram-7-5-15kg-perro.webp', 7.50, 15.00, 12900.00, 12, 4, 1),
    (55, 'NexGard Spectra', (SELECT id FROM marcas WHERE nombre = 'Boehringer Ingelheim'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antipulgas y garrapatas'),
        'Tableta masticable', 'L: perros 15-30 kg (1 mes)',
        'Protección mensual completa: pulgas, garrapatas, ácaros, lombrices intestinales y gusano del corazón.',
        'medicamentos/antipulgas-garrapatas/nexgardspectral-15-30kg-perro.webp', 15.00, 30.00, 14500.00, 12, 4, 1),
    (56, 'NexGard Spectra', (SELECT id FROM marcas WHERE nombre = 'Boehringer Ingelheim'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antipulgas y garrapatas'),
        'Tableta masticable', 'XL: perros 30-60 kg (1 mes)',
        'Protección mensual completa: pulgas, garrapatas, ácaros, lombrices intestinales y gusano del corazón.',
        'medicamentos/antipulgas-garrapatas/nexgardspectraxl-30-60kg-perro.webp', 30.00, 60.00, 16900.00, 8, 3, 1),
    (57, 'Credelio', (SELECT id FROM marcas WHERE nombre = 'Elanco'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antipulgas y garrapatas'),
        'Tableta masticable', 'Perros 1,3-2,5 kg (1 mes)',
        'Tableta pequeña y sabrosa contra pulgas y garrapatas; empieza a actuar en pocas horas y dura un mes.',
        'medicamentos/antipulgas-garrapatas/credelio-1-3-2-5kg-perro.webp', 1.30, 2.50, 7500.00, 15, 5, 1),
    (58, 'Credelio', (SELECT id FROM marcas WHERE nombre = 'Elanco'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antipulgas y garrapatas'),
        'Tableta masticable', 'Perros 2,5-5,5 kg (1 mes)',
        'Tableta pequeña y sabrosa contra pulgas y garrapatas; empieza a actuar en pocas horas y dura un mes.',
        'medicamentos/antipulgas-garrapatas/credelio-2-5-5-5kg-perro.webp', 2.50, 5.50, 8200.00, 15, 5, 1),
    (59, 'Credelio', (SELECT id FROM marcas WHERE nombre = 'Elanco'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antipulgas y garrapatas'),
        'Tableta masticable', 'Perros 5,5-11 kg (1 mes)',
        'Tableta pequeña y sabrosa contra pulgas y garrapatas; empieza a actuar en pocas horas y dura un mes.',
        'medicamentos/antipulgas-garrapatas/credelio-5-5-11kg-perro.webp', 5.50, 11.00, 9200.00, 15, 5, 1),
    (60, 'Credelio', (SELECT id FROM marcas WHERE nombre = 'Elanco'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antipulgas y garrapatas'),
        'Tableta masticable', 'Perros 11-22 kg (1 mes)',
        'Tableta pequeña y sabrosa contra pulgas y garrapatas; empieza a actuar en pocas horas y dura un mes.',
        'medicamentos/antipulgas-garrapatas/credelio-11-22kg-perro.webp', 11.00, 22.00, 10500.00, 15, 5, 1),
    (61, 'Credelio', (SELECT id FROM marcas WHERE nombre = 'Elanco'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antipulgas y garrapatas'),
        'Tableta masticable', 'Perros 22-45 kg (1 mes)',
        'Tableta pequeña y sabrosa contra pulgas y garrapatas; empieza a actuar en pocas horas y dura un mes.',
        'medicamentos/antipulgas-garrapatas/credelio-22-45kg-perro.webp', 22.00, 45.00, 12500.00, 12, 4, 1),
    (62, 'Credelio', (SELECT id FROM marcas WHERE nombre = 'Elanco'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antipulgas y garrapatas'),
        'Tableta masticable', 'Gatos 0,5-2 kg (1 mes)',
        'Tableta para gatos y gatitos contra pulgas y garrapatas durante un mes.',
        'medicamentos/antipulgas-garrapatas/credelio-0-5-2kg-gato.webp', 0.50, 2.00, 7200.00, 10, 4, 1),
    (63, 'Credelio', (SELECT id FROM marcas WHERE nombre = 'Elanco'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antipulgas y garrapatas'),
        'Tableta masticable', 'Gatos 2-8 kg (1 mes)',
        'Tableta para gatos contra pulgas y garrapatas durante un mes.',
        'medicamentos/antipulgas-garrapatas/credelio-2-8kg-gato.webp', 2.00, 8.00, 8500.00, 12, 4, 1),
    (64, 'Simparica', (SELECT id FROM marcas WHERE nombre = 'Zoetis'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antipulgas y garrapatas'),
        'Tableta masticable', 'Perros 1,3-2,5 kg (1 mes)',
        'Tableta masticable contra pulgas, garrapatas y sarna durante un mes.',
        'medicamentos/antipulgas-garrapatas/simparica-1-3-2-5kg-perro.webp', 1.30, 2.50, 7600.00, 15, 5, 1),
    (65, 'Simparica', (SELECT id FROM marcas WHERE nombre = 'Zoetis'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antipulgas y garrapatas'),
        'Tableta masticable', 'Perros 2,5-5 kg (1 mes)',
        'Tableta masticable contra pulgas, garrapatas y sarna durante un mes.',
        'medicamentos/antipulgas-garrapatas/simparica-2-5-5kg-perro.webp', 2.50, 5.00, 8300.00, 15, 5, 1),
    (66, 'Simparica', (SELECT id FROM marcas WHERE nombre = 'Zoetis'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antipulgas y garrapatas'),
        'Tableta masticable', 'Perros 5-10 kg (1 mes)',
        'Tableta masticable contra pulgas, garrapatas y sarna durante un mes.',
        'medicamentos/antipulgas-garrapatas/simparica-5-10kg-perro.webp', 5.00, 10.00, 9300.00, 15, 5, 1),
    (67, 'Simparica', (SELECT id FROM marcas WHERE nombre = 'Zoetis'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antipulgas y garrapatas'),
        'Tableta masticable', 'Perros 10-20 kg (1 mes)',
        'Tableta masticable contra pulgas, garrapatas y sarna durante un mes.',
        'medicamentos/antipulgas-garrapatas/simparica-10-20kg-perro.webp', 10.00, 20.00, 10700.00, 15, 5, 1),
    (68, 'Simparica', (SELECT id FROM marcas WHERE nombre = 'Zoetis'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antipulgas y garrapatas'),
        'Tableta masticable', 'Perros 20-40 kg (1 mes)',
        'Tableta masticable contra pulgas, garrapatas y sarna durante un mes.',
        'medicamentos/antipulgas-garrapatas/simparica-20-40kg-perro.webp', 20.00, 40.00, 12600.00, 12, 4, 1),
    (69, 'Simparica', (SELECT id FROM marcas WHERE nombre = 'Zoetis'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antipulgas y garrapatas'),
        'Tableta masticable', 'Perros 40-60 kg (1 mes)',
        'Tableta masticable contra pulgas, garrapatas y sarna durante un mes.',
        'medicamentos/antipulgas-garrapatas/simparica-40-60kg-perro.webp', 40.00, 60.00, 14900.00, 6, 3, 1),
    (70, 'Simparica Trio', (SELECT id FROM marcas WHERE nombre = 'Zoetis'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antipulgas y garrapatas'),
        'Tableta masticable', 'Perros 1,3-2,5 kg (1 mes)',
        'Tres en uno: pulgas, garrapatas, lombrices intestinales y prevención del gusano del corazón, una vez al mes.',
        'medicamentos/antipulgas-garrapatas/simparicatrio-1-3-2-5kg-perro.webp', 1.30, 2.50, 9800.00, 10, 4, 1),
    (71, 'Simparica Trio', (SELECT id FROM marcas WHERE nombre = 'Zoetis'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antipulgas y garrapatas'),
        'Tableta masticable', 'Perros 2,5-5 kg (1 mes)',
        'Tres en uno: pulgas, garrapatas, lombrices intestinales y prevención del gusano del corazón, una vez al mes.',
        'medicamentos/antipulgas-garrapatas/simparicatrio-2-5-5kg-perro.webp', 2.50, 5.00, 10500.00, 10, 4, 1),
    (72, 'Simparica Trio', (SELECT id FROM marcas WHERE nombre = 'Zoetis'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antipulgas y garrapatas'),
        'Tableta masticable', 'Perros 5-10 kg (1 mes)',
        'Tres en uno: pulgas, garrapatas, lombrices intestinales y prevención del gusano del corazón, una vez al mes.',
        'medicamentos/antipulgas-garrapatas/simparicatrio-5-10kg-perro.webp', 5.00, 10.00, 11600.00, 10, 4, 1),
    (73, 'Simparica Trio', (SELECT id FROM marcas WHERE nombre = 'Zoetis'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antipulgas y garrapatas'),
        'Tableta masticable', 'Perros 10-20 kg (1 mes)',
        'Tres en uno: pulgas, garrapatas, lombrices intestinales y prevención del gusano del corazón, una vez al mes.',
        'medicamentos/antipulgas-garrapatas/simparicatrio-10-20kg-perro.webp', 10.00, 20.00, 13200.00, 10, 4, 1),
    (74, 'Simparica Trio', (SELECT id FROM marcas WHERE nombre = 'Zoetis'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antipulgas y garrapatas'),
        'Tableta masticable', 'Perros 20-40 kg (1 mes)',
        'Tres en uno: pulgas, garrapatas, lombrices intestinales y prevención del gusano del corazón, una vez al mes.',
        'medicamentos/antipulgas-garrapatas/simparicatrio-20-40kg-perro.webp', 20.00, 40.00, 15400.00, 8, 3, 1),
    (75, 'Simparica Trio', (SELECT id FROM marcas WHERE nombre = 'Zoetis'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antipulgas y garrapatas'),
        'Tableta masticable', 'Perros 40-60 kg (1 mes)',
        'Tres en uno: pulgas, garrapatas, lombrices intestinales y prevención del gusano del corazón, una vez al mes.',
        'medicamentos/antipulgas-garrapatas/simparicatrio-40-60kg-perro.webp', 40.00, 60.00, 17900.00, 5, 2, 1),
    (76, 'Frontline Plus', (SELECT id FROM marcas WHERE nombre = 'Boehringer Ingelheim'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antipulgas y garrapatas'),
        'Pipeta', 'Gatos desde 1 kg (1 mes)',
        'Pipeta contra pulgas, huevos de pulga, garrapatas y piojos durante un mes. Resiste el baño.',
        'medicamentos/antipulgas-garrapatas/frontline-plus-1kg-gato.webp', 1.00, NULL, 6900.00, 20, 6, 1),
    (77, 'Frontline Plus', (SELECT id FROM marcas WHERE nombre = 'Boehringer Ingelheim'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antipulgas y garrapatas'),
        'Pipeta', 'S: perros 2-10 kg (1 mes)',
        'Pipeta contra pulgas, huevos de pulga, garrapatas y piojos durante un mes. Resiste el baño.',
        'medicamentos/antipulgas-garrapatas/frontline-plus-s-2-10kg-perro.webp', 2.00, 10.00, 6500.00, 20, 6, 1),
    (78, 'Frontline Plus', (SELECT id FROM marcas WHERE nombre = 'Boehringer Ingelheim'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antipulgas y garrapatas'),
        'Pipeta', 'M: perros 10-20 kg (1 mes)',
        'Pipeta contra pulgas, huevos de pulga, garrapatas y piojos durante un mes. Resiste el baño.',
        'medicamentos/antipulgas-garrapatas/frontline-plus-m-10-20kg-perro.webp', 10.00, 20.00, 7200.00, 20, 6, 1),
    (79, 'Frontline Plus', (SELECT id FROM marcas WHERE nombre = 'Boehringer Ingelheim'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antipulgas y garrapatas'),
        'Pipeta', 'L: perros 20-40 kg (1 mes)',
        'Pipeta contra pulgas, huevos de pulga, garrapatas y piojos durante un mes. Resiste el baño.',
        'medicamentos/antipulgas-garrapatas/frontline-plus-l-20-40kg-perro.webp', 20.00, 40.00, 7900.00, 20, 6, 1),
    (80, 'Frontline Plus', (SELECT id FROM marcas WHERE nombre = 'Boehringer Ingelheim'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antipulgas y garrapatas'),
        'Pipeta', 'XL: perros 40-60 kg (1 mes)',
        'Pipeta contra pulgas, huevos de pulga, garrapatas y piojos durante un mes. Resiste el baño.',
        'medicamentos/antipulgas-garrapatas/frontline-plus-xl-40-60kg-perro.webp', 40.00, 60.00, 8900.00, 10, 4, 1),
    (81, 'Revolution', (SELECT id FROM marcas WHERE nombre = 'Zoetis'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antipulgas y garrapatas'),
        'Pipeta', 'Gatos 2,6-7,5 kg (1 mes)',
        'Pipeta mensual contra pulgas, ácaros del oído, lombrices y gusano del corazón en gatos.',
        'medicamentos/antipulgas-garrapatas/revolution-selamectina-2-6-7-5kg.webp', 2.60, 7.50, 9500.00, 12, 4, 1),
    (82, 'Seresto', (SELECT id FROM marcas WHERE nombre = 'Elanco'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antipulgas y garrapatas'),
        'Collar', 'Perros hasta 8 kg (8 meses)',
        'Collar contra pulgas y garrapatas que protege hasta 8 meses. Resiste el agua.',
        'medicamentos/antipulgas-garrapatas/seresto-collar-8kg-perro.webp', NULL, 8.00, 24900.00, 8, 3, 1),
    (83, 'Seresto', (SELECT id FROM marcas WHERE nombre = 'Elanco'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antipulgas y garrapatas'),
        'Collar', 'Perros de más de 8 kg (8 meses)',
        'Collar contra pulgas y garrapatas que protege hasta 8 meses. Resiste el agua.',
        'medicamentos/antipulgas-garrapatas/seresto-collar-mas8kg-perro.webp', 8.00, NULL, 29900.00, 8, 3, 1),
    (84, 'Seresto', (SELECT id FROM marcas WHERE nombre = 'Elanco'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Antipulgas y garrapatas'),
        'Collar', 'Gatos (8 meses)',
        'Collar para gatos contra pulgas y garrapatas, con cierre de seguridad. Protege hasta 8 meses.',
        'medicamentos/antipulgas-garrapatas/seresto-collar-perro-gato.webp', NULL, NULL, 23900.00, 8, 3, 1),
    (85, 'Baycox', (SELECT id FROM marcas WHERE nombre = 'Bayer'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Desparasitantes internos'),
        'Suspensión oral', 'Toltrazuril, frasco 50 ml',
        'Contra coccidios (parásitos que causan diarrea), sobre todo en cachorros, gatitos y conejos.',
        'medicamentos/desparasitantes-internos/baycox-toltrazuril.webp', NULL, NULL, 9500.00, 8, 3, 1),
    (86, 'Drontal Gatos', (SELECT id FROM marcas WHERE nombre = 'Bayer'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Desparasitantes internos'),
        'Tableta', 'Gatos 1-4 kg',
        'Desparasitante interno para gatos contra lombrices redondas y planas.',
        'medicamentos/desparasitantes-internos/drontal-1-4kg-gatos.webp', 1.00, 4.00, 2600.00, 30, 10, 1),
    (87, 'Endogard', (SELECT id FROM marcas WHERE nombre = 'Virbac'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Desparasitantes internos'),
        'Tableta', 'Perros hasta 10 kg',
        'Desparasitante interno de amplio espectro; también previene el gusano del corazón.',
        'medicamentos/desparasitantes-internos/endogard-10kg-perro.webp', 2.50, 10.00, 2200.00, 30, 10, 1),
    (88, 'Endogard', (SELECT id FROM marcas WHERE nombre = 'Virbac'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Desparasitantes internos'),
        'Tableta', 'Perros hasta 30 kg',
        'Desparasitante interno de amplio espectro; también previene el gusano del corazón.',
        'medicamentos/desparasitantes-internos/endogard-30kg-perro.webp', 10.00, 30.00, 4900.00, 20, 6, 1),
    (89, 'Milbemax', (SELECT id FROM marcas WHERE nombre = 'Elanco'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Desparasitantes internos'),
        'Tableta', 'Perros pequeños y cachorros 0,5-10 kg',
        'Desparasitante interno contra lombrices y prevención del gusano del corazón para perros pequeños.',
        'medicamentos/desparasitantes-internos/milbemax-0-5-10kg-perros-pequenos.webp', 0.50, 10.00, 3900.00, 25, 8, 1),
    (90, 'Milbemax', (SELECT id FROM marcas WHERE nombre = 'Elanco'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Desparasitantes internos'),
        'Tableta', 'Perros 5-25 kg',
        'Desparasitante interno contra lombrices y prevención del gusano del corazón.',
        'medicamentos/desparasitantes-internos/milbemax-5-25kg-perros.webp', 5.00, 25.00, 5500.00, 25, 8, 1),
    (91, 'Milbemax', (SELECT id FROM marcas WHERE nombre = 'Elanco'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Desparasitantes internos'),
        'Tableta', 'Gatitos 0,5-2 kg',
        'Desparasitante interno para gatitos y gatos pequeños.',
        'medicamentos/desparasitantes-internos/milbemax-0-5-2kg-gatitos.webp', 0.50, 2.00, 3400.00, 20, 6, 1),
    (92, 'Milbemax', (SELECT id FROM marcas WHERE nombre = 'Elanco'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Desparasitantes internos'),
        'Tableta', 'Gatos 2-8 kg',
        'Desparasitante interno para gatos contra lombrices redondas y planas.',
        'medicamentos/desparasitantes-internos/milbemax-2-8kg-gatos.webp', 2.00, 8.00, 4200.00, 25, 8, 1),
    (93, 'Panacur', (SELECT id FROM marcas WHERE nombre = 'MSD Salud Animal'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Desparasitantes internos'),
        'Suspensión oral', 'Fenbendazol 10 %, frasco 100 ml',
        'Desparasitante líquido contra lombrices y giardias; ideal para cachorros y gatitos.',
        'medicamentos/desparasitantes-internos/panacur-fenbedazol.webp', NULL, NULL, 9900.00, 10, 4, 1),
    (94, 'Panacur Rabbit', (SELECT id FROM marcas WHERE nombre = 'MSD Salud Animal'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Desparasitantes internos'),
        'Pasta', 'Fenbendazol, jeringa 5 g',
        'Pasta oral para conejos contra parásitos intestinales y Encephalitozoon cuniculi.',
        'medicamentos/desparasitantes-internos/panacur-rabbit-fenbendazol.webp', NULL, NULL, 8900.00, 8, 3, 1),
    (95, 'Cerenia', (SELECT id FROM marcas WHERE nombre = 'Zoetis'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Digestivo'),
        'Tableta', '16 mg',
        'Evita el vómito y el mareo en viajes. Para perros pequeños.',
        'medicamentos/digestivo/cerenia16mg-perro.webp', NULL, NULL, 2900.00, 30, 10, 0),
    (96, 'Cerenia', (SELECT id FROM marcas WHERE nombre = 'Zoetis'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Digestivo'),
        'Tableta', '24 mg',
        'Evita el vómito y el mareo en viajes. Para perros medianos.',
        'medicamentos/digestivo/cerenia24mg-perro.webp', NULL, NULL, 3500.00, 30, 10, 0),
    (97, 'Cerenia', (SELECT id FROM marcas WHERE nombre = 'Zoetis'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Digestivo'),
        'Tableta', '60 mg',
        'Evita el vómito y el mareo en viajes. Para perros grandes.',
        'medicamentos/digestivo/cerenia60mg-perro.webp', NULL, NULL, 6200.00, 20, 6, 0),
    (98, 'FortiFlora Perro', (SELECT id FROM marcas WHERE nombre = 'Purina'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Digestivo'),
        'Polvo', 'Caja de 30 sobres',
        'Probiótico que se espolvorea en la comida: regula la digestión y ayuda en diarreas.',
        'medicamentos/digestivo/fortiflora-perro.webp', NULL, NULL, 21900.00, 8, 3, 1),
    (99, 'FortiFlora Gato', (SELECT id FROM marcas WHERE nombre = 'Purina'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Digestivo'),
        'Polvo', 'Caja de 30 sobres',
        'Probiótico que se espolvorea en la comida: regula la digestión y ayuda en diarreas.',
        'medicamentos/digestivo/fortiflora-gato.webp', NULL, NULL, 21900.00, 8, 3, 1),
    (100, 'Omeprazol', (SELECT id FROM marcas WHERE nombre = 'Genérico'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Digestivo'),
        'Cápsula', '20 mg',
        'Protege el estómago y trata gastritis o úlceras.',
        'medicamentos/digestivo/omeprazol20mg-perro-gato.webp', NULL, NULL, 300.00, 100, 30, 0),
    (101, 'Pasta de malta', (SELECT id FROM marcas WHERE nombre = 'Genérico'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Digestivo'),
        'Pasta', 'Tubo 100 g',
        'Ayuda a eliminar las bolas de pelo y evita que el gato las vomite.',
        'medicamentos/digestivo/pasta-de-malta-gato.webp', NULL, NULL, 6500.00, 15, 5, 1),
    (102, 'Probiótico aviar', (SELECT id FROM marcas WHERE nombre = 'Genérico'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Digestivo'),
        'Polvo', 'Frasco 50 g',
        'Se agrega al agua o a la comida para mejorar la digestión y las defensas del ave.',
        'medicamentos/digestivo/probiotico-aviar.webp', NULL, NULL, 5900.00, 10, 4, 1),
    (103, 'Probiótico para conejos', (SELECT id FROM marcas WHERE nombre = 'Genérico'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Digestivo'),
        'Polvo', 'Frasco 50 g',
        'Mantiene sana la flora intestinal de conejos y roedores, sobre todo después de antibióticos.',
        'medicamentos/digestivo/probiotico-para-conejos.webp', NULL, NULL, 6500.00, 10, 4, 1),
    (104, 'Simeticona', (SELECT id FROM marcas WHERE nombre = 'Genérico'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Digestivo'),
        'Gotas', 'Frasco 30 ml',
        'Alivia los gases y la distensión abdominal; muy usada en conejos con estasis.',
        'medicamentos/digestivo/simeticona.webp', NULL, NULL, 3500.00, 15, 5, 0),
    (105, 'Suero oral', (SELECT id FROM marcas WHERE nombre = 'Genérico'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Digestivo'),
        'Solución oral', 'Electrolitos, frasco 500 ml',
        'Rehidrata en casos de diarrea, vómito o calor.',
        'medicamentos/digestivo/suero-oral-electrolitos.webp', NULL, NULL, 3900.00, 20, 6, 1),
    (106, 'Heartgard Plus', (SELECT id FROM marcas WHERE nombre = 'Boehringer Ingelheim'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Gusano del corazón'),
        'Tableta masticable', 'Perros hasta 11 kg (1 mes)',
        'Previene el gusano del corazón y controla lombrices intestinales. Un masticable al mes.',
        'medicamentos/gusano-corazon/heartgard-plus-11kg-perro.webp', NULL, 11.00, 6900.00, 20, 6, 1),
    (107, 'Heartgard Plus', (SELECT id FROM marcas WHERE nombre = 'Boehringer Ingelheim'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Gusano del corazón'),
        'Tableta masticable', 'Perros 12-22 kg (1 mes)',
        'Previene el gusano del corazón y controla lombrices intestinales. Un masticable al mes.',
        'medicamentos/gusano-corazon/heartgard-plus-12-22kg-perro.webp', 12.00, 22.00, 7900.00, 20, 6, 0),
    (108, 'Heartgard Plus', (SELECT id FROM marcas WHERE nombre = 'Boehringer Ingelheim'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Gusano del corazón'),
        'Tableta masticable', 'Perros 23-45 kg (1 mes)',
        'Previene el gusano del corazón y controla lombrices intestinales. Un masticable al mes.',
        'medicamentos/gusano-corazon/heartgard-plus-23-45kg-perro.webp', 23.00, 45.00, 9200.00, 15, 5, 0),
    (109, 'Dexaneo', (SELECT id FROM marcas WHERE nombre = 'Genérico'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Oídos y ojos'),
        'Pomada', 'Pomada oftálmica 3,5 g',
        'Pomada para los ojos con antibiótico y antiinflamatorio, para conjuntivitis.',
        'medicamentos/oidos-ojos/dexaneo-3-5g.webp', NULL, NULL, 5900.00, 12, 4, 0),
    (110, 'Epi-Otic', (SELECT id FROM marcas WHERE nombre = 'Virbac'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Oídos y ojos'),
        'Solución', 'Limpiador ótico 118 ml',
        'Limpia y seca los oídos, quita la cera y el mal olor. Ideal para la limpieza semanal.',
        'medicamentos/oidos-ojos/epi-otic-perro-gato.webp', NULL, NULL, 11900.00, 10, 4, 1),
    (111, 'Hialurina', (SELECT id FROM marcas WHERE nombre = 'Genérico'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Oídos y ojos'),
        'Gotas', 'Lágrimas artificiales 10 ml',
        'Lubrica y protege los ojos secos o irritados.',
        'medicamentos/oidos-ojos/hialurina-lagrimas-artificiales.webp', NULL, NULL, 6500.00, 12, 4, 1),
    (112, 'Otomax', (SELECT id FROM marcas WHERE nombre = 'MSD Salud Animal'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Oídos y ojos'),
        'Gotas', 'Ótico 14 ml',
        'Para otitis: combina antibiótico, antimicótico y antiinflamatorio.',
        'medicamentos/oidos-ojos/otomax-14ml-perro.webp', NULL, NULL, 12500.00, 10, 4, 0),
    (113, 'Posatex', (SELECT id FROM marcas WHERE nombre = 'MSD Salud Animal'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Oídos y ojos'),
        'Gotas', 'Ótico 17,5 ml',
        'Tratamiento de otitis externa en perros, con aplicación una vez al día.',
        'medicamentos/oidos-ojos/posatex-88ml-perro.webp', NULL, NULL, 19900.00, 6, 3, 0),
    (114, 'Apoquel', (SELECT id FROM marcas WHERE nombre = 'Zoetis'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Piel, alergias y hongos'),
        'Tableta', '3,6 mg',
        'Alivia la picazón por alergias en perros pequeños. La dosis la indica el veterinario.',
        'medicamentos/piel-alergias-hongos/apoquel3-6mg-perros.webp', NULL, NULL, 1600.00, 40, 15, 0),
    (115, 'Clorhexidina', (SELECT id FROM marcas WHERE nombre = 'Genérico'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Piel, alergias y hongos'),
        'Solución', 'Antiséptica 2 %, 120 ml',
        'Desinfecta heridas, raspones y la piel antes de curaciones.',
        'medicamentos/piel-alergias-hongos/clorhexidina-solucion-antiseptica.webp', NULL, NULL, 4500.00, 20, 6, 1),
    (116, 'Cytopoint', (SELECT id FROM marcas WHERE nombre = 'Zoetis'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Piel, alergias y hongos'),
        'Inyectable', 'Dosis según el peso',
        'Inyección contra la picazón por dermatitis atópica que dura de 4 a 8 semanas. La aplica el veterinario.',
        'medicamentos/piel-alergias-hongos/cytopoint-inyectable-segun-peso.webp', NULL, NULL, 34900.00, 6, 2, 0),
    (117, 'Itraconazol', (SELECT id FROM marcas WHERE nombre = 'Genérico'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Piel, alergias y hongos'),
        'Cápsula', '100 mg',
        'Antimicótico para hongos de la piel y las uñas.',
        'medicamentos/piel-alergias-hongos/itraconazol.webp', NULL, NULL, 900.00, 40, 15, 0),
    (118, 'Shampoo de clorhexidina', (SELECT id FROM marcas WHERE nombre = 'Genérico'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Piel, alergias y hongos'),
        'Shampoo', '250 ml',
        'Shampoo antiséptico para piel con bacterias u hongos.',
        'medicamentos/piel-alergias-hongos/shampoo-de-clorhexidina-250ml-perro-gato.webp', NULL, NULL, 8500.00, 12, 4, 1),
    (119, 'Shampoo de avena', (SELECT id FROM marcas WHERE nombre = 'Genérico'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Piel, alergias y hongos'),
        'Shampoo', '250 ml',
        'Shampoo suave que calma la piel sensible o con picazón.',
        'medicamentos/piel-alergias-hongos/shampoo-avena-perro-250ml.webp', NULL, NULL, 6900.00, 15, 5, 1),
    (120, 'Nobivac KC', (SELECT id FROM marcas WHERE nombre = 'MSD Salud Animal'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Vacunas e implantes'),
        'Inyectable', 'Tos de las perreras, 1 dosis',
        'Vacuna intranasal contra la tos de las perreras. La aplica el veterinario.',
        'medicamentos/vacunas-implantes/nobivac-kc-viales.webp', NULL, NULL, 9500.00, 10, 4, 0),
    (121, 'Vanguard Plus 5/L4', (SELECT id FROM marcas WHERE nombre = 'Zoetis'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Vacunas e implantes'),
        'Inyectable', 'Vacuna múltiple perros, 1 dosis',
        'Vacuna múltiple contra moquillo, parvovirus, hepatitis, parainfluenza y 4 tipos de leptospira. La aplica el veterinario.',
        'medicamentos/vacunas-implantes/vanguard-plus-5-l4.webp', NULL, NULL, 12500.00, 15, 5, 0),
    (122, 'Purevax FeLV', (SELECT id FROM marcas WHERE nombre = 'Boehringer Ingelheim'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Vacunas e implantes'),
        'Inyectable', 'Leucemia felina, 1 dosis',
        'Vacuna contra la leucemia felina. La aplica el veterinario.',
        'medicamentos/vacunas-implantes/purevax-felv.webp', NULL, NULL, 14500.00, 8, 3, 0),
    (123, 'Yurvac RHD', (SELECT id FROM marcas WHERE nombre = 'Hipra'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Vacunas e implantes'),
        'Inyectable', 'Conejos, 1 dosis',
        'Vacuna para conejos contra la enfermedad hemorrágica viral. La aplica el veterinario.',
        'medicamentos/vacunas-implantes/yurvac-rhd.webp', NULL, NULL, 13500.00, 6, 2, 0),
    (124, 'Suprelorin', (SELECT id FROM marcas WHERE nombre = 'Virbac'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Vacunas e implantes'),
        'Implante', '4,7 mg (6 meses)',
        'Implante que suprime el celo y la fertilidad del macho por varios meses, sin cirugía. Lo coloca el veterinario.',
        'medicamentos/vacunas-implantes/suprelorin-implante-de-deslorelina.webp', NULL, NULL, 45000.00, 4, 2, 0),
    (125, 'Aceite de salmón', (SELECT id FROM marcas WHERE nombre = 'Genérico'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Vitaminas y recuperación'),
        'Solución oral', 'Omega 3, frasco 250 ml',
        'Omega 3 para un pelo brillante, piel sana y articulaciones.',
        'medicamentos/vitaminas-suplementos/aceite-de-salmon-omega-3.webp', NULL, NULL, 9500.00, 12, 4, 1),
    (126, 'Artri-Tab', (SELECT id FROM marcas WHERE nombre = 'Holliday-Scott'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Vitaminas y recuperación'),
        'Tableta masticable', 'Frasco de 60 tabletas',
        'Condroprotector con glucosamina para perros con artrosis o displasia.',
        'medicamentos/vitaminas-suplementos/artri-tab-perro.webp', NULL, NULL, 18500.00, 8, 3, 1),
    (127, 'Nutri-Plus Gel', (SELECT id FROM marcas WHERE nombre = 'Virbac'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Vitaminas y recuperación'),
        'Gel', 'Tubo 120 g',
        'Suplemento de energía y vitaminas para mascotas convalecientes o inapetentes.',
        'medicamentos/vitaminas-suplementos/nutri-plus-gel.webp', NULL, NULL, 9900.00, 10, 4, 1),
    (128, 'Critical Care', (SELECT id FROM marcas WHERE nombre = 'Oxbow'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Vitaminas y recuperación'),
        'Polvo', 'Bolsa 141 g',
        'Alimento de recuperación para conejos y roedores que no quieren comer. Se mezcla con agua.',
        'medicamentos/vitaminas-suplementos/critical-care.webp', NULL, NULL, 14900.00, 8, 3, 1),
    (129, 'Natural Science Vitamina C', (SELECT id FROM marcas WHERE nombre = 'Oxbow'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Vitaminas y recuperación'),
        'Tableta', 'Frasco de 60 tabletas',
        'Vitamina C para cobayos y roedores, que no la producen por sí mismos.',
        'medicamentos/vitaminas-suplementos/vitamina-c-oxbow-natural-science.webp', NULL, NULL, 11900.00, 8, 3, 1),
    (130, 'Vitamina C líquida', (SELECT id FROM marcas WHERE nombre = 'Genérico'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Vitaminas y recuperación'),
        'Gotas', 'Frasco 30 ml',
        'Vitamina C en gotas para el agua de bebida de roedores y aves.',
        'medicamentos/vitaminas-suplementos/vitamina-c-liquida.webp', NULL, NULL, 4900.00, 12, 4, 1),
    (131, 'Exact', (SELECT id FROM marcas WHERE nombre = 'Kaytee'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Vitaminas y recuperación'),
        'Polvo', 'Papilla para crianza a mano 255 g',
        'Papilla para alimentar a mano a pichones de loros, periquitos y otras aves.',
        'medicamentos/vitaminas-suplementos/alimento-kaytee-exact.webp', NULL, NULL, 12900.00, 6, 2, 1),
    (132, 'Nekton-S', (SELECT id FROM marcas WHERE nombre = 'Nekton'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Vitaminas y recuperación'),
        'Polvo', 'Multivitamínico 35 g',
        'Multivitamínico para aves que se disuelve en el agua; ayuda en la muda y el estrés.',
        'medicamentos/vitaminas-suplementos/nekton-s-multivitaminico.webp', NULL, NULL, 8900.00, 10, 4, 1),
    (133, 'Calcivet', (SELECT id FROM marcas WHERE nombre = 'Genérico'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Vitaminas y recuperación'),
        'Solución oral', 'Calcio líquido 30 ml',
        'Calcio líquido para aves en postura o con debilidad de huesos.',
        'medicamentos/vitaminas-suplementos/calcivet-calcio-liquido-para-aves.webp', NULL, NULL, 6900.00, 10, 4, 1),
    (134, 'Repti Calcium con D3', (SELECT id FROM marcas WHERE nombre = 'Zoo Med'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Vitaminas y recuperación'),
        'Polvo', 'Frasco 85 g',
        'Calcio con vitamina D3 para espolvorear sobre insectos o verduras; para reptiles sin suficiente luz UVB.',
        'medicamentos/vitaminas-suplementos/repti-calcium-con-d3.webp', NULL, NULL, 7900.00, 10, 4, 1),
    (135, 'Repti Calcium sin D3', (SELECT id FROM marcas WHERE nombre = 'Zoo Med'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Vitaminas y recuperación'),
        'Polvo', 'Frasco 85 g',
        'Calcio sin vitamina D3 para reptiles que reciben luz UVB. Previene la enfermedad metabólica ósea.',
        'medicamentos/vitaminas-suplementos/repti-calcium-sin-d3.webp', NULL, NULL, 7500.00, 10, 4, 1),
    (136, 'ReptiVite sin D3', (SELECT id FROM marcas WHERE nombre = 'Zoo Med'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Vitaminas y recuperación'),
        'Polvo', 'Frasco 56 g',
        'Multivitamínico para reptiles y anfibios; se espolvorea sobre la comida.',
        'medicamentos/vitaminas-suplementos/reptivite-without-d3.webp', NULL, NULL, 9500.00, 8, 3, 1),
    (137, 'Vitamina A', (SELECT id FROM marcas WHERE nombre = 'Labovet'), (SELECT id FROM categorias_medicamento WHERE nombre = 'Vitaminas y recuperación'),
        'Gotas', 'Frasco 20 ml',
        'Vitamina A para tortugas y aves con ojos hinchados o problemas de piel por deficiencia.',
        'medicamentos/vitaminas-suplementos/vitamina-a-labovet.webp', NULL, NULL, 5500.00, 8, 3, 1);

INSERT INTO medicamento_especies (medicamento_id, especie_id)
SELECT v.medicamento_id, e.id FROM (
    SELECT 1 AS medicamento_id, 'Perro' AS especie UNION ALL
    SELECT 2, 'Perro' UNION ALL
    SELECT 3, 'Perro' UNION ALL
    SELECT 4, 'Perro' UNION ALL
    SELECT 5, 'Gato' UNION ALL
    SELECT 6, 'Perro' UNION ALL
    SELECT 7, 'Perro' UNION ALL
    SELECT 8, 'Perro' UNION ALL
    SELECT 9, 'Perro' UNION ALL
    SELECT 10, 'Perro' UNION ALL
    SELECT 11, 'Perro' UNION ALL
    SELECT 11, 'Gato' UNION ALL
    SELECT 12, 'Gato' UNION ALL
    SELECT 13, 'Perro' UNION ALL
    SELECT 13, 'Gato' UNION ALL
    SELECT 14, 'Perro' UNION ALL
    SELECT 14, 'Gato' UNION ALL
    SELECT 15, 'Perro' UNION ALL
    SELECT 16, 'Perro' UNION ALL
    SELECT 16, 'Gato' UNION ALL
    SELECT 17, 'Perro' UNION ALL
    SELECT 18, 'Perro' UNION ALL
    SELECT 18, 'Gato' UNION ALL
    SELECT 19, 'Reptil' UNION ALL
    SELECT 20, 'Perro' UNION ALL
    SELECT 20, 'Gato' UNION ALL
    SELECT 21, 'Ave' UNION ALL
    SELECT 22, 'Ave' UNION ALL
    SELECT 22, 'Conejo' UNION ALL
    SELECT 22, 'Hámster' UNION ALL
    SELECT 22, 'Reptil' UNION ALL
    SELECT 23, 'Perro' UNION ALL
    SELECT 23, 'Gato' UNION ALL
    SELECT 24, 'Perro' UNION ALL
    SELECT 24, 'Gato' UNION ALL
    SELECT 25, 'Perro' UNION ALL
    SELECT 25, 'Gato' UNION ALL
    SELECT 26, 'Perro' UNION ALL
    SELECT 26, 'Gato' UNION ALL
    SELECT 27, 'Perro' UNION ALL
    SELECT 28, 'Perro' UNION ALL
    SELECT 29, 'Gato' UNION ALL
    SELECT 29, 'Conejo' UNION ALL
    SELECT 30, 'Perro' UNION ALL
    SELECT 31, 'Perro' UNION ALL
    SELECT 32, 'Perro' UNION ALL
    SELECT 33, 'Perro' UNION ALL
    SELECT 34, 'Perro' UNION ALL
    SELECT 35, 'Perro' UNION ALL
    SELECT 36, 'Perro' UNION ALL
    SELECT 37, 'Ave' UNION ALL
    SELECT 37, 'Conejo' UNION ALL
    SELECT 37, 'Hámster' UNION ALL
    SELECT 38, 'Ave' UNION ALL
    SELECT 39, 'Ave' UNION ALL
    SELECT 40, 'Reptil' UNION ALL
    SELECT 41, 'Conejo' UNION ALL
    SELECT 41, 'Hámster' UNION ALL
    SELECT 41, 'Ave' UNION ALL
    SELECT 42, 'Perro' UNION ALL
    SELECT 43, 'Perro' UNION ALL
    SELECT 44, 'Perro' UNION ALL
    SELECT 45, 'Perro' UNION ALL
    SELECT 46, 'Gato' UNION ALL
    SELECT 47, 'Gato' UNION ALL
    SELECT 48, 'Perro' UNION ALL
    SELECT 49, 'Perro' UNION ALL
    SELECT 50, 'Perro' UNION ALL
    SELECT 51, 'Perro' UNION ALL
    SELECT 52, 'Perro' UNION ALL
    SELECT 53, 'Perro' UNION ALL
    SELECT 54, 'Perro' UNION ALL
    SELECT 55, 'Perro' UNION ALL
    SELECT 56, 'Perro' UNION ALL
    SELECT 57, 'Perro' UNION ALL
    SELECT 58, 'Perro' UNION ALL
    SELECT 59, 'Perro' UNION ALL
    SELECT 60, 'Perro' UNION ALL
    SELECT 61, 'Perro' UNION ALL
    SELECT 62, 'Gato' UNION ALL
    SELECT 63, 'Gato' UNION ALL
    SELECT 64, 'Perro' UNION ALL
    SELECT 65, 'Perro' UNION ALL
    SELECT 66, 'Perro' UNION ALL
    SELECT 67, 'Perro' UNION ALL
    SELECT 68, 'Perro' UNION ALL
    SELECT 69, 'Perro' UNION ALL
    SELECT 70, 'Perro' UNION ALL
    SELECT 71, 'Perro' UNION ALL
    SELECT 72, 'Perro' UNION ALL
    SELECT 73, 'Perro' UNION ALL
    SELECT 74, 'Perro' UNION ALL
    SELECT 75, 'Perro' UNION ALL
    SELECT 76, 'Gato' UNION ALL
    SELECT 77, 'Perro' UNION ALL
    SELECT 78, 'Perro' UNION ALL
    SELECT 79, 'Perro' UNION ALL
    SELECT 80, 'Perro' UNION ALL
    SELECT 81, 'Gato' UNION ALL
    SELECT 82, 'Perro' UNION ALL
    SELECT 83, 'Perro' UNION ALL
    SELECT 84, 'Gato' UNION ALL
    SELECT 85, 'Perro' UNION ALL
    SELECT 85, 'Gato' UNION ALL
    SELECT 85, 'Conejo' UNION ALL
    SELECT 86, 'Gato' UNION ALL
    SELECT 87, 'Perro' UNION ALL
    SELECT 88, 'Perro' UNION ALL
    SELECT 89, 'Perro' UNION ALL
    SELECT 90, 'Perro' UNION ALL
    SELECT 91, 'Gato' UNION ALL
    SELECT 92, 'Gato' UNION ALL
    SELECT 93, 'Perro' UNION ALL
    SELECT 93, 'Gato' UNION ALL
    SELECT 94, 'Conejo' UNION ALL
    SELECT 95, 'Perro' UNION ALL
    SELECT 96, 'Perro' UNION ALL
    SELECT 97, 'Perro' UNION ALL
    SELECT 98, 'Perro' UNION ALL
    SELECT 99, 'Gato' UNION ALL
    SELECT 100, 'Perro' UNION ALL
    SELECT 100, 'Gato' UNION ALL
    SELECT 101, 'Gato' UNION ALL
    SELECT 102, 'Ave' UNION ALL
    SELECT 103, 'Conejo' UNION ALL
    SELECT 103, 'Hámster' UNION ALL
    SELECT 104, 'Perro' UNION ALL
    SELECT 104, 'Gato' UNION ALL
    SELECT 104, 'Conejo' UNION ALL
    SELECT 105, 'Perro' UNION ALL
    SELECT 105, 'Gato' UNION ALL
    SELECT 105, 'Conejo' UNION ALL
    SELECT 105, 'Ave' UNION ALL
    SELECT 106, 'Perro' UNION ALL
    SELECT 107, 'Perro' UNION ALL
    SELECT 108, 'Perro' UNION ALL
    SELECT 109, 'Perro' UNION ALL
    SELECT 109, 'Gato' UNION ALL
    SELECT 110, 'Perro' UNION ALL
    SELECT 110, 'Gato' UNION ALL
    SELECT 111, 'Perro' UNION ALL
    SELECT 111, 'Gato' UNION ALL
    SELECT 111, 'Conejo' UNION ALL
    SELECT 112, 'Perro' UNION ALL
    SELECT 113, 'Perro' UNION ALL
    SELECT 114, 'Perro' UNION ALL
    SELECT 115, 'Perro' UNION ALL
    SELECT 115, 'Gato' UNION ALL
    SELECT 115, 'Conejo' UNION ALL
    SELECT 116, 'Perro' UNION ALL
    SELECT 117, 'Perro' UNION ALL
    SELECT 117, 'Gato' UNION ALL
    SELECT 118, 'Perro' UNION ALL
    SELECT 118, 'Gato' UNION ALL
    SELECT 119, 'Perro' UNION ALL
    SELECT 120, 'Perro' UNION ALL
    SELECT 121, 'Perro' UNION ALL
    SELECT 122, 'Gato' UNION ALL
    SELECT 123, 'Conejo' UNION ALL
    SELECT 124, 'Perro' UNION ALL
    SELECT 125, 'Perro' UNION ALL
    SELECT 125, 'Gato' UNION ALL
    SELECT 126, 'Perro' UNION ALL
    SELECT 127, 'Perro' UNION ALL
    SELECT 127, 'Gato' UNION ALL
    SELECT 128, 'Conejo' UNION ALL
    SELECT 128, 'Hámster' UNION ALL
    SELECT 129, 'Conejo' UNION ALL
    SELECT 129, 'Hámster' UNION ALL
    SELECT 130, 'Conejo' UNION ALL
    SELECT 130, 'Hámster' UNION ALL
    SELECT 130, 'Ave' UNION ALL
    SELECT 131, 'Ave' UNION ALL
    SELECT 132, 'Ave' UNION ALL
    SELECT 133, 'Ave' UNION ALL
    SELECT 134, 'Reptil' UNION ALL
    SELECT 135, 'Reptil' UNION ALL
    SELECT 136, 'Reptil' UNION ALL
    SELECT 137, 'Reptil' UNION ALL
    SELECT 137, 'Ave'
) v
JOIN especies e ON e.nombre = v.especie;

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

-- Citas próximas: se calculan a partir del día en que se crea la base, para que siempre haya
-- citas futuras para probar (agenda, atender, recetar, remitir). Cada una cae en el primer día,
-- desde "dias" en adelante, en que el veterinario trabaja a esa hora, sin feriados ni ausencias.
INSERT INTO citas (mascota_id, veterinario_id, fecha_hora, motivo, estado)
SELECT p.mascota_id, p.veterinario_id,
       (SELECT MIN(TIMESTAMP(f.dia, p.hora))
          FROM (SELECT DATE_ADD(CURDATE(), INTERVAL n.k DAY) AS dia
                  FROM (SELECT 1 AS k UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9 UNION ALL SELECT 10 UNION ALL SELECT 11 UNION ALL SELECT 12 UNION ALL SELECT 13 UNION ALL SELECT 14 UNION ALL SELECT 15 UNION ALL SELECT 16 UNION ALL SELECT 17 UNION ALL SELECT 18 UNION ALL SELECT 19 UNION ALL SELECT 20 UNION ALL SELECT 21) n) f
         WHERE f.dia >= DATE_ADD(CURDATE(), INTERVAL p.dias DAY)
           AND EXISTS (SELECT 1 FROM horarios_veterinario hv
                        WHERE hv.veterinario_id = p.veterinario_id
                          AND hv.dia_semana = WEEKDAY(f.dia) + 1
                          AND p.hora >= hv.hora_inicio AND p.hora < hv.hora_fin)
           AND NOT EXISTS (SELECT 1 FROM feriados fe WHERE fe.fecha = f.dia AND fe.clinica_cierra = 1)
           AND NOT EXISTS (SELECT 1 FROM ausencias_veterinario a
                            WHERE a.veterinario_id = p.veterinario_id AND f.dia BETWEEN a.fecha_desde AND a.fecha_hasta)),
       p.motivo, 'Programada'
FROM (
    SELECT 1 AS mascota_id, 1 AS veterinario_id, 1 AS dias, '09:00:00' AS hora, 'Control de peso' AS motivo UNION ALL
    SELECT 2, 3,  1, '10:30:00', 'Revisión de la piel' UNION ALL
    SELECT 3, 2,  2, '14:00:00', 'Control posoperatorio' UNION ALL
    SELECT 4, 1,  2, '08:30:00', 'Vacunación anual' UNION ALL
    SELECT 5, 1,  3, '11:00:00', 'Revisión general del ave' UNION ALL
    SELECT 1, 1,  7, '15:00:00', 'Desparasitación' UNION ALL
    SELECT 3, 2,  8, '09:30:00', 'Limpieza dental' UNION ALL
    SELECT 2, 3, 10, '13:30:00', 'Control de dermatitis'
) p;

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