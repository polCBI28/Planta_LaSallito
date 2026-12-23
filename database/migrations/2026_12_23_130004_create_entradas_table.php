<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('entradas', function (Blueprint $table) {
            $table->id();
            $table->date('fecha')->index();
            $table->foreignId('inventario_id')->constrained('inventario')->restrictOnDelete();
            $table->decimal('cantidad', 12, 3);
            $table->foreignId('proveedor_id')->nullable()->constrained('proveedores')->restrictOnDelete();
            $table->foreignId('recibido_por')->constrained('users')->restrictOnDelete();
            // unique = relación 1 a 1: una entrada crea un solo lote.
            $table->foreignId('stock_id')->unique()->constrained('stock')->restrictOnDelete();
            $table->enum('tipo_documento', ['factura', 'boleta', 'ninguno'])->default('ninguno');
            $table->string('numero_documento', 30)->nullable();
            $table->string('archivo')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('entradas');
    }
};
