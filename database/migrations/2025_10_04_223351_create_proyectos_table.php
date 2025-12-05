<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up() {
        Schema::create('proyectos', function (Blueprint $t) {
            $t->id();
            $t->string('titulo');
            $t->text('descripcion')->nullable();
            $t->date('fecha_inicio')->nullable();
            $t->date('fecha_fin')->nullable();
            $t->enum('estado', ['inicio','en curso','concluido','pausado'])->default('inicio');
            $t->foreignId('responsable_id')->nullable()->constrained('usuarios');
            $t->timestamps(); $t->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('proyectos');
    }
};
