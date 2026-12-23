<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Letras del código: LS-I-0001 (I = Insumo).
        Schema::table('categorias', function (Blueprint $table) {
            $table->string('prefijo', 5)->nullable()->unique()->after('nombre');
        });
    }

    public function down(): void
    {
        Schema::table('categorias', function (Blueprint $table) {
            $table->dropUnique(['prefijo']);
            $table->dropColumn('prefijo');
        });
    }
};
