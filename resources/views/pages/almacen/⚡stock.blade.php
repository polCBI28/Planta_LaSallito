<?php

use App\Models\Stock;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Stock y kardex')] class extends Component {
    use WithPagination;

    #[Url]
    public string $buscar = '';

    #[Url]
    public string $estado = 'disponibles';

    public ?int $loteId = null;
    public string $detalle = '';

    public function updated(string $campo): void
    {
        if (in_array($campo, ['buscar', 'estado'])) {
            $this->resetPage();
        }
    }

    public function verKardex(int $id): void
    {
        $this->loteId = $id;
        $this->reset('detalle');
        $this->resetValidation();
        Flux::modal('kardex')->show();
    }

    public function guardarObservacion(): void
    {
        $datos = $this->validate(['detalle' => ['required', 'string', 'max:500']]);

        Stock::findOrFail($this->loteId)->observaciones()->create([
            ...$datos,
            'fecha' => today(),
            'usuario_id' => Auth::id(),
        ]);

        $this->reset('detalle');
        unset($this->lote);
        Flux::toast(variant: 'success', text: 'Observación guardada.');
    }

    #[Computed]
    public function lotes()
    {
        $hoy = today()->toDateString();

        return Stock::with('inventario.unidad', 'inventario.categoria')
            ->withCount('observaciones')
            ->when($this->estado === 'disponibles', fn ($q) => $q->where('cantidad_actual', '>', 0))
            ->when($this->estado === 'por_vencer', fn ($q) => $q->where('cantidad_actual', '>', 0)
                ->whereDate('fecha_vencimiento', '>=', $hoy)
                ->whereDate('fecha_vencimiento', '<=', today()->addDays(30)->toDateString()))
            ->when($this->estado === 'vencidos', fn ($q) => $q->where('cantidad_actual', '>', 0)->whereDate('fecha_vencimiento', '<', $hoy))
            ->when($this->estado === 'agotados', fn ($q) => $q->where('cantidad_actual', '<=', 0))
            ->when($this->buscar, fn ($q) => $q->whereHas('inventario', fn ($q) => $q
                ->where('descripcion', 'like', "%{$this->buscar}%")
                ->orWhere('codigo', 'like', "%{$this->buscar}%")))
            ->orderBy('inventario_id')->orderBy('id')
            ->paginate(15);
    }

    #[Computed]
    public function lote(): ?Stock
    {
        return $this->loteId
            ? Stock::with([
                'inventario.unidad',
                'entrada.proveedor',
                'movimientos' => fn ($q) => $q->with('usuario')->orderBy('id'),
                'observaciones' => fn ($q) => $q->with('usuario')->latest('id'),
            ])->find($this->loteId)
            : null;
    }
}; ?>

