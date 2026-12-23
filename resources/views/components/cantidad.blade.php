@props(['valor' => 0, 'unidad' => null])
{{-- 41.000 se muestra como 41, y 9.500 como 9.5 --}}
<span {{ $attributes->class('tabular-nums whitespace-nowrap') }}>{{ (float) $valor == 0 ? '0' : rtrim(rtrim(number_format((float) $valor, 3), '0'), '.') }}@if ($unidad) {{ $unidad }}@endif</span>
