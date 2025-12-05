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
        Schema::create('envios', function (Blueprint $t) {
            $t->id();
            $t->foreignId('encuesta_id')->constrained('encuestas')->cascadeOnDelete();
            $t->foreignId('aplicador_id')->nullable()->constrained('usuarios')->nullOnDelete();
            // Datos del respondente (puede ser anónimo)
            // $t->string('respondente_codigo')->nullable();
            // $t->string('respondente_nombre')->nullable();
            // $t->unsignedInteger('respondente_edad')->nullable();
            // Geo y metadatos
            $t->decimal('lat', 10, 7)->nullable();
            $t->decimal('lng', 10, 7)->nullable();
            // $t->decimal('precision_m', 8, 2)->nullable();
            // $t->timestamp('iniciado_en')->nullable();
            // $t->timestamp('finalizado_en')->nullable();
            // $t->json('metadata')->nullable(); // ip_publica, dispositivo, etc.
            $t->timestamps(); 
            $t->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('envios');
    }
};