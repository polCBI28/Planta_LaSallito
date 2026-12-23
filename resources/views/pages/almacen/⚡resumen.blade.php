<?php

use App\Models\Entrada;
use App\Models\Inventario;
use App\Models\Movimiento;
use App\Models\Salida;
use App\Models\Stock;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component {
    #[Computed]
    public function tarjetas(): array
    {
        $hoy = today()->toDateString();
        $conStock = fn () => Stock::where('cantidad_actual', '>', 0);

        return [
            ['Productos en inventario', Inventario::count(), route('almacen.inventario')],
            ['Entradas de hoy', Entrada::whereDate('fecha', $hoy)->count(), route('almacen.entradas')],
            ['Salidas de hoy', Salida::whereDate('fecha', $hoy)->count(), route('almacen.salidas')],
            ['Lotes por vencer (30 días)', $conStock()->whereDate('fecha_vencimiento', '>=', $hoy)->whereDate('fecha_vencimiento', '<=', today()->addDays(30)->toDateString())->count(), route('almacen.stock', ['estado' => 'por_vencer'])],
            ['Lotes vencidos con stock', $conStock()->whereDate('fecha_vencimiento', '<', $hoy)->count(), route('almacen.stock', ['estado' => 'vencidos'])],
        ];
    }

    #[Computed]
    public function movimientos()
    {
        return Movimiento::with('stock.inventario.unidad', 'usuario')->latest('id')->limit(8)->get();
    }
}; ?>

<section class="w-full">
    <x-encabezado titulo="Inicio" texto="Resumen del almacén.">
        <flux:button icon="archive-box-arrow-down" :href="route('almacen.entradas')" wire:navigate>Entradas</flux:button>
        <flux:button icon="arrow-up-tray" :href="route('almacen.salidas')" wire:navigate>Salidas</flux:button>
    </x-encabezado>

    <div class="mb-8 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
        @foreach ($this->tarjetas as [$titulo, $numero, $ruta])
            <a href="{{ $ruta }}" wire:navigate class="rounded-lg border border-zinc-200 p-4 hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-700/40">
                <flux:text size="sm">{{ $titulo }}</flux:text>
                <div class="mt-1 text-2xl font-medium tabular-nums">{{ $numero }}</div>
            </a>
        @endforeach
    </div>

    <flux:heading size="lg" class="mb-2">Últimos movimientos</flux:heading>
    <flux:table>
        <flux:table.columns>
            <flux:table.column>Fecha</flux:table.column>
            <flux:table.column>Tipo</flux:table.column>
            <flux:table.column>Producto</flux:table.column>
            <flux:table.column>Cantidad</flux:table.column>
            <flux:table.column>Registró</flux:table.column>
        </flux:table.columns>
        <flux:table.rows>
            @forelse ($this->movimientos as $movimiento)
                <flux:table.row :key="$movimiento->id">
                    <flux:table.cell>{{ $movimiento->fecha->format('d/m/Y') }}</flux:table.cell>
                    <flux:table.cell><flux:badge size="sm" :color="$movimiento->tipo === 'entrada' ? 'green' : 'amber'">{{ ucfirst($movimiento->tipo) }}</flux:badge></flux:table.cell>
                    <flux:table.cell variant="strong">{{ $movimiento->stock->inventario->descripcion }} <span class="font-mono text-xs font-normal">{{ $movimiento->stock->lote }}</span></flux:table.cell>
                    <flux:table.cell><x-cantidad :valor="$movimiento->cantidad" :unidad="$movimiento->stock->inventario->unidad->abreviatura" /></flux:table.cell>
                    <flux:table.cell>{{ $movimiento->usuario->name }}</flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row><flux:table.cell colspan="5">Todavía no hay movimientos.</flux:table.cell></flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>
</section>
