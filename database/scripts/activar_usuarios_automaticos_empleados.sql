-- Ejecutar una vez en el SQL Editor de Supabase.
-- Crea usuarios automáticamente al insertar empleados y recupera las cuentas
-- faltantes del lote de identificaciones 1002003001 a 1002003030.
BEGIN;

CREATE EXTENSION IF NOT EXISTS pgcrypto;
SET LOCAL search_path = pg_catalog, public, extensions;

CREATE OR REPLACE FUNCTION public.crear_usuario_desde_empleado()
RETURNS trigger
LANGUAGE plpgsql
SET search_path = pg_catalog, public, extensions
AS $$
DECLARE
    usuario_id bigint;
    tipo_modelo text := concat('App', chr(92), 'Models', chr(92), 'User');
BEGIN
    IF NOT EXISTS (SELECT 1 FROM roles WHERE id = NEW.codigocargo AND guard_name = 'web') THEN
        RAISE EXCEPTION 'No existe el cargo web % para el empleado %', NEW.codigocargo, NEW.nro_identificacion;
    END IF;

    SELECT id INTO usuario_id
    FROM users
    WHERE email = NEW.email
    ORDER BY id
    LIMIT 1;

    IF usuario_id IS NULL THEN
        INSERT INTO users (
            name, email, username, password, must_change_password,
            created_at, updated_at
        ) VALUES (
            NEW.nombreemp || ' ' || NEW.apellidoemp,
            NEW.email,
            NEW.email,
            crypt(NEW.nro_identificacion, gen_salt('bf', 12)),
            true,
            now(),
            now()
        )
        RETURNING id INTO usuario_id;
    END IF;

    DELETE FROM model_has_roles
    WHERE model_type = tipo_modelo AND model_id = usuario_id;

    INSERT INTO model_has_roles (role_id, model_type, model_id)
    VALUES (NEW.codigocargo, tipo_modelo, usuario_id);

    RETURN NEW;
END;
$$;

DROP TRIGGER IF EXISTS trg_crear_usuario_empleado ON empleados;

CREATE TRIGGER trg_crear_usuario_empleado
AFTER INSERT ON empleados
FOR EACH ROW
EXECUTE FUNCTION public.crear_usuario_desde_empleado();

DO $$
DECLARE
    empleado record;
    usuario_id bigint;
    tipo_modelo text := concat('App', chr(92), 'Models', chr(92), 'User');
BEGIN
    FOR empleado IN
        SELECT * FROM empleados
        WHERE nro_identificacion IN (
            SELECT (1002003000 + n)::text FROM generate_series(1, 30) AS n
        )
        ORDER BY nro_identificacion
    LOOP
        IF NOT EXISTS (SELECT 1 FROM roles WHERE id = empleado.codigocargo AND guard_name = 'web') THEN
            RAISE EXCEPTION 'No existe el cargo web % para el empleado %', empleado.codigocargo, empleado.nro_identificacion;
        END IF;

        SELECT id INTO usuario_id
        FROM users
        WHERE email = empleado.email
        ORDER BY id
        LIMIT 1;

        IF usuario_id IS NULL THEN
            INSERT INTO users (
                name, email, username, password, must_change_password,
                created_at, updated_at
            ) VALUES (
                empleado.nombreemp || ' ' || empleado.apellidoemp,
                empleado.email,
                empleado.email,
                crypt(empleado.nro_identificacion, gen_salt('bf', 12)),
                true,
                now(),
                now()
            )
            RETURNING id INTO usuario_id;
        END IF;

        INSERT INTO model_has_roles (role_id, model_type, model_id)
        VALUES (empleado.codigocargo, tipo_modelo, usuario_id)
        ON CONFLICT DO NOTHING;
    END LOOP;
END;
$$;

COMMIT;

SELECT
    COUNT(DISTINCT e.nro_identificacion) AS empleados_del_lote,
    COUNT(DISTINCT u.id) AS usuarios_del_lote
FROM empleados e
LEFT JOIN users u ON u.email = e.email
WHERE e.nro_identificacion IN (
    SELECT (1002003000 + n)::text FROM generate_series(1, 30) AS n
);
