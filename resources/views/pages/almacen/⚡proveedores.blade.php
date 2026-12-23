<?php

use App\Models\Proveedor;
use Flux\Flux;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Proveedores')] class extends Component {
    use WithPagination;

    public ?int $editandoId = null;
    public string $nombre = '';
    public string $telefono = '';

    public function abrir(?int $id = null): void
    {
        $proveedor = $id ? Proveedor::findOrFail($id) : null;

        $this->editandoId = $proveedor?->id;
        $this->nombre = $proveedor->nombre ?? '';
        $this->telefono = $proveedor->telefono ?? '';
        $this->resetValidation();
        Flux::modal('proveedor')->show();
    }

    public function guardar(): void
    {
        $this->nombre = trim($this->nombre);

        $datos = $this->validate([
            'nombre' => ['required', 'string', 'max:120', Rule::unique('proveedores')->ignore($this->editandoId)],
            'telefono' => ['nullable', 'string', 'max:20'],
        ]);

        $datos['telefono'] = $datos['telefono'] ?: null;

        Proveedor::updateOrCreate(['id' => $this->editandoId], $datos);

        Flux::modal('proveedor')->close();
        Flux::toast(variant: 'success', text: 'Proveedor guardado.');
    }

    #[Computed]
    public function proveedores()
    {
        return Proveedor::withCount('entradas')->orderBy('nombre')->paginate(15);
    }
}; ?>

<section class="w-full">
    <x-encabezado titulo="Proveedores" texto="Quiénes nos venden.">
        <flux:button variant="primary" icon="plus" wire:click="abrir">Nuevo proveedor</flux:button>
    </x-encabezado>

    <flux:table :paginate="$this->proveedores">
        <flux:table.columns>
            <flux:table.column>Nombre</flux:table.column>
            <flux:table.column>Teléfono</flux:table.column>
            <flux:table.column>Entregas</flux:table.column>
            <flux:table.column></flux:table.column>
        </flux:table.columns>
        <flux:table.rows>
            @forelse ($this->proveedores as $proveedor)
                <flux:table.row :key="$proveedor->id">
                    <flux:table.cell variant="strong">{{ $proveedor->nombre }}</flux:table.cell>
                    <flux:table.cell>{{ $proveedor->telefono ?? '—' }}</flux:table.cell>
                    <flux:table.cell>{{ $proveedor->entradas_count }}</flux:table.cell>
                    <flux:table.cell align="end"><flux:button size="sm" variant="ghost" icon="pencil" wire:click="abrir({{ $proveedor->id }})">Editar</flux:button></flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row><flux:table.cell colspan="4">No hay proveedores.</flux:table.cell></flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>

    <flux:modal name="proveedor" class="w-full max-w-md">
        <form wire:submit="guardar" class="space-y-5">
            <flux:heading size="lg">{{ $editandoId ? 'Editar proveedor' : 'Nuevo proveedor' }}</flux:heading>
            <flux:input wire:model="nombre" label="Nombre" />
            <flux:input wire:model="telefono" label="Teléfono (opcional)" type="tel" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Cancelar</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Guardar</flux:button>
            </div>
        </form>
    </flux:modal>
</section>
