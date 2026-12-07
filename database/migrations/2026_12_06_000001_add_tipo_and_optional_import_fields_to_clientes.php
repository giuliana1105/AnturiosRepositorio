<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('clientes', 'tipo')) {
            Schema::table('clientes', function (Blueprint $table) {
                $table->string('tipo', 10)->nullable();
            });
        }

        Schema::table('clientes', function (Blueprint $table) {
            $table->string('apellidos', 100)->nullable()->change();
            $table->string('direccion', 255)->nullable()->change();
            $table->string('celular', 15)->nullable()->change();
        });
    }

    public function down(): void
    {
        // No volver a NOT NULL: los clientes importados pueden carecer de estos datos.
    }
};
