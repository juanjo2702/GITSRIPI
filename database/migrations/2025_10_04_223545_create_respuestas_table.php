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
        Schema::create('respuestas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('envio_id')->constrained('envios')->cascadeOnDelete();
            $t->foreignId('pregunta_id')->constrained('preguntas')->cascadeOnDelete();
            // Valores flexibles según tipo
            $t->text('valor_texto')->nullable();
            $t->decimal('valor_num', 12, 4)->nullable();
            $t->unsignedInteger('valor_escala')->nullable();
            $t->timestamps();
            $t->unique(['envio_id','pregunta_id']); // una respuesta por pregunta
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('respuestas');
    }
};
