<?php

use Illuminate\Support\Facades\Route;

// Primera fase: almacén de insumos.
Route::middleware(['auth'])->prefix('almacen')->name('almacen.')->group(function () {
    Route::livewire('inventario', 'pages::almacen.inventario')->name('inventario');
    Route::livewire('entradas', 'pages::almacen.entradas')->name('entradas');
    Route::livewire('stock', 'pages::almacen.stock')->name('stock');
    Route::livewire('salidas', 'pages::almacen.salidas')->name('salidas');
    Route::livewire('observaciones', 'pages::almacen.observaciones')->name('observaciones');
    Route::livewire('proveedores', 'pages::almacen.proveedores')->name('proveedores');
    Route::livewire('configuracion', 'pages::almacen.configuracion')->name('configuracion');
});
