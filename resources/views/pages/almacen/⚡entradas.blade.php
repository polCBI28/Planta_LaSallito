<?php

use App\Models\Entrada;
use App\Models\Inventario;
use App\Models\Proveedor;
use App\Models\User;
use App\Services\AlmacenService;
use Flux\Flux;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

new #[Title('Control de recepción')] class extends Component {
    use WithFileUploads, WithPagination;

    public string $desde = '';
    public string $hasta = '';

    public string $fecha = '';
    public string $inventario_id = '';
    public string $cantidad = '';
    public string $fecha_vencimiento = '';
    public string $proveedor_id = '';
    public string $recibido_por = '';
    public string $tipo_documento = 'ninguno';
    public string $numero_documento = '';
    public string $observacion = '';
    public $archivo = null;

    public function mount(): void
    {
        $this->periodo('semana');
    }

    public function periodo(string $cual): void
    {
        $this->desde = ($cual === 'hoy' ? today() : today()->startOfWeek())->toDateString();
        $this->hasta = ($cual === 'hoy' ? today() : today()->endOfWeek())->toDateString();
        $this->resetPage();
    }

    public function updated(string $campo): void
    {
        if (in_array($campo, ['desde', 'hasta'])) {
            $this->resetPage();
        }
    }

    public function nueva(): void
    {
        $this->reset('inventario_id', 'cantidad', 'fecha_vencimiento', 'proveedor_id', 'tipo_documento', 'numero_documento', 'observacion', 'archivo');
        $this->fecha = today()->toDateString();
        $this->recibido_por = (string) Auth::id();
        $this->resetValidation();
        Flux::modal('entrada')->show();
    }

    public function guardar(AlmacenService $almacen): void
    {
        // Un campo opcional vacío se guarda como NULL.
        $datos = array_map(fn ($v) => $v === '' ? null : $v, $this->validate([
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'inventario_id' => ['required', 'exists:inventario,id'],
            'cantidad' => ['required', 'numeric', 'decimal:0,3', 'gt:0', 'max:99999999'],
            'fecha_vencimiento' => ['nullable', 'date'],
            'proveedor_id' => ['nullable', 'exists:proveedores,id'],
            'recibido_por' => ['required', 'exists:users,id'],
            'tipo_documento' => ['required', 'in:factura,boleta,ninguno'],
            'numero_documento' => ['nullable', 'string', 'max:30'],
            'observacion' => ['nullable', 'string', 'max:500'],
            'archivo' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]));

        if ($datos['tipo_documento'] === 'ninguno') {
            $datos['numero_documento'] = $datos['archivo'] = null;
        }

        // Se guarda en el disco privado: solo se descarga con sesión iniciada.
        $ruta = $datos['archivo'] ? $this->archivo->store('documentos', 'local') : null;

        try {
            $entrada = $almacen->registrarEntrada([...$datos, 'archivo' => $ruta], Auth::user());
        } catch (Throwable $e) {
            if ($ruta) {
                Storage::disk('local')->delete($ruta);
            }

            throw $e;
        }

        Flux::modal('entrada')->close();
        Flux::toast(variant: 'success', text: 'Entrada guardada en el lote '.$entrada->stock->codigoCompleto().'.');
    }

    public function descargar(int $id)
    {
        $entrada = Entrada::whereNotNull('archivo')->findOrFail($id);

        return Storage::disk('local')->download(
            $entrada->archivo,
            $entrada->tipo_documento.'-'.$entrada->id.'.'.pathinfo($entrada->archivo, PATHINFO_EXTENSION),
        );
    }

    /**
     * Entradas dentro de las fechas elegidas.
     */
    private function filtradas(): Builder
    {
        return Entrada::query()
            ->when($this->desde, fn ($q) => $q->whereDate('fecha', '>=', $this->desde))
            ->when($this->hasta, fn ($q) => $q->whereDate('fecha', '<=', $this->hasta));
    }

    #[Computed]
    public function entradas()
    {
        return $this->filtradas()
            ->with('inventario.unidad', 'proveedor', 'receptor', 'stock.inventario')
            ->latest('fecha')->latest('id')
            ->paginate(15);
    }

    /**
     * Cuánto aumentó cada producto en esas fechas.
     */
    #[Computed]
    public function totales()
    {
        return $this->filtradas()
            ->with('inventario.unidad')
            ->selectRaw('inventario_id, SUM(cantidad) as total, COUNT(*) as veces')
            ->groupBy('inventario_id')
            ->get()
            ->sortBy('inventario.descripcion');
    }

    #[Computed]
    public function productos()
    {
        return Inventario::with('unidad')->orderBy('descripcion')->get();
    }

    #[Computed]
    public function proveedores()
    {
        return Proveedor::orderBy('nombre')->get();
    }

    #[Computed]
    public function usuarios()
    {
        return User::orderBy('name')->get();
    }
}; ?>

