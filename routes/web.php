<?php

use Illuminate\Support\Facades\Route;
use App\Jobs\Email\EmailEnvioOTP;
use App\Jobs\Email\EmailBienvenida;
use Illuminate\Support\Str;
use Anthropic\Client;

Route::get('/iatest', function () {

    $apiKey = "";
    $client = new Client(apiKey: $apiKey);

    // $message = $client->messages->create(
    // maxTokens: 1024,
    // messages: [['role' => 'user', 'content' => 'Si, para un matrimonio']],
    // model: 'claude-opus-5-5',
    // );

    // $textBlock = array_find($message->content, static fn ($block): bool => $block->type === 'text');

    // echo $textBlock->text;



    // Opción 1: imagen codificada en Base64
    $image_url = 'https://caprixo.cl/assets/11553203-0_34002151_5.pdf';
    //$image_media_type = "image/png";
    $image_media_type = "application/pdf";
    $image_data = base64_encode(file_get_contents($image_url));

    $message = $client->messages->create(
        maxTokens: 1024,
        messages: [
            [
                'role' => 'user',
                'content' => [
                    [
                        //'type' => 'image',
                        'type' => 'document',
                        'source' => [
                            'type' => 'base64',
                            'media_type' => $image_media_type,
                            'data' => $image_data,
                        ],
                    ],
                    [
                        'type' => 'text',
                        'text' => 'Por favor, actúa como un transcriptor OCR experto. Transcribe fielmente todo el texto contenido en este documento PDF, respetando saltos de línea y párrafos de ser posible, entrégame el resultado en formato JSON estructurado.',
                    ],
                ],
            ],
        ],
        model: 'claude-opus-5-5',
    );

    dd($message->content);

    $textBlock = array_find($message->content, static fn ($block): bool => $block->type === 'text');

    //dd($textBlock, $textBlock->text);
    echo nl2br($textBlock->text);




});

Route::get('/codigosUuid', function () {

    for($c = 2 ; $c <= 100 ; $c++)
    {
        $codigo = Str::uuid()->toString();
        echo $codigo . "<br>";
    }
});

Route::get('/', [App\Http\Controllers\PublicoController::class, 'home'])->name('home');
Route::get('/productos', [App\Http\Controllers\PublicoController::class, 'productos'])->name('productos');
Route::get('/quienesSomos', [App\Http\Controllers\PublicoController::class, 'quienesSomos'])->name('quienes.somos');
Route::get('/contacto', [App\Http\Controllers\PublicoController::class, 'contacto'])->name('contacto');
Route::get('/politicas', [App\Http\Controllers\PublicoController::class, 'politicas'])->name('politicas');
Route::get('/login', [App\Http\Controllers\PublicoController::class, 'login'])->name('login');
Route::get('/registro', [App\Http\Controllers\PublicoController::class, 'registro'])->name('registro');
Route::get('/verificacion/{codigo}', [App\Http\Controllers\PublicoController::class, 'verificacion'])->name('verificacion');
Route::get('/carroCompras', [App\Http\Controllers\PublicoController::class, 'carroCompras'])->name('carro.compras');
Route::get('/verificar', [App\Http\Controllers\PublicoController::class, 'verificar'])->name('carro.compra.verificar');
Route::get('/comprobante/{pedidoId}/{pagoId}', [App\Http\Controllers\PublicoController::class, 'comprobantePago'])->name('comprobante.pago');
Route::get('/detalle/{slug}', [App\Http\Controllers\PublicoController::class, 'detalle'])->name('detalle');

Route::get('/redireccionar/{pedidoId}/{pagoId}', [App\Http\Controllers\TransbankController::class, 'redireccionar'])->name('transbank.redireccionar');
Route::get('/respuesta/{pedidoId}/{pagoId}', [App\Http\Controllers\TransbankController::class, 'respuesta'])->name('transbank.respuesta');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/micuenta', [App\Http\Controllers\PrivadoController::class, 'micuenta'])->name('micuenta');    
});

