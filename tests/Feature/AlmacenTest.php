<?php

use App\Models\Categoria;
use App\Models\Entrada;
use App\Models\Inventario;
use App\Models\Movimiento;
use App\Models\Salida;
use App\Models\Stock;
use App\Models\Unidad;
use App\Models\User;
use App\Services\AlmacenService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->categoria = Categoria::create(['nombre' => 'Insumo', 'prefijo' => 'I']);
    $this->kg = Unidad::create(['nombre' => 'Kilogramo', 'abreviatura' => 'kg']);
});

function producto(string $nombre = 'Azúcar'): Inventario
{
    return app(AlmacenService::class)->crearProducto([
        'descripcion' => $nombre,
        'categoria_id' => test()->categoria->id,
        'unidad_id' => test()->kg->id,
    ]);
}

function lote(Inventario $producto, float $cantidad, array $extra = []): Stock
{
    return app(AlmacenService::class)->registrarEntrada([
        'fecha' => today()->toDateString(),
        'inventario_id' => $producto->id,
        'cantidad' => $cantidad,
        'recibido_por' => test()->user->id,
        ...$extra,
    ], test()->user)->stock;
}

test('todas las pantallas cargan y piden iniciar sesión', function (string $ruta) {
    lote(producto(), 50, ['observacion' => 'Un saco roto', 'fecha_vencimiento' => today()->addDays(5)->toDateString()]);

    $this->get(route($ruta))->assertOk()->assertDontSee('Internal Server Error');

    auth()->logout();
    $this->get(route($ruta))->assertRedirect(route('login'));
})->with(['almacen.inventario', 'almacen.entradas', 'almacen.stock', 'almacen.salidas', 'almacen.observaciones', 'almacen.proveedores', 'almacen.configuracion']);

test('el código del producto es correlativo por categoría', function () {
    expect(producto('Azúcar')->codigo)->toBe('LS-I-0001')
        ->and(producto('Sal')->codigo)->toBe('LS-I-0002');
});

test('no se repite un producto y al editar no cambian categoría ni unidad', function () {
    $producto = producto();
    $otra = Unidad::create(['nombre' => 'Gramo', 'abreviatura' => 'g']);

    Livewire::test('pages::almacen.inventario')
        ->call('nuevo')
        ->set('descripcion', 'Azúcar')->set('categoria_id', (string) $this->categoria->id)->set('unidad_id', (string) $this->kg->id)
        ->call('guardar')->assertHasErrors('descripcion')
        ->call('editar', $producto->id)
        ->set('descripcion', 'Azúcar rubia')->set('unidad_id', (string) $otra->id)
        ->call('guardar')->assertHasNoErrors();

    expect($producto->fresh())->descripcion->toBe('Azúcar rubia')->unidad_id->toBe($this->kg->id);
});

test('una entrada crea el lote, el kardex, la observación y guarda el documento', function () {
    Storage::fake('local');
    $producto = producto();

    Livewire::test('pages::almacen.entradas')
        ->call('nueva')
        ->set('inventario_id', (string) $producto->id)
        ->set('cantidad', '50')
        ->set('tipo_documento', 'factura')
        ->set('numero_documento', 'F001-22')
        ->set('archivo', UploadedFile::fake()->create('factura.pdf', 100, 'application/pdf'))
        ->set('observacion', 'Un saco llegó roto')
        ->call('guardar')
        ->assertHasNoErrors()
        ->assertSee('LS-I-0001-L001');

    $entrada = Entrada::sole();
    Storage::disk('local')->assertExists($entrada->archivo);

    expect($entrada->stock->lote)->toBe('L001')
        ->and((float) $entrada->stock->cantidad_actual)->toBe(50.0)
        ->and((float) Movimiento::sole()->saldo)->toBe(50.0)
        ->and($entrada->stock->observaciones()->sole()->detalle)->toBe('Un saco llegó roto');

    Livewire::test('pages::almacen.entradas')->call('descargar', $entrada->id)->assertFileDownloaded();
});

test('la entrada rechaza datos malos', function () {
    Livewire::test('pages::almacen.entradas')
        ->call('nueva')
        ->set('inventario_id', (string) producto()->id)
        ->set('cantidad', '-5')
        ->set('fecha', today()->addDay()->toDateString())
        ->set('archivo', UploadedFile::fake()->create('virus.php', 1, 'text/x-php'))
        ->call('guardar')
        ->assertHasErrors(['cantidad', 'fecha', 'archivo']);

    expect(Entrada::count())->toBe(0);
});

