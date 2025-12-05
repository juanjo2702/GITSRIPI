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
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->foreignId('rol_id')->constrained('rols');
            $t->string('nombres');
            $t->string('apellidos');
            $t->string('usuario')->unique();
            $t->string('password');
            $t->string('sus')->nullable();
            $t->boolean('estado')->default(1);
            $t->rememberToken();
            $t->timestamps();
            $t->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
