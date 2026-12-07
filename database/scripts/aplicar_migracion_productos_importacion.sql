-- Equivalente SQL de 2026_12_01_000000_expand_product_import_fields.
-- Ejecutar una vez en la misma base PostgreSQL donde se cargara el inventario.

BEGIN;

DO $$
BEGIN
    IF to_regclass('public.productos') IS NULL THEN
        RAISE EXCEPTION 'No existe la tabla public.productos.';
    END IF;

    IF to_regclass('public.migrations') IS NULL THEN
        RAISE EXCEPTION 'No existe la tabla public.migrations de Laravel.';
    END IF;
END
$$;

ALTER TABLE public.productos
    ALTER COLUMN nombre TYPE VARCHAR(255);

CREATE OR REPLACE FUNCTION public.validar_producto()
RETURNS TRIGGER AS $$
BEGIN
    IF NEW.codigo !~ '^[A-Za-z0-9._-]{1,10}$' THEN
        RAISE EXCEPTION 'El codigo del producto solo puede contener letras, numeros, punto, guion o guion bajo y no debe superar 10 caracteres.';
    END IF;

    IF NEW.nombre IS NULL OR BTRIM(NEW.nombre) = '' THEN
        RAISE EXCEPTION 'El nombre del producto es obligatorio.';
    END IF;

    IF NEW.cantidad < 0 THEN
        RAISE EXCEPTION 'La cantidad no puede ser negativa.';
    END IF;

    IF NEW.codigo IS NULL OR NEW.descripcion IS NULL OR NEW.cantidad IS NULL THEN
        RAISE EXCEPTION 'Todos los campos obligatorios deben estar llenos.';
    END IF;

    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

INSERT INTO public.migrations (migration, batch)
SELECT '2026_12_01_000000_expand_product_import_fields',
       COALESCE((SELECT MAX(batch) + 1 FROM public.migrations), 1)
WHERE NOT EXISTS (
    SELECT 1
    FROM public.migrations
    WHERE migration = '2026_12_01_000000_expand_product_import_fields'
);

COMMIT;
