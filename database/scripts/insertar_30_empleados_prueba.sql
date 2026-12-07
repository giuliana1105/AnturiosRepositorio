-- PostgreSQL / Supabase. Para activar la creación automática de usuarios
-- y recuperar este lote si ya fue insertado, ejecutar una vez:
-- database/scripts/activar_usuarios_automaticos_empleados.sql
-- Identificaciones de prueba: 1002003001 a 1002003030.
BEGIN;

DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM bodegas WHERE idbodega = 64) THEN
        RAISE EXCEPTION 'No existe la bodega 64.';
    END IF;

    IF NOT EXISTS (SELECT 1 FROM roles WHERE id = 3 AND name = 'Vendedor') THEN
        RAISE EXCEPTION 'El cargo 3 no corresponde al rol Vendedor.';
    END IF;

    IF EXISTS (
        SELECT 1
        FROM empleados
        WHERE nro_identificacion IN (
            SELECT (1002003000 + n)::text FROM generate_series(1, 30) AS n
        )
        OR email IN (
            SELECT 'empleado.prueba' || lpad(n::text, 2, '0') || '@example.com'
            FROM generate_series(1, 30) AS n
        )
    ) THEN
        RAISE EXCEPTION 'Ya existe una identificación o correo del lote de prueba.';
    END IF;
END $$;

INSERT INTO empleados (
    nro_identificacion,
    nombreemp,
    apellidoemp,
    email,
    nro_telefono,
    direccionemp,
    idbodega,
    tipo_identificacion,
    codigocargo,
    created_at,
    updated_at
)
SELECT
    (1002003000 + datos.n)::text,
    datos.nombre,
    datos.apellido,
    'empleado.prueba' || lpad(datos.n::text, 2, '0') || '@example.com',
    '0999' || lpad(datos.n::text, 6, '0'),
    'Calle de Prueba ' || datos.n || ', Ibarra',
    64,
    'Cedula',
    3,
    NOW(),
    NOW()
FROM (VALUES
    ( 1, 'Ana',       'Mora'),
    ( 2, 'Luis',      'Paredes'),
    ( 3, 'Carla',     'Vega'),
    ( 4, 'Diego',     'Salazar'),
    ( 5, 'Paola',     'Reyes'),
    ( 6, 'Marco',     'Cruz'),
    ( 7, 'Elena',     'Torres'),
    ( 8, 'Javier',    'Rojas'),
    ( 9, 'Sofia',     'Castro'),
    (10, 'Andres',    'Flores'),
    (11, 'Diana',     'Ortiz'),
    (12, 'Mateo',     'Guerrero'),
    (13, 'Lucia',     'Medina'),
    (14, 'Pedro',     'Vargas'),
    (15, 'Valeria',   'Herrera'),
    (16, 'Nicolas',   'Romero'),
    (17, 'Gabriela',  'Navarro'),
    (18, 'Fernando',  'Aguilar'),
    (19, 'Camila',    'Suarez'),
    (20, 'Ricardo',   'Mendoza'),
    (21, 'Mariana',   'Cabrera'),
    (22, 'Daniel',    'Cordero'),
    (23, 'Isabel',    'Ortega'),
    (24, 'Esteban',   'Morales'),
    (25, 'Natalia',   'Acosta'),
    (26, 'Sebastian', 'Lara'),
    (27, 'Patricia',  'Espinoza'),
    (28, 'Cristian',  'Jimenez'),
    (29, 'Andrea',    'Valencia'),
    (30, 'Miguel',    'Benitez')
) AS datos(n, nombre, apellido);

COMMIT;

SELECT COUNT(*) AS empleados_del_lote
FROM empleados
WHERE nro_identificacion BETWEEN '1002003001' AND '1002003030';
