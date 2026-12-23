<?php

namespace App\Services;

use App\Models\Categoria;
use App\Models\Entrada;
use App\Models\Inventario;
use App\Models\Salida;
use App\Models\Stock;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Único lugar donde cambia el stock.
 *
 * Todo va dentro de DB::transaction: si algo falla a la mitad, no se guarda
 * nada y el stock siempre coincide con el kardex.
 */
class AlmacenService
{
    /**
     * Crea un producto con el código que le toca: LS-I-0001, LS-I-0002...
     *
     * @param  array{descripcion: string, categoria_id: int, unidad_id: int}  $datos
     */
    public function crearProducto(array $datos): Inventario
    {
        return DB::transaction(function () use ($datos) {
            // lockForUpdate evita que dos personas reciban el mismo código.
            $categoria = Categoria::lockForUpdate()->findOrFail($datos['categoria_id']);

            if (! $categoria->prefijo) {
                throw ValidationException::withMessages([
                    'categoria_id' => 'Esta categoría no tiene prefijo. Agrégalo en Configuración.',
                ]);
            }

            $inicio = 'LS-'.$categoria->prefijo.'-';

            $ultimo = Inventario::where('codigo', 'like', $inicio.'%')
                ->pluck('codigo')
                ->map(fn (string $codigo) => (int) substr($codigo, strlen($inicio)))
                ->max() ?? 0;

            return Inventario::create([
                ...$datos,
                'codigo' => $inicio.str_pad((string) ($ultimo + 1), 4, '0', STR_PAD_LEFT),
            ]);
        });
    }

    /**
     * Registra lo que llegó: crea el lote, la entrada y la primera línea del kardex.
     *
     * @param  array<string, mixed>  $datos
     */
    public function registrarEntrada(array $datos, User $usuario): Entrada
    {
        return DB::transaction(function () use ($datos, $usuario) {
            $producto = Inventario::lockForUpdate()->findOrFail($datos['inventario_id']);

            $numero = $producto->lotes()->count() + 1;

            $lote = $producto->lotes()->create([
                'lote' => 'L'.str_pad((string) $numero, 3, '0', STR_PAD_LEFT),
                'cantidad_actual' => $datos['cantidad'],
                'fecha_vencimiento' => $datos['fecha_vencimiento'] ?? null,
            ]);

            $entrada = Entrada::create([
                'fecha' => $datos['fecha'],
                'inventario_id' => $producto->id,
                'cantidad' => $datos['cantidad'],
                'proveedor_id' => $datos['proveedor_id'] ?? null,
                'recibido_por' => $datos['recibido_por'],
                'stock_id' => $lote->id,
                'tipo_documento' => $datos['tipo_documento'] ?? 'ninguno',
                'numero_documento' => $datos['numero_documento'] ?? null,
                'archivo' => $datos['archivo'] ?? null,
            ]);

            $lote->movimientos()->create([
                'fecha' => $datos['fecha'],
                'tipo' => 'entrada',
                'cantidad' => $datos['cantidad'],
                'saldo' => $datos['cantidad'],
                'detalle' => 'Recepción N° '.$entrada->id,
                'usuario_id' => $usuario->id,
            ]);

            if (! empty($datos['observacion'])) {
                $lote->observaciones()->create([
                    'fecha' => $datos['fecha'],
                    'detalle' => $datos['observacion'],
                    'usuario_id' => $usuario->id,
                ]);
            }

            return $entrada;
        });
    }

    /**
     * Entrega uno o varios lotes a producción y descuenta el stock.
     *
     * @param  array{fecha: string, entregado_por: int, recibido_por: int, observacion?: string|null}  $datos
     * @param  array<int, array{stock_id: int|string, cantidad: float|string}>  $lineas
     */
    public function registrarSalida(array $datos, array $lineas, User $usuario): Salida
    {
        return DB::transaction(function () use ($datos, $lineas, $usuario) {
            // Se bloquean todos los lotes a la vez y en orden, para que dos
            // salidas simultáneas no descuenten la misma cantidad.
            $lotes = Stock::with('entrada')
                ->whereIn('id', array_column($lineas, 'stock_id'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            // Primero se revisan todas las líneas. Si algo está mal, se detiene
            // aquí y no se gasta un número de salida.
            foreach ($lineas as $i => $linea) {
                $lote = $lotes->get((int) $linea['stock_id']);
                $cantidad = round((float) $linea['cantidad'], 3);

                if (! $lote) {
                    throw ValidationException::withMessages(["lineas.$i.stock_id" => 'Elige un lote.']);
                }

                if ($cantidad > (float) $lote->cantidad_actual) {
                    throw ValidationException::withMessages([
                        "lineas.$i.cantidad" => 'Solo quedan '.(float) $lote->cantidad_actual.' en este lote.',
                    ]);
                }

                if ($lote->entrada && $lote->entrada->fecha->toDateString() > $datos['fecha']) {
                    throw ValidationException::withMessages([
                        "lineas.$i.stock_id" => 'Este lote llegó después de la fecha de salida.',
                    ]);
                }
            }

            $salida = Salida::create([
                'fecha' => $datos['fecha'],
                'entregado_por' => $datos['entregado_por'],
                'recibido_por' => $datos['recibido_por'],
                'observacion' => $datos['observacion'] ?? null,
            ]);

            foreach ($lineas as $linea) {
                $lote = $lotes->get((int) $linea['stock_id']);
                $cantidad = round((float) $linea['cantidad'], 3);
                $saldo = round((float) $lote->cantidad_actual - $cantidad, 3);

                $salida->detalles()->create(['stock_id' => $lote->id, 'cantidad' => $cantidad]);

                $lote->update(['cantidad_actual' => $saldo]);

                $lote->movimientos()->create([
                    'fecha' => $datos['fecha'],
                    'tipo' => 'salida',
                    'cantidad' => $cantidad,
                    'saldo' => $saldo,
                    'detalle' => 'Salida a producción N° '.$salida->id,
                    'usuario_id' => $usuario->id,
                ]);
            }

            return $salida;
        });
    }
}
