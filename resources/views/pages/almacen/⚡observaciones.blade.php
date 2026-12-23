<?php

use App\Models\Observacion;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Observaciones')] class extends Component {
    use WithPagination;

    public string $buscar = '';

    public function updatedBuscar(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function observaciones()
    {
        return Observacion::with('stock.inventario', 'usuario')
            ->when($this->buscar, fn ($q) => $q->where(fn ($q) => $q
                ->where('detalle', 'like', "%{$this->buscar}%")
                ->orWhereHas('stock.inventario', fn ($q) => $q
                    ->where('descripcion', 'like', "%{$this->buscar}%")
                    ->orWhere('codigo', 'like', "%{$this->buscar}%"))))
            ->latest('fecha')->latest('id')
            ->paginate(15);
    }
}; ?>

<section class="w-full">
    <x-encabezado titulo="Observaciones" texto="Hallazgos y defectos de todos los lotes. Para agregar una, abre el kardex del lote.">
        <flux:button icon="cube" :href="route('almacen.stock')" wire:navigate>Ir a stock</flux:button>
    </x-encabezado>

    <flux:input wire:model.live.debounce.300ms="buscar" icon="magnifying-glass" placeholder="Buscar por producto o detalle" aria-label="Buscar" class="mb-4 max-w-sm" />

    <flux:table :paginate="$this->observaciones">
        <flux:table.columns>
            <flux:table.column>Fecha</flux:table.column>
            <flux:table.column>Lote</flux:table.column>
            <flux:table.column>Producto</flux:table.column>
            <flux:table.column>Detalle</flux:table.column>
            <flux:table.column>Registró</flux:table.column>
        </flux:table.columns>
        <flux:table.rows>
            @forelse ($this->observaciones as $observacion)
                <flux:table.row :key="$observacion->id">
                    <flux:table.cell>{{ $observacion->fecha->format('d/m/Y') }}</flux:table.cell>
                    <flux:table.cell class="font-mono">{{ $observacion->stock->codigoCompleto() }}</flux:table.cell>
                    <flux:table.cell variant="strong">{{ $observacion->stock->inventario->descripcion }}</flux:table.cell>
                    <flux:table.cell class="max-w-md whitespace-normal!">{{ $observacion->detalle }}</flux:table.cell>
                    <flux:table.cell>{{ $observacion->usuario->name }}</flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row><flux:table.cell colspan="5">No hay observaciones.</flux:table.cell></flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>
</section>
