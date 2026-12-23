<?php

use App\Models\Salida;
use App\Models\Stock;
use App\Models\User;
use App\Services\AlmacenService;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Salidas a producción')] class extends Component {
    use WithPagination;

    public string $desde = '';
    public string $hasta = '';

    public string $fecha = '';
    public string $entregado_por = '';
    public string $recibido_por = '';
    public string $observacion = '';

    /** @var array<int, array{stock_id: string, cantidad: string}> */
    public array $lineas = [];

    public function updated(string $campo): void
    {
        if (in_array($campo, ['desde', 'hasta'])) {
            $this->resetPage();
        }
    }

    public function nueva(): void
    {
        $this->reset('observacion', 'recibido_por', 'lineas');
        $this->fecha = today()->toDateString();
        $this->entregado_por = (string) Auth::id();
        $this->agregarLinea();
        $this->resetValidation();
        Flux::modal('salida')->show();
    }

    public function agregarLinea(): void
    {
        $this->lineas[] = ['stock_id' => '', 'cantidad' => ''];
    }

    public function quitarLinea(int $i): void
    {
        unset($this->lineas[$i]);
        $this->lineas = array_values($this->lineas);
        $this->resetValidation();
    }

    public function guardar(AlmacenService $almacen): void
    {
        $datos = $this->validate([
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'entregado_por' => ['required', 'exists:users,id'],
            'recibido_por' => ['required', 'exists:users,id'],
            'observacion' => ['nullable', 'string', 'max:500'],
            'lineas' => ['required', 'array', 'min:1'],
            'lineas.*.stock_id' => ['required', 'distinct', 'exists:stock,id'],
            'lineas.*.cantidad' => ['required', 'numeric', 'decimal:0,3', 'gt:0', 'max:99999999'],
        ]);

        $datos['observacion'] = $datos['observacion'] ?: null;

        $salida = $almacen->registrarSalida($datos, $datos['lineas'], Auth::user());

        unset($this->lotes);
        Flux::modal('salida')->close();
        Flux::toast(variant: 'success', text: "Salida N° {$salida->id} guardada. El stock ya se descontó.");
    }

    #[Computed]
    public function salidas()
    {
        return Salida::with('entregador', 'receptor', 'detalles.stock.inventario.unidad')
            ->when($this->desde, fn ($q) => $q->whereDate('fecha', '>=', $this->desde))
            ->when($this->hasta, fn ($q) => $q->whereDate('fecha', '<=', $this->hasta))
            ->latest('fecha')->latest('id')
            ->paginate(15);
    }

    /**
     * Lotes con stock. Primero el que vence antes, para usarlo primero.
     */
    #[Computed]
    public function lotes()
    {
        return Stock::with('inventario.unidad')
            ->where('cantidad_actual', '>', 0)
            ->get()
            ->sortBy(fn (Stock $lote) => [
                $lote->inventario->descripcion,
                $lote->fecha_vencimiento?->toDateString() ?? '9999-12-31',
                $lote->id,
            ])
            ->keyBy('id');
    }

    #[Computed]
    public function usuarios()
    {
        return User::orderBy('name')->get();
    }
}; ?>

