-- Ejecutar en el SQL Editor de Supabase antes de usar el nuevo formulario.
ALTER TABLE public.clientes
    ADD COLUMN IF NOT EXISTS tipo varchar(10);

-- Los clientes anteriores conservan la clasificación que mostraba el sistema.
UPDATE public.clientes
SET tipo = CASE
    WHEN nombre_empresa IS NOT NULL AND btrim(nombre_empresa) <> '' THEN 'Jurídica'
    ELSE 'Natural'
END
WHERE tipo IS NULL;

-- El Excel no trae apellidos separados y puede omitir teléfono o dirección.
ALTER TABLE public.clientes
    ALTER COLUMN apellidos DROP NOT NULL,
    ALTER COLUMN direccion DROP NOT NULL,
    ALTER COLUMN celular DROP NOT NULL;

DO $$
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM pg_constraint
        WHERE conname = 'clientes_tipo_valido'
          AND conrelid = 'public.clientes'::regclass
    ) THEN
        ALTER TABLE public.clientes
            ADD CONSTRAINT clientes_tipo_valido CHECK (tipo IN ('Natural', 'Jurídica'));
    END IF;
END $$;
