<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('preguntas', function (Blueprint $table) {
            $table->json('configuracion')->nullable()->after('max');
            // Modificar el enum es dependiente de la base de datos.
            // Para MySQL/MariaDB podemos usar DB::statement
            // O simplemente cambiar la columna a string si queremos flexibilidad,
            // pero intentaremos mantener el enum extendiéndolo.
        });

        // Extender el enum 'tipo'
        DB::statement("ALTER TABLE preguntas MODIFY COLUMN tipo ENUM('text','number','single','multi','scale','date','matrix')");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('preguntas', function (Blueprint $table) {
            $table->dropColumn('configuracion');
        });

        // Revertir el enum (Cuidado: si hay datos 'matrix' esto fallará o los truncará)
        // DB::statement("ALTER TABLE preguntas MODIFY COLUMN tipo ENUM('text','number','single','multi','scale','date')");
    }
};
