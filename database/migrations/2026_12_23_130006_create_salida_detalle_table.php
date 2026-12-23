<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('salida_detalle', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salida_id')->constrained('salidas')->cascadeOnDelete();
            $table->foreignId('stock_id')->constrained('stock')->restrictOnDelete();
            $table->decimal('cantidad', 12, 3);

            $table->unique(['salida_id', 'stock_id']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('salida_detalle');
    }
};
