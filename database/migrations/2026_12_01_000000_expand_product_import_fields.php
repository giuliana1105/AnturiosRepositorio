<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE productos ALTER COLUMN nombre TYPE VARCHAR(255)');

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION validar_producto()
            RETURNS TRIGGER AS $$
            BEGIN
                IF NEW.codigo !~ '^[A-Za-z0-9._-]{1,10}$' THEN
                    RAISE EXCEPTION 'El código del producto solo puede contener letras, números, punto, guion o guion bajo y no debe superar 10 caracteres.';
                END IF;

                IF NEW.nombre IS NULL OR btrim(NEW.nombre) = '' THEN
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
            SQL);
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE productos ALTER COLUMN nombre TYPE VARCHAR(50)');

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION validar_producto()
            RETURNS TRIGGER AS $$
            BEGIN
                IF NEW.codigo !~ '^[A-Za-z0-9]{1,10}$' THEN
                    RAISE EXCEPTION 'El código del producto solo puede contener letras y números y no debe superar 10 caracteres.';
                END IF;

                IF NEW.codigo !~ '[A-Za-z]' OR NEW.codigo !~ '[0-9]' THEN
                    RAISE EXCEPTION 'El código del producto debe contener al menos una letra y un número.';
                END IF;

                IF NEW.nombre !~ '^[A-Za-zÁÉÍÓÚáéíóúÑñÜü0-9 ]+$' THEN
                    RAISE EXCEPTION 'El nombre del producto solo puede contener letras, números y espacios.';
                END IF;

                IF NEW.cantidad < 0 THEN
                    RAISE EXCEPTION 'La cantidad no puede ser negativa.';
                END IF;

                IF NEW.codigo IS NULL OR NEW.nombre IS NULL OR NEW.descripcion IS NULL OR NEW.cantidad IS NULL THEN
                    RAISE EXCEPTION 'Todos los campos obligatorios deben estar llenos.';
                END IF;

                RETURN NEW;
            END;
            $$ LANGUAGE plpgsql;
            SQL);
    }
};
