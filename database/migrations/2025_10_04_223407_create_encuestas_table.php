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
        Schema::create('encuestas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('proyecto_id')->nullable()->constrained('proyectos');
            $t->foreignId('creador_id')->constrained('usuarios');
            $t->string('titulo');
            $t->text('descripcion')->nullable();
            $t->date('fechaInicio');
            $t->date('fechaFinal');
            // $t->string('version')->default('1.0');
            $t->boolean('activa')->default(true);
            $t->timestamps(); $t->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('encuestas');
    }
};