<section class="w-full">
    <x-encabezado titulo="Stock y kardex" texto="Lo que queda ahora de cada lote. Abre el kardex para ver todo lo que entró y salió." />

    <div class="mb-4 grid gap-3 sm:grid-cols-2 lg:max-w-2xl">
        <flux:input wire:model.live.debounce.300ms="buscar" icon="magnifying-glass" placeholder="Buscar por código o nombre" aria-label="Buscar" />
        <flux:select wire:model.live="estado" aria-label="Estado">
            <flux:select.option value="disponibles">Con stock</flux:select.option>
            <flux:select.option value="por_vencer">Por vencer (30 días)</flux:select.option>
            <flux:select.option value="vencidos">Vencidos</flux:select.option>
            <flux:select.option value="agotados">Agotados</flux:select.option>
            <flux:select.option value="todos">Todos</flux:select.option>
        </flux:select>
    </div>

    <flux:table :paginate="$this->lotes">
        <flux:table.columns>
            <flux:table.column>Lote</flux:table.column>
            <flux:table.column>Producto</flux:table.column>
            <flux:table.column>Cantidad actual</flux:table.column>
            <flux:table.column>Vence</flux:table.column>
            <flux:table.column>Estado</flux:table.column>
            <flux:table.column></flux:table.column>
        </flux:table.columns>
        <flux:table.rows>
            @forelse ($this->lotes as $fila)
                <flux:table.row :key="$fila->id">
                    <flux:table.cell class="font-mono">{{ $fila->codigoCompleto() }}</flux:table.cell>
                    <flux:table.cell variant="strong">{{ $fila->inventario->descripcion }}</flux:table.cell>
                    <flux:table.cell><x-cantidad :valor="$fila->cantidad_actual" :unidad="$fila->inventario->unidad->abreviatura" /></flux:table.cell>
                    <flux:table.cell>{{ $fila->fecha_vencimiento?->format('d/m/Y') ?? '—' }}</flux:table.cell>
                    <flux:table.cell><x-estado-lote :lote="$fila" /></flux:table.cell>
                    <flux:table.cell align="end">
                        <flux:button size="sm" variant="ghost" icon="list-bullet" wire:click="verKardex({{ $fila->id }})">Kardex{{ $fila->observaciones_count ? ' · '.$fila->observaciones_count.' obs.' : '' }}</flux:button>
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row><flux:table.cell colspan="6">No hay lotes para mostrar.</flux:table.cell></flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>

    <flux:modal name="kardex" class="w-full max-w-3xl">
        @if ($this->lote)
            <div class="space-y-5">
                <div>
                    <flux:heading size="lg">Kardex de {{ $this->lote->inventario->descripcion }}</flux:heading>
                    <flux:text class="mt-1">
                        <span class="font-mono">{{ $this->lote->codigoCompleto() }}</span>
                        · Proveedor: {{ $this->lote->entrada?->proveedor?->nombre ?? 'sin registrar' }}
                        · Quedan <x-cantidad class="font-medium" :valor="$this->lote->cantidad_actual" :unidad="$this->lote->inventario->unidad->abreviatura" />
                    </flux:text>
                </div>

                <flux:table>
                    <flux:table.columns>
                        <flux:table.column>Fecha</flux:table.column>
                        <flux:table.column>Tipo</flux:table.column>
                        <flux:table.column>Detalle</flux:table.column>
                        <flux:table.column>Cantidad</flux:table.column>
                        <flux:table.column>Saldo</flux:table.column>
                        <flux:table.column>Registró</flux:table.column>
                    </flux:table.columns>
                    <flux:table.rows>
                        @foreach ($this->lote->movimientos as $movimiento)
                            <flux:table.row :key="'m'.$movimiento->id">
                                <flux:table.cell>{{ $movimiento->fecha->format('d/m/Y') }}</flux:table.cell>
                                <flux:table.cell><flux:badge size="sm" :color="$movimiento->tipo === 'entrada' ? 'green' : 'amber'">{{ ucfirst($movimiento->tipo) }}</flux:badge></flux:table.cell>
                                <flux:table.cell>{{ $movimiento->detalle }}</flux:table.cell>
                                <flux:table.cell>{{ $movimiento->tipo === 'entrada' ? '+' : '−' }}<x-cantidad :valor="$movimiento->cantidad" /></flux:table.cell>
                                <flux:table.cell variant="strong"><x-cantidad :valor="$movimiento->saldo" /></flux:table.cell>
                                <flux:table.cell>{{ $movimiento->usuario->name }}</flux:table.cell>
                            </flux:table.row>
                        @endforeach
                    </flux:table.rows>
                </flux:table>

                <div>
                    <flux:heading class="mb-2">Observaciones</flux:heading>
                    @forelse ($this->lote->observaciones as $observacion)
                        <flux:text wire:key="o{{ $observacion->id }}" class="border-b border-zinc-200 py-2 dark:border-zinc-700">
                            {{ $observacion->fecha->format('d/m/Y') }} · {{ $observacion->detalle }} ({{ $observacion->usuario->name }})
                        </flux:text>
                    @empty
                        <flux:text>Este lote no tiene observaciones.</flux:text>
                    @endforelse
                </div>

                <form wire:submit="guardarObservacion" class="space-y-3">
                    <flux:textarea wire:model="detalle" label="Nueva observación" rows="2" placeholder="Hallazgo o defecto del lote" />
                    <div class="flex justify-end gap-2">
                        <flux:modal.close><flux:button variant="ghost">Cerrar</flux:button></flux:modal.close>
                        <flux:button type="submit" variant="primary">Guardar observación</flux:button>
                    </div>
                </form>
            </div>
        @endif
    </flux:modal>
</section>
