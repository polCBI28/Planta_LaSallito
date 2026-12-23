<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventario_id')->constrained('inventario')->restrictOnDelete();
            $table->string('lote', 10);
            $table->decimal('cantidad_actual', 12, 3);
            $table->date('fecha_vencimiento')->nullable();

            // El mismo producto no puede tener dos lotes L001.
            $table->unique(['inventario_id', 'lote']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock');
    }
};
