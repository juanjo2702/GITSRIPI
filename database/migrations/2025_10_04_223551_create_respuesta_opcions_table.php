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
        Schema::create('respuesta_opciones', function (Blueprint $t) {
            $t->id();
            $t->foreignId('respuesta_id')->constrained('respuestas')->cascadeOnDelete();
            $t->foreignId('opcion_pregunta_id')->constrained('opcion_preguntas')->cascadeOnDelete();
            $t->timestamps();
            $t->unique(['respuesta_id','opcion_pregunta_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('respuesta_opcions');
    }
};
