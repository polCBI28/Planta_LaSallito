<?php

use App\Models\Categoria;
use App\Models\Inventario;
use App\Models\Unidad;
use App\Services\AlmacenService;
use Flux\Flux;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Inventario')] class extends Component {
    use WithPagination;

    #[Url]
    public string $buscar = '';

    #[Url]
    public string $filtroCategoria = '';

    public ?int $editandoId = null;
    public string $descripcion = '';
    public string $categoria_id = '';
    public string $unidad_id = '';

    public function updated(string $campo): void
    {
        if (in_array($campo, ['buscar', 'filtroCategoria'])) {
            $this->resetPage();
        }
    }

    public function nuevo(): void
    {
        $this->reset('editandoId', 'descripcion', 'categoria_id', 'unidad_id');
        $this->resetValidation();
        Flux::modal('producto')->show();
    }

    public function editar(int $id): void
    {
        $producto = Inventario::findOrFail($id);

        $this->editandoId = $producto->id;
        $this->descripcion = $producto->descripcion;
        $this->categoria_id = (string) $producto->categoria_id;
        $this->unidad_id = (string) $producto->unidad_id;
        $this->resetValidation();
        Flux::modal('producto')->show();
    }

    public function guardar(AlmacenService $almacen): void
    {
        $producto = $this->editandoId ? Inventario::findOrFail($this->editandoId) : null;

        // La categoría forma parte del código y la unidad da sentido a las
        // cantidades: después de crear el producto ya no se cambian.
        if ($producto) {
            $this->categoria_id = (string) $producto->categoria_id;
            $this->unidad_id = (string) $producto->unidad_id;
        }

        $this->descripcion = trim($this->descripcion);

        $datos = $this->validate([
            'descripcion' => ['required', 'string', 'max:150', Rule::unique('inventario')
                ->where('categoria_id', $this->categoria_id)
                ->where('unidad_id', $this->unidad_id)
                ->ignore($producto)],
            'categoria_id' => ['required', 'exists:categorias,id'],
            'unidad_id' => ['required', 'exists:unidades,id'],
        ]);

        if ($producto) {
            $producto->update(['descripcion' => $datos['descripcion']]);
        } else {
            $producto = $almacen->crearProducto($datos);
        }

        Flux::modal('producto')->close();
        Flux::toast(variant: 'success', text: "Producto {$producto->codigo} guardado.");
    }

    #[Computed]
    public function productos()
    {
        return Inventario::with('categoria', 'unidad')
            ->withSum('lotes', 'cantidad_actual')
            ->when($this->filtroCategoria, fn ($q) => $q->where('categoria_id', $this->filtroCategoria))
            ->when($this->buscar, fn ($q) => $q->where(fn ($q) => $q
                ->where('descripcion', 'like', "%{$this->buscar}%")
                ->orWhere('codigo', 'like', "%{$this->buscar}%")))
            ->orderBy('codigo')
            ->paginate(15);
    }

    #[Computed]
    public function categorias()
    {
        return Categoria::orderBy('nombre')->get();
    }

    #[Computed]
    public function unidades()
    {
        return Unidad::orderBy('nombre')->get();
    }
}; ?>

<section class="w-full">
    <x-encabezado titulo="Inventario" texto="Qué cosas maneja la planta. La cantidad sale sola del stock.">
        <flux:button variant="primary" icon="plus" wire:click="nuevo">Nuevo producto</flux:button>
    </x-encabezado>

    <div class="mb-4 grid gap-3 sm:grid-cols-2 lg:max-w-2xl">
        <flux:input wire:model.live.debounce.300ms="buscar" icon="magnifying-glass" placeholder="Buscar por código o nombre" aria-label="Buscar" />
        <flux:select wire:model.live="filtroCategoria" aria-label="Categoría">
            <flux:select.option value="">Todas las categorías</flux:select.option>
            @foreach ($this->categorias as $categoria)
                <flux:select.option :value="$categoria->id">{{ $categoria->nombre }}</flux:select.option>
            @endforeach
        </flux:select>
    </div>

    <flux:table :paginate="$this->productos">
        <flux:table.columns>
            <flux:table.column>Código</flux:table.column>
            <flux:table.column>Descripción</flux:table.column>
            <flux:table.column>Categoría</flux:table.column>
            <flux:table.column>Stock total</flux:table.column>
            <flux:table.column></flux:table.column>
        </flux:table.columns>
        <flux:table.rows>
            @forelse ($this->productos as $producto)
                <flux:table.row :key="$producto->id">
                    <flux:table.cell class="font-mono">{{ $producto->codigo }}</flux:table.cell>
                    <flux:table.cell variant="strong">{{ $producto->descripcion }}</flux:table.cell>
                    <flux:table.cell>{{ $producto->categoria->nombre }}</flux:table.cell>
                    <flux:table.cell><x-cantidad :valor="$producto->lotes_sum_cantidad_actual" :unidad="$producto->unidad->abreviatura" /></flux:table.cell>
                    <flux:table.cell align="end">
                        <flux:button size="sm" variant="ghost" icon="pencil" wire:click="editar({{ $producto->id }})">Editar</flux:button>
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row><flux:table.cell colspan="5">No hay productos. Crea el primero con «Nuevo producto».</flux:table.cell></flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>

    <flux:modal name="producto" class="w-full max-w-lg">
        <form wire:submit="guardar" class="space-y-5">
            <flux:heading size="lg">{{ $editandoId ? 'Editar producto' : 'Nuevo producto' }}</flux:heading>
            <flux:input wire:model="descripcion" label="Descripción" placeholder="Azúcar" />
            <flux:select wire:model="categoria_id" label="Categoría" :disabled="(bool) $editandoId">
                <flux:select.option value="">Elige una categoría</flux:select.option>
                @foreach ($this->categorias as $categoria)
                    <flux:select.option :value="$categoria->id">{{ $categoria->nombre }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:select wire:model="unidad_id" label="Unidad" :disabled="(bool) $editandoId">
                <flux:select.option value="">Elige una unidad</flux:select.option>
                @foreach ($this->unidades as $unidad)
                    <flux:select.option :value="$unidad->id">{{ $unidad->nombre }} ({{ $unidad->abreviatura }})</flux:select.option>
                @endforeach
            </flux:select>
            <flux:text size="sm">{{ $editandoId ? 'La categoría y la unidad no se cambian, porque ya forman parte del código y de las cantidades.' : 'El código se genera solo al guardar.' }}</flux:text>
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Cancelar</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Guardar</flux:button>
            </div>
        </form>
    </flux:modal>
</section>
