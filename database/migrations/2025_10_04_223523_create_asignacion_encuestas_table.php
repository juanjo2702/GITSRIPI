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
        Schema::create('asignacion_encuestas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('encuesta_id')->constrained('encuestas')->cascadeOnDelete();
            $t->foreignId('usuario_id')->constrained('usuarios')->cascadeOnDelete(); // aplicador
            $t->boolean('estado')->default(true);
            $t->timestamps();
            $t->unique(['encuesta_id','usuario_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('asignacion_encuestas');
    }
};