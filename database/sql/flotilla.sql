-- =====================================================
-- FLOTILLA INTELIGENTE: EMPLEADOS Y VEHICULOS
-- Tablas nuevas en aulaIOT. Los sensores del ESP32
-- (tabla dispositivos/lecturas) se ligan a un vehiculo
-- por medio de vehiculos.id_dispositivo.
-- Ejecutar: psql -U postgres -d aulaIOT -f flotilla.sql
-- =====================================================

CREATE TABLE IF NOT EXISTS empleados (
    id              SERIAL PRIMARY KEY,
    nombre          VARCHAR(60)  NOT NULL,
    apellidos       VARCHAR(80)  NOT NULL,
    puesto          VARCHAR(40)  NOT NULL,
    telefono        VARCHAR(15),
    correo          VARCHAR(100) UNIQUE,
    licencia        VARCHAR(2),
    licencia_vence  DATE,
    fecha_ingreso   DATE NOT NULL DEFAULT CURRENT_DATE,
    estatus         VARCHAR(20)  NOT NULL DEFAULT 'Activo'
        CHECK (estatus IN ('Activo', 'Vacaciones', 'Incapacidad', 'Baja'))
);

CREATE TABLE IF NOT EXISTS vehiculos (
    id                  SERIAL PRIMARY KEY,
    numero_economico    VARCHAR(20)  NOT NULL UNIQUE,
    placas              VARCHAR(15)  NOT NULL UNIQUE,
    marca               VARCHAR(40)  NOT NULL,
    modelo              VARCHAR(40)  NOT NULL,
    anio                INT          NOT NULL CHECK (anio BETWEEN 1990 AND 2100),
    tipo                VARCHAR(30)  NOT NULL,
    color               VARCHAR(30),
    capacidad_tanque_l  NUMERIC(6,1) NOT NULL DEFAULT 60,
    kilometraje         INT          NOT NULL DEFAULT 0 CHECK (kilometraje >= 0),
    estatus             VARCHAR(20)  NOT NULL DEFAULT 'Disponible'
        CHECK (estatus IN ('En ruta', 'Disponible', 'Mantenimiento', 'Fuera de servicio')),
    ruta                VARCHAR(120),
    id_empleado         INT UNIQUE REFERENCES empleados(id)    ON DELETE SET NULL,
    id_dispositivo      INT UNIQUE REFERENCES dispositivos(id) ON DELETE SET NULL,
    fecha_alta          DATE NOT NULL DEFAULT CURRENT_DATE
);

-- DATOS DE EJEMPLO (solo si las tablas estan vacias)
INSERT INTO empleados (nombre, apellidos, puesto, telefono, correo, licencia, licencia_vence, fecha_ingreso, estatus)
SELECT * FROM (VALUES
    ('Andrés',    'Morales Vega',     'Conductor',            '4421002030', 'andres.morales@flotilla.mx',   'C', DATE '2028-03-14', DATE '2019-02-11', 'Activo'),
    ('Daniela',   'Ruiz Herrera',     'Conductora',           '4421002031', 'daniela.ruiz@flotilla.mx',     'B', DATE '2027-09-30', DATE '2021-06-01', 'Activo'),
    ('Ricardo',   'Salinas Ortega',   'Conductor',            '4421002032', 'ricardo.salinas@flotilla.mx',  'E', DATE '2027-01-20', DATE '2018-10-15', 'Activo'),
    ('Fernanda',  'Castro Jiménez',   'Conductora',           '4421002033', 'fernanda.castro@flotilla.mx',  'B', DATE '2026-12-28', DATE '2022-03-07', 'Activo'),
    ('Héctor',    'Navarro Luna',     'Conductor',            '4421002034', 'hector.navarro@flotilla.mx',   'C', DATE '2026-10-05', DATE '2020-08-24', 'Vacaciones'),
    ('Sofía',     'Mendoza Ríos',     'Supervisora de flota', '4421002035', 'sofia.mendoza@flotilla.mx',    NULL, NULL,             DATE '2017-05-02', 'Activo'),
    ('Óscar',     'Delgado Paredes',  'Mecánico',             '4421002036', 'oscar.delgado@flotilla.mx',    NULL, NULL,             DATE '2020-01-13', 'Activo')
) AS v
WHERE NOT EXISTS (SELECT 1 FROM empleados);

INSERT INTO vehiculos (numero_economico, placas, marca, modelo, anio, tipo, color, capacidad_tanque_l, kilometraje, estatus, ruta, id_empleado, id_dispositivo)
SELECT v.eco, v.placas, v.marca, v.modelo, v.anio, v.tipo, v.color, v.tanque, v.km, v.estatus, v.ruta,
       (SELECT id FROM empleados WHERE correo = v.correo),
       (SELECT id FROM dispositivos WHERE codigo = v.disp)
FROM (VALUES
    ('ECO-101', 'QRO-482-A', 'Nissan',  'NP300',    2022, 'Camioneta', 'Blanco', 80.0,  48210, 'En ruta',       'Querétaro → San Juan del Río', 'andres.morales@flotilla.mx',  'ESP32-Aula-01'),
    ('ECO-102', 'QRO-517-B', 'Toyota',  'Hilux',    2021, 'Camioneta', 'Gris',   80.0,  77940, 'En ruta',       'Querétaro → Celaya',           'daniela.ruiz@flotilla.mx',    NULL),
    ('ECO-103', 'QRO-630-C', 'Isuzu',   'ELF 600',  2020, 'Carga',     'Blanco', 140.0, 120455,'En ruta',       'Querétaro → León',             'ricardo.salinas@flotilla.mx', NULL),
    ('ECO-104', 'QRO-744-D', 'Ford',    'Transit',  2023, 'Van',       'Azul',   95.0,  30120, 'Disponible',    NULL,                           'fernanda.castro@flotilla.mx', NULL),
    ('ECO-105', 'QRO-859-E', 'Nissan',  'Versa',    2022, 'Automóvil', 'Rojo',   41.0,  44960, 'Mantenimiento', NULL,                           NULL,                          NULL)
) AS v(eco, placas, marca, modelo, anio, tipo, color, tanque, km, estatus, ruta, correo, disp)
WHERE NOT EXISTS (SELECT 1 FROM vehiculos);
