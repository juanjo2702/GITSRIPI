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
        Schema::create('opcion_preguntas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pregunta_id')->constrained('preguntas')->cascadeOnDelete();
            $t->string('texto');
            $t->unsignedInteger('valor')->nullable(); // útil para puntajes
            $t->unsignedInteger('orden')->default(1);
            $t->timestamps(); $t->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('opcion_preguntas');
    }
};
