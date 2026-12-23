@props(['titulo', 'texto' => null])
<div class="mb-6 flex flex-wrap items-start justify-between gap-4">
    <div>
        <flux:heading size="xl" level="1">{{ $titulo }}</flux:heading>
        @if ($texto)
            <flux:text class="mt-1">{{ $texto }}</flux:text>
        @endif
    </div>
    <div class="flex flex-wrap gap-2">{{ $slot }}</div>
</div>
