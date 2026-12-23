@props(['lote'])
@if ((float) $lote->cantidad_actual <= 0)
    <flux:badge size="sm">Agotado</flux:badge>
@elseif ($lote->estaVencido())
    <flux:badge size="sm" color="red">Vencido</flux:badge>
@elseif ($lote->porVencer())
    <flux:badge size="sm" color="amber">Por vencer</flux:badge>
@else
    <flux:badge size="sm" color="green">Disponible</flux:badge>
@endif
