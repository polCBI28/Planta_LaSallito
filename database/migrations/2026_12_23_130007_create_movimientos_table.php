<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movimientos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_id')->constrained('stock')->restrictOnDelete();
            $table->date('fecha');
            $table->enum('tipo', ['entrada', 'salida']);
            $table->decimal('cantidad', 12, 3);
            $table->decimal('saldo', 12, 3);
            $table->string('detalle', 150)->nullable();
            $table->foreignId('usuario_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movimientos');
    }
};
