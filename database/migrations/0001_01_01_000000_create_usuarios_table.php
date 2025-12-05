<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usuarios', function (Blueprint $t) {
            $t->id();

            // Relación con roles (ajusta si tu tabla es 'rols' o 'roles')
            $t->foreignId('rol_id')->constrained('rols');

            // Datos personales
            $t->string('nombres');
            $t->string('apellidos');

            // Campo principal de autenticación
            $t->string('usuario')->unique();

            // Contraseña cifrada
            $t->string('password');

            // Identificador opcional (por ejemplo, SUS u otro)
            $t->string('sus')->nullable();

            // Estado del usuario (activo/inactivo)
            $t->boolean('estado')->default(true);

            // Token de sesión (requerido por Sanctum y Auth)
            $t->rememberToken();

            $t->timestamps();
            $t->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usuarios');
    }
};