<section class="w-full">
    <x-encabezado titulo="Salidas a producción" texto="Lo que el almacén entrega a producción. Una salida puede llevar varios lotes.">
        <flux:button variant="primary" icon="plus" wire:click="nueva">Registrar salida</flux:button>
    </x-encabezado>

    <div class="mb-6 flex flex-wrap items-end gap-3">
        <flux:input type="date" wire:model.live="desde" label="Desde" class="w-40!" />
        <flux:input type="date" wire:model.live="hasta" label="Hasta" class="w-40!" />
    </div>

    <flux:table :paginate="$this->salidas">
        <flux:table.columns>
            <flux:table.column>N°</flux:table.column>
            <flux:table.column>Fecha</flux:table.column>
            <flux:table.column>Lotes entregados</flux:table.column>
            <flux:table.column>Entregó</flux:table.column>
            <flux:table.column>Recibió</flux:table.column>
            <flux:table.column>Observación</flux:table.column>
        </flux:table.columns>
        <flux:table.rows>
            @forelse ($this->salidas as $salida)
                <flux:table.row :key="$salida->id">
                    <flux:table.cell>{{ $salida->id }}</flux:table.cell>
                    <flux:table.cell>{{ $salida->fecha->format('d/m/Y') }}</flux:table.cell>
                    <flux:table.cell>
                        @foreach ($salida->detalles as $detalle)
                            <div wire:key="d{{ $detalle->id }}">
                                <span class="font-medium text-zinc-800 dark:text-white">{{ $detalle->stock->inventario->descripcion }}</span>
                                <x-cantidad :valor="$detalle->cantidad" :unidad="$detalle->stock->inventario->unidad->abreviatura" />
                                <span class="font-mono text-xs">{{ $detalle->stock->codigoCompleto() }}</span>
                            </div>
                        @endforeach
                    </flux:table.cell>
                    <flux:table.cell>{{ $salida->entregador->name }}</flux:table.cell>
                    <flux:table.cell>{{ $salida->receptor->name }}</flux:table.cell>
                    <flux:table.cell class="max-w-xs whitespace-normal!">{{ $salida->observacion ?? '—' }}</flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row><flux:table.cell colspan="6">Todavía no hay salidas.</flux:table.cell></flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>

    <flux:modal name="salida" class="w-full max-w-2xl">
        <form wire:submit="guardar" class="space-y-5">
            <flux:heading size="lg">Registrar salida</flux:heading>

            <div class="grid gap-5 sm:grid-cols-3">
                <flux:input wire:model="fecha" label="Fecha" type="date" />
                <flux:select wire:model="entregado_por" label="Entrega">
                    @foreach ($this->usuarios as $usuario)
                        <flux:select.option :value="$usuario->id">{{ $usuario->name }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:select wire:model="recibido_por" label="Recibe">
                    <flux:select.option value="">Elige</flux:select.option>
                    @foreach ($this->usuarios as $usuario)
                        <flux:select.option :value="$usuario->id">{{ $usuario->name }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>

            <div class="space-y-4">
                <flux:heading>Lotes que salen</flux:heading>
                @foreach ($lineas as $i => $linea)
                    @php($elegido = $this->lotes->get((int) $linea['stock_id']))
                    <div wire:key="linea-{{ $i }}" class="grid items-start gap-3 sm:grid-cols-[1fr_9rem_auto]">
                        <div>
                            <flux:select wire:model.live="lineas.{{ $i }}.stock_id" aria-label="Lote {{ $i + 1 }}">
                                <flux:select.option value="">Elige un lote</flux:select.option>
                                @foreach ($this->lotes as $lote)
                                    <flux:select.option :value="$lote->id">{{ $lote->inventario->descripcion }} · {{ $lote->lote }} · quedan {{ (float) $lote->cantidad_actual }} {{ $lote->inventario->unidad->abreviatura }}{{ $lote->fecha_vencimiento ? ' · vence '.$lote->fecha_vencimiento->format('d/m/Y') : '' }}</flux:select.option>
                                @endforeach
                            </flux:select>
                            <flux:error name="lineas.{{ $i }}.stock_id" />
                            @if ($elegido?->estaVencido())
                                <flux:text size="sm" class="mt-1 text-red-600! dark:text-red-400!">Este lote está vencido.</flux:text>
                            @endif
                        </div>
                        <div>
                            <flux:input wire:model="lineas.{{ $i }}.cantidad" type="number" step="0.001" min="0" inputmode="decimal" placeholder="Cantidad" aria-label="Cantidad {{ $i + 1 }}">
                                @if ($elegido)
                                    <x-slot name="iconTrailing"><span class="text-sm">{{ $elegido->inventario->unidad->abreviatura }}</span></x-slot>
                                @endif
                            </flux:input>
                            <flux:error name="lineas.{{ $i }}.cantidad" />
                        </div>
                        <flux:button variant="ghost" icon="trash" wire:click="quitarLinea({{ $i }})" aria-label="Quitar línea {{ $i + 1 }}" :disabled="count($lineas) === 1" />
                    </div>
                @endforeach
                <flux:button size="sm" icon="plus" wire:click="agregarLinea">Agregar otro lote</flux:button>
            </div>

            <flux:textarea wire:model="observacion" label="Observación (opcional)" rows="2" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Cancelar</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Guardar salida</flux:button>
            </div>
        </form>
    </flux:modal>
</section>
