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
        Schema::table('asignacion_encuestas', function (Blueprint $table) {
            $table->integer('objetivo')->default(1)->comment('Cantidad de encuestas que debe completar')->after('usuario_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('asignacion_encuestas', function (Blueprint $table) {
            $table->dropColumn('objetivo');
        });
    }
};
