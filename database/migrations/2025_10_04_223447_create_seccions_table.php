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
        Schema::create('seccions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('encuesta_id')->constrained('encuestas')->cascadeOnDelete();
            $t->string('titulo');
            // $t->unsignedInteger('nro')->default(1);
            $t->unsignedInteger('orden')->default(1); 
            $t->timestamps(); $t->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('seccions');
    }
};

