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
        Schema::create('preguntas', function (Blueprint $t) {
            $t->id();
            // $t->foreignId('encuesta_id')->constrained('encuestas')->cascadeOnDelete();
            $t->foreignId('seccion_id')->nullable()->constrained('seccions')->nullOnDelete();
            $t->string('enunciado');
            $t->enum('tipo', ['text','number','single','multi','scale','date']);
            $t->boolean('obligatoria')->default(false);
            $t->unsignedInteger('orden')->default(1);
            $t->boolean('estado')->default(true);
            // Para escalas
            $t->unsignedInteger('min')->nullable();
            $t->unsignedInteger('max')->nullable();
            $t->timestamps(); $t->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('preguntas');
    }
};