<section class="w-full">
    <x-encabezado titulo="Control de recepción" texto="Todo lo que llega al almacén. Cada recepción crea un lote.">
        <flux:button variant="primary" icon="plus" wire:click="nueva">Registrar entrada</flux:button>
    </x-encabezado>

    <div class="mb-6 flex flex-wrap items-end gap-3">
        <flux:input type="date" wire:model.live="desde" label="Desde" class="w-40!" />
        <flux:input type="date" wire:model.live="hasta" label="Hasta" class="w-40!" />
        <flux:button wire:click="periodo('hoy')">Hoy</flux:button>
        <flux:button wire:click="periodo('semana')">Esta semana</flux:button>
    </div>

    @if ($this->totales->isNotEmpty())
        <flux:heading class="mb-2">Total que ingresó en estas fechas</flux:heading>
        <div class="mb-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($this->totales as $total)
                <div wire:key="total-{{ $total->inventario_id }}" class="rounded-lg border border-zinc-200 p-3 dark:border-zinc-700">
                    <flux:text size="sm">{{ $total->inventario->descripcion }}</flux:text>
                    <x-cantidad class="text-lg font-medium" :valor="$total->total" :unidad="$total->inventario->unidad->abreviatura" />
                    <flux:text size="sm">{{ $total->veces }} {{ $total->veces == 1 ? 'recepción' : 'recepciones' }}</flux:text>
                </div>
            @endforeach
        </div>
    @endif

    <flux:table :paginate="$this->entradas">
        <flux:table.columns>
            <flux:table.column>Fecha</flux:table.column>
            <flux:table.column>Lote</flux:table.column>
            <flux:table.column>Producto</flux:table.column>
            <flux:table.column>Cantidad</flux:table.column>
            <flux:table.column>Proveedor</flux:table.column>
            <flux:table.column>Recibió</flux:table.column>
            <flux:table.column>Documento</flux:table.column>
        </flux:table.columns>
        <flux:table.rows>
            @forelse ($this->entradas as $entrada)
                <flux:table.row :key="$entrada->id">
                    <flux:table.cell>{{ $entrada->fecha->format('d/m/Y') }}</flux:table.cell>
                    <flux:table.cell class="font-mono">{{ $entrada->stock->codigoCompleto() }}</flux:table.cell>
                    <flux:table.cell variant="strong">{{ $entrada->inventario->descripcion }}</flux:table.cell>
                    <flux:table.cell><x-cantidad :valor="$entrada->cantidad" :unidad="$entrada->inventario->unidad->abreviatura" /></flux:table.cell>
                    <flux:table.cell>{{ $entrada->proveedor?->nombre ?? '—' }}</flux:table.cell>
                    <flux:table.cell>{{ $entrada->receptor->name }}</flux:table.cell>
                    <flux:table.cell>
                        {{ $entrada->tipo_documento === 'ninguno' ? 'Ninguno' : ucfirst($entrada->tipo_documento).' '.$entrada->numero_documento }}
                        @if ($entrada->archivo)
                            <flux:button size="xs" variant="ghost" icon="arrow-down-tray" wire:click="descargar({{ $entrada->id }})" aria-label="Descargar documento" />
                        @endif
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row><flux:table.cell colspan="7">No llegó nada en estas fechas.</flux:table.cell></flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>

    <flux:modal name="entrada" class="w-full max-w-2xl">
        <form wire:submit="guardar" class="space-y-5">
            <flux:heading size="lg">Registrar entrada</flux:heading>

            @if ($this->productos->isEmpty())
                <flux:callout icon="information-circle">
                    <flux:callout.text>Primero crea el producto en <flux:callout.link :href="route('almacen.inventario')" wire:navigate>Inventario</flux:callout.link>.</flux:callout.text>
                </flux:callout>
            @endif

            <div class="grid gap-5 sm:grid-cols-2">
                <flux:select wire:model="inventario_id" label="Producto">
                    <flux:select.option value="">Elige un producto</flux:select.option>
                    @foreach ($this->productos as $producto)
                        <flux:select.option :value="$producto->id">{{ $producto->descripcion }} ({{ $producto->unidad->abreviatura }}) · {{ $producto->codigo }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:input wire:model="cantidad" label="Cantidad" type="number" step="0.001" min="0" inputmode="decimal" />
                <flux:input wire:model="fecha" label="Fecha" type="date" />
                <flux:input wire:model="fecha_vencimiento" label="Fecha de vencimiento (opcional)" type="date" />
                <flux:select wire:model="proveedor_id" label="Proveedor (opcional)">
                    <flux:select.option value="">Sin proveedor</flux:select.option>
                    @foreach ($this->proveedores as $proveedor)
                        <flux:select.option :value="$proveedor->id">{{ $proveedor->nombre }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:select wire:model="recibido_por" label="Responsable que recibe">
                    @foreach ($this->usuarios as $usuario)
                        <flux:select.option :value="$usuario->id">{{ $usuario->name }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:select wire:model.live="tipo_documento" label="Documento">
                    <flux:select.option value="ninguno">Ninguno</flux:select.option>
                    <flux:select.option value="factura">Factura</flux:select.option>
                    <flux:select.option value="boleta">Boleta</flux:select.option>
                </flux:select>
                @if ($tipo_documento !== 'ninguno')
                    <flux:input wire:model="numero_documento" label="Número de documento" />
                    <div class="sm:col-span-2">
                        <flux:input wire:model="archivo" type="file" label="Adjuntar (PDF, JPG o PNG, hasta 5 MB)" accept=".pdf,.jpg,.jpeg,.png" />
                    </div>
                @endif
            </div>
            <flux:textarea wire:model="observacion" label="Observación (opcional)" rows="2" placeholder="Un saco llegó roto" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Cancelar</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary" wire:target="guardar, archivo">Guardar entrada</flux:button>
            </div>
        </form>
    </flux:modal>
</section>
