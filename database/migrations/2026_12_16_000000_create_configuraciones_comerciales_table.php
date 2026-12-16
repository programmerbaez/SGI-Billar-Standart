<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('configuraciones_comerciales', function (Blueprint $table) {
            $table->unsignedBigInteger('id')->primary();
            $table->string('nombre_comercial', 120)->default('SGI Billar');
            $table->string('logo_path')->nullable();
            $table->string('tema_predeterminado', 10)->default('auto');
            $table->string('color_acento', 10)->default('azul');
            $table->string('comprobante_direccion')->nullable();
            $table->string('comprobante_telefono', 40)->nullable();
            $table->string('comprobante_mensaje', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('configuraciones_comerciales');
    }
};