test('suma lo que ingresó en las fechas elegidas', function () {
    $producto = producto();
    lote($producto, 50);
    lote($producto, 12.5);
    lote($producto, 99, ['fecha' => today()->subMonth()->toDateString()]);

    $total = Livewire::test('pages::almacen.entradas')->call('periodo', 'hoy')->instance()->totales->sole();

    expect((float) $total->total)->toBe(62.5)->and((int) $total->veces)->toBe(2);
});

test('una salida lleva varios lotes y el kardex cuadra con el stock', function () {
    $azucar = lote(producto('Azúcar'), 50);
    $sal = lote(producto('Sal'), 10);

    Livewire::test('pages::almacen.salidas')
        ->call('nueva')
        ->set('recibido_por', (string) $this->user->id)
        ->set('lineas.0', ['stock_id' => (string) $azucar->id, 'cantidad' => '9'])
        ->call('agregarLinea')
        ->set('lineas.1', ['stock_id' => (string) $sal->id, 'cantidad' => '0.5'])
        ->call('guardar')
        ->assertHasNoErrors();

    expect((float) $azucar->fresh()->cantidad_actual)->toBe(41.0)
        ->and((float) $sal->fresh()->cantidad_actual)->toBe(9.5)
        ->and($azucar->salidas()->count())->toBe(1);

    foreach (Stock::with('movimientos')->get() as $lote) {
        $suma = $lote->movimientos->sum(fn ($m) => $m->tipo === 'entrada' ? (float) $m->cantidad : -(float) $m->cantidad);
        expect(round($suma, 3))->toBe((float) $lote->cantidad_actual)
            ->and((float) $lote->movimientos->last()->saldo)->toBe((float) $lote->cantidad_actual);
    }
});

test('si un lote no alcanza no se guarda nada de la salida', function () {
    $azucar = lote(producto('Azúcar'), 50);
    $sal = lote(producto('Sal'), 10);

    Livewire::test('pages::almacen.salidas')
        ->call('nueva')
        ->set('recibido_por', (string) $this->user->id)
        ->set('lineas', [
            ['stock_id' => (string) $azucar->id, 'cantidad' => '9'],
            ['stock_id' => (string) $sal->id, 'cantidad' => '11'],
        ])
        ->call('guardar')
        ->assertHasErrors('lineas.1.cantidad')
        ->assertSee('Solo quedan 10 en este lote.')
        ->set('lineas.1.cantidad', '11.5')->call('guardar')->assertHasErrors('lineas.1.cantidad');

    expect(Salida::count())->toBe(0)
        ->and((float) $azucar->fresh()->cantidad_actual)->toBe(50.0)
        ->and(Movimiento::where('tipo', 'salida')->count())->toBe(0);
});

test('no se repite un lote ni sale antes de haber llegado', function () {
    $lote = lote(producto(), 50);
    $linea = ['stock_id' => (string) $lote->id, 'cantidad' => '1'];

    Livewire::test('pages::almacen.salidas')
        ->call('nueva')
        ->set('recibido_por', (string) $this->user->id)
        ->set('lineas', [$linea, $linea])
        ->call('guardar')->assertHasErrors('lineas.1.stock_id')
        ->set('lineas', [$linea])
        ->set('fecha', today()->subDay()->toDateString())
        ->call('guardar')->assertHasErrors('lineas.0.stock_id');

    expect(Salida::count())->toBe(0);
});

test('el kardex se abre y acepta observaciones', function () {
    $lote = lote(producto(), 50);

    Livewire::test('pages::almacen.stock')
        ->call('verKardex', $lote->id)
        ->assertSee('Kardex de Azúcar')
        ->call('guardarObservacion')->assertHasErrors('detalle')
        ->set('detalle', 'Grumos')->call('guardarObservacion')
        ->assertHasNoErrors()->assertSee('Grumos');
});

test('proveedores, categorías y unidades se guardan sin repetirse', function () {
    Livewire::test('pages::almacen.proveedores')
        ->call('abrir')->set('nombre', 'Distribuidora')->call('guardar')->assertHasNoErrors()
        ->call('abrir')->set('nombre', 'Distribuidora')->call('guardar')->assertHasErrors('nombre');

    Livewire::test('pages::almacen.configuracion')
        ->set('categoria', 'Repuestos')->set('prefijo', 'r')->call('guardarCategoria')->assertHasNoErrors()
        ->set('categoria', 'Otra')->set('prefijo', 'I')->call('guardarCategoria')->assertHasErrors('prefijo')
        ->set('unidad', 'Litro')->set('abreviatura', 'L')->call('guardarUnidad')->assertHasNoErrors();

    expect(Categoria::where('prefijo', 'R')->exists())->toBeTrue();
});