Route::middleware(['auth', 'verified'])->prefix("admin/")->group(function () {
    Route::prefix("subproductos/")->group(function () {
        Route::get('/list', [App\Http\Controllers\ProductosController::class, 'subproductos'])->name('subproductos.list');    
    });
    Route::prefix("reportes/")->group(function () {
        Route::get('/subproductos', [App\Http\Controllers\ReporteSubproductosController::class, 'proveedor'])->name('reportes.subproductos');
    });
    Route::prefix("productos/")->group(function () {
        Route::get('/list', [App\Http\Controllers\ProductosController::class, 'productos'])->name('productos.list');    
    });
    Route::prefix("categorias/")->group(function () {
        Route::get('/list', [App\Http\Controllers\ProductosController::class, 'categorias'])->name('categorias.list');    
    });
    Route::prefix("subcategorias/")->group(function () {
        Route::get('/list', [App\Http\Controllers\ProductosController::class, 'subcategorias'])->name('subcategorias.list');    
    });        

    Route::prefix("clientes/")->group(function () {
        Route::get('/list', [App\Http\Controllers\ClientesController::class, 'list'])->name('clientes.list');    
    });
    Route::prefix("pedidos/")->group(function () {
        Route::get('/list', [App\Http\Controllers\PedidosController::class, 'list'])->name('pedidos.list');
        Route::get('/caja', [App\Http\Controllers\PedidosController::class, 'caja'])->name('pedidos.caja');    
    });
    Route::prefix("caja/")->group(function () {
        Route::get('/listado', [App\Http\Controllers\CajaController::class, 'listado'])->name('caja.listado');
        Route::get('/listado.pdf', [App\Http\Controllers\CajaController::class, 'listadoPdf'])->name('caja.listado.pdf');
        Route::get('/listado.xlsx', [App\Http\Controllers\CajaController::class, 'listadoExcel'])->name('caja.listado.excel');
        Route::get('/{caja}/informe.pdf', [App\Http\Controllers\CajaController::class, 'informePdf'])->whereNumber('caja')->name('caja.informe.pdf');
        Route::get('/movimientos/{movimiento}/pdf', [App\Http\Controllers\CajaController::class, 'retiroPdf'])->whereNumber('movimiento')->name('caja.movimiento.pdf');
    });
    Route::prefix("compras/")->group(function () {
        Route::get('/list', [App\Http\Controllers\ComprasController::class, 'list'])->name('compras.list');
        Route::get('/recepcion', [App\Http\Controllers\ComprasController::class, 'recepcion'])->name('compras.recepcion');
        Route::get('/estadisticas', [App\Http\Controllers\ComprasController::class, 'estadisticas'])->name('compras.estadisticas');
        Route::get('/facturas', [App\Http\Controllers\ComprasController::class, 'facturas'])->name('compras.facturas');
        Route::get('/facturas/subir', [App\Http\Controllers\ComprasController::class, 'facturaSubir'])->name('compras.facturas.subir');
        Route::get('/facturas/{carga}', [App\Http\Controllers\ComprasController::class, 'facturaRevisar'])->whereNumber('carga')->name('compras.facturas.revisar');
        Route::get('/facturas/{carga}/archivo', [App\Http\Controllers\ComprasController::class, 'facturaArchivo'])->whereNumber('carga')->name('compras.facturas.archivo');
    });
    Route::prefix("reportes/")->group(function () {
        Route::get('/ventas', [App\Http\Controllers\ReportesController::class, 'ventas'])->name('reportes.ventas');
        Route::prefix('analisis/')->group(function () {
            $c = App\Http\Controllers\AnalisisVentasController::class;
            Route::get('/', [$c, 'index'])->name('analisis.ventas');
            Route::get('/excel', [$c, 'excel'])->name('analisis.ventas.excel');
            Route::get('/json', [$c, 'json'])->name('analisis.ventas.json');
            Route::get('/{analisis}/excel', [$c, 'excelAnalisis'])->whereNumber('analisis')->name('analisis.ventas.excel.analisis');
            Route::get('/{analisis}/pdf', [$c, 'pdf'])->whereNumber('analisis')->name('analisis.ventas.pdf');
        });
    });
    Route::prefix("dashboard/")->group(function () {
        Route::get('/list', [App\Http\Controllers\DashboardController::class, 'list'])->name('dashboard');    
    });
    Route::prefix("proveedores/")->group(function () {
        Route::get('/list', [App\Http\Controllers\ProveedoresController::class, 'list'])->name('proveedores.list');
    });
    Route::prefix("materiaPrima/")->group(function () {
        Route::get('/list', [App\Http\Controllers\MateriaPrimaController::class, 'list'])->name('materia.prima.list');
        Route::get('/crear', [App\Http\Controllers\MateriaPrimaController::class, 'crear'])->name('materia.prima.crear');    
        Route::get('/importar', [App\Http\Controllers\MateriaPrimaImportarController::class, 'importar'])->name('materia.prima.importar');
    });
    Route::prefix("stock/")->group(function () {
        Route::get('/panel', [App\Http\Controllers\StockController::class, 'panel'])->name('stock.panel');
        Route::get('/inventario', [App\Http\Controllers\StockController::class, 'inventario'])->name('stock.inventario');
        Route::get('/movimientos', [App\Http\Controllers\StockController::class, 'movimientos'])->name('stock.movimientos');
        Route::get('/conteo', [App\Http\Controllers\StockController::class, 'conteo'])->name('stock.conteo');
        Route::get('/configuracion', [App\Http\Controllers\StockController::class, 'configuracion'])->name('stock.configuracion');
    });
    Route::prefix("comunicaciones/")->group(function () {
        $c = App\Http\Controllers\ComunicacionesController::class;
        Route::get('/panel', [$c, 'panel'])->name('comunicaciones.panel');
        Route::get('/plantillas', [$c, 'plantillas'])->name('comunicaciones.plantillas');
        Route::get('/enviar', [$c, 'enviar'])->name('comunicaciones.enviar');
        Route::get('/campanas', [$c, 'campanas'])->name('comunicaciones.campanas');
        Route::get('/campanas/{campanaId}', [$c, 'campana'])->whereNumber('campanaId')->name('comunicaciones.campanas.detalle');
        Route::get('/historial', [$c, 'historial'])->name('comunicaciones.historial');
        Route::get('/chat/{conversacionId?}', [$c, 'chat'])->whereNumber('conversacionId')->name('comunicaciones.chat');
        Route::get('/consentimientos', [$c, 'consentimientos'])->name('comunicaciones.consentimientos');
        Route::get('/exportar', [$c, 'exportar'])->name('comunicaciones.exportar');
        Route::get('/media/{mensaje}', [$c, 'media'])->whereNumber('mensaje')->name('comunicaciones.media');
    });
    Route::prefix("recetas/")->group(function () {
        Route::get('/list', [App\Http\Controllers\RecetasController::class, 'list'])->name('recetas.list');
        Route::get('/crear', [App\Http\Controllers\RecetasController::class, 'crear'])->name('recetas.crear');
        Route::get('/editar/{recetaId}', [App\Http\Controllers\RecetasController::class, 'editar'])->whereNumber('recetaId')->name('recetas.editar');
    });
});

Route::get('/auth/google', [App\Http\Controllers\PublicoController::class, 'googleLogin'])->name('google.login');
Route::get('/auth/google/respuesta', [App\Http\Controllers\PublicoController::class, 'googleLoginRespuesta'])->name('google.login.respuesta');

// Comunicaciones: webhooks de Meta y Brevo (públicos; se validan por firma / token) y enlace de baja firmado
Route::get('/webhooks/whatsapp', [App\Http\Controllers\WhatsappWebhookController::class, 'verificar'])->name('webhooks.whatsapp.verificar');
Route::post('/webhooks/whatsapp', [App\Http\Controllers\WhatsappWebhookController::class, 'recibir'])->name('webhooks.whatsapp.recibir');
Route::post('/webhooks/brevo', [App\Http\Controllers\BrevoWebhookController::class, 'recibir'])->name('webhooks.brevo');
Route::get('/comunicaciones/baja/{user}', App\Http\Controllers\BajaController::class)->middleware(['signed', 'throttle:20,1'])->name('comunicaciones.baja');

require __DIR__.'/settings.php';
