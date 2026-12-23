<?php

use App\Models\Categoria;
use App\Models\Unidad;
use Flux\Flux;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Categorías y unidades')] class extends Component {
    public string $categoria = '';
    public string $prefijo = '';
    public string $unidad = '';
    public string $abreviatura = '';

    public function guardarCategoria(): void
    {
        $this->categoria = trim($this->categoria);
        $this->prefijo = Str::upper(trim($this->prefijo));

        $this->validate([
            'categoria' => ['required', 'string', 'max:60', 'unique:categorias,nombre'],
            'prefijo' => ['required', 'alpha:ascii', 'max:5', 'unique:categorias,prefijo'],
        ]);

        Categoria::create(['nombre' => $this->categoria, 'prefijo' => $this->prefijo]);

        $this->reset('categoria', 'prefijo');
        Flux::toast(variant: 'success', text: 'Categoría guardada.');
    }

    public function guardarUnidad(): void
    {
        $this->unidad = trim($this->unidad);
        $this->abreviatura = trim($this->abreviatura);

        $this->validate([
            'unidad' => ['required', 'string', 'max:40', 'unique:unidades,nombre'],
            'abreviatura' => ['required', 'string', 'max:10', 'unique:unidades,abreviatura'],
        ]);

        Unidad::create(['nombre' => $this->unidad, 'abreviatura' => $this->abreviatura]);

        $this->reset('unidad', 'abreviatura');
        Flux::toast(variant: 'success', text: 'Unidad guardada.');
    }

    #[Computed]
    public function categorias()
    {
        return Categoria::withCount('productos')->orderBy('nombre')->get();
    }

    #[Computed]
    public function unidades()
    {
        return Unidad::withCount('productos')->orderBy('nombre')->get();
    }
}; ?>

<section class="w-full">
    <x-encabezado titulo="Categorías y unidades" texto="Los grupos del inventario y cómo se mide cada cosa." />

    <div class="grid gap-10 xl:grid-cols-2">
        <div class="min-w-0">
            <flux:heading size="lg" class="mb-3">Categorías</flux:heading>
            <form wire:submit="guardarCategoria" class="mb-4 grid items-start gap-3 sm:grid-cols-[1fr_7rem_auto]">
                <flux:field><flux:input wire:model="categoria" placeholder="Nombre" aria-label="Nombre de la categoría" /><flux:error name="categoria" /></flux:field>
                <flux:field><flux:input wire:model="prefijo" placeholder="Prefijo" aria-label="Prefijo" /><flux:error name="prefijo" /></flux:field>
                <flux:button type="submit" variant="primary">Agregar</flux:button>
            </form>
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>Nombre</flux:table.column>
                    <flux:table.column>Código</flux:table.column>
                    <flux:table.column>Productos</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @foreach ($this->categorias as $fila)
                        <flux:table.row :key="'c'.$fila->id">
                            <flux:table.cell variant="strong">{{ $fila->nombre }}</flux:table.cell>
                            <flux:table.cell class="font-mono">{{ $fila->prefijo ? "LS-{$fila->prefijo}-0001" : 'Sin prefijo' }}</flux:table.cell>
                            <flux:table.cell>{{ $fila->productos_count }}</flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        </div>

        <div class="min-w-0">
            <flux:heading size="lg" class="mb-3">Unidades</flux:heading>
            <form wire:submit="guardarUnidad" class="mb-4 grid items-start gap-3 sm:grid-cols-[1fr_7rem_auto]">
                <flux:field><flux:input wire:model="unidad" placeholder="Nombre" aria-label="Nombre de la unidad" /><flux:error name="unidad" /></flux:field>
                <flux:field><flux:input wire:model="abreviatura" placeholder="Abrev." aria-label="Abreviatura" /><flux:error name="abreviatura" /></flux:field>
                <flux:button type="submit" variant="primary">Agregar</flux:button>
            </form>
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>Nombre</flux:table.column>
                    <flux:table.column>Abreviatura</flux:table.column>
                    <flux:table.column>Productos</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @foreach ($this->unidades as $fila)
                        <flux:table.row :key="'u'.$fila->id">
                            <flux:table.cell variant="strong">{{ $fila->nombre }}</flux:table.cell>
                            <flux:table.cell>{{ $fila->abreviatura }}</flux:table.cell>
                            <flux:table.cell>{{ $fila->productos_count }}</flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        </div>
    </div>
</section>
