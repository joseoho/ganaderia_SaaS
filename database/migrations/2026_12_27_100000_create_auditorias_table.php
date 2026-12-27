<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bitacora de cambios: quien creo, cambio o borro cada registro importante.
 *
 * Sin claves foraneas a proposito: la bitacora tiene que sobrevivir aunque se
 * borre el registro o la cuenta que lo hizo (por eso se guarda el nombre).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('auditorias')) {
            return;
        }

        Schema::create('auditorias', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('inquilino_id')->nullable()->index();
            $table->unsignedBigInteger('usuario_id')->nullable()->index();
            $table->string('usuario_nombre', 120)->nullable();
            $table->string('accion', 20);                 // creado | actualizado | eliminado
            $table->string('modelo', 80);                 // Animal, Compra, User...
            $table->unsignedBigInteger('modelo_id')->nullable();
            $table->string('descripcion', 255)->nullable();
            $table->json('cambios')->nullable();          // antes/despues por campo
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->nullable()->index();

            $table->index(['modelo', 'modelo_id']);
            $table->index(['inquilino_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auditorias');
    }
};
