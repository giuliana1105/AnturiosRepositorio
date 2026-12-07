<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tipo_nota', function (Blueprint $table) {
            $table->string('nro_identificacion')->nullable()->change();
            $table->foreignId('solicitante_usuario_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('solicitante_nombre')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tipo_nota', function (Blueprint $table) {
            $table->dropConstrainedForeignId('solicitante_usuario_id');
            $table->dropColumn('solicitante_nombre');
        });
    }
};
