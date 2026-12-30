<?php

use App\Enums\StoreSection;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Erp\BackorderController;
use App\Http\Controllers\Erp\CatalogController;
use App\Http\Controllers\Erp\CategoryController;
use App\Http\Controllers\Erp\CustomerController;
use App\Http\Controllers\Erp\CustomerMovementController;
use App\Http\Controllers\Erp\DebtController;
use App\Http\Controllers\Erp\DebtPaymentController;
use App\Http\Controllers\Erp\DistributionController;
use App\Http\Controllers\Erp\InventoryController;
use App\Http\Controllers\Erp\OrderController;
use App\Http\Controllers\Erp\OrderPaymentController;
use App\Http\Controllers\Erp\OrderStatusController;
use App\Http\Controllers\Erp\PartnerController;
use App\Http\Controllers\Erp\ProductColorController;
use App\Http\Controllers\Erp\ProductColorStockController;
use App\Http\Controllers\Erp\ProductController;
use App\Http\Controllers\Erp\ProductExportController;
use App\Http\Controllers\Erp\ProductFeaturedController;
use App\Http\Controllers\Erp\ProductImportController;
use App\Http\Controllers\Erp\ProductPhotoController;
use App\Http\Controllers\Erp\ProductPricingController;
use App\Http\Controllers\Erp\ProductQuickUpdateController;
use App\Http\Controllers\Erp\ProductStoryController;
use App\Http\Controllers\Erp\PurchaseController;
use App\Http\Controllers\Erp\PurchasePriceReviewController;
use App\Http\Controllers\Erp\StoreSettingController;
use App\Http\Controllers\Erp\SupplierController;
use App\Http\Controllers\Erp\SupplierPaymentController;
use App\Http\Controllers\Erp\VisitController;
use App\Http\Controllers\Erp\WithdrawalController;
use App\Http\Controllers\Pos\CashController;
use App\Http\Controllers\Pos\CashTransferController;
use App\Http\Controllers\Pos\ExpenseController;
use App\Http\Controllers\Pos\PosController;
use App\Http\Controllers\Pos\SaleController;
use App\Http\Controllers\Shop;
use App\Http\Controllers\Shop\LegacyShopRedirectController;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/*
|--------------------------------------------------------------------------
| Tienda online (pública)
| Con SHOP_DOMAIN (producción: tiendaselah.com.ar) atiende solo en ese dominio, y el ERP y el POS solo
| en la dirección de Render (ver KeepErpOffShopDomain). Sin SHOP_DOMAIN (en la PC) conviven en la misma.
| Va primero: así la portada de la tienda le gana a la "/" del ERP.
|--------------------------------------------------------------------------
*/
Route::domain(config('app.shop_domain'))->name('shop.')->group(function () {
    Route::get('/', Shop\HomeController::class)->name('home');
    Route::get('productos', [Shop\ProductController::class, 'index'])->name('products.index');
    Route::get('producto/{product:slug}', [Shop\ProductController::class, 'show'])->name('products.show');
    Route::get('categoria/{category:slug}', Shop\CategoryController::class)->name('categories.show');

    Route::get('{section}', Shop\SectionController::class)->whereIn('section', StoreSection::cases())->name('sections.show');
    Route::get('novedades', Shop\NewArrivalController::class)->name('new-arrivals');
    Route::get('nosotros', Shop\AboutController::class)->name('about');
    Route::get('preguntas-frecuentes', Shop\FaqController::class)->name('faq');

    // Carrito (en la sesión del visitante) y pedido por WhatsApp
    Route::get('carrito', [Shop\CartController::class, 'index'])->name('cart.index');
    Route::post('carrito', [Shop\CartController::class, 'store'])->name('cart.store');
    Route::patch('carrito/{product}', [Shop\CartController::class, 'update'])->name('cart.update');
    Route::delete('carrito/{product}', [Shop\CartController::class, 'destroy'])->name('cart.destroy');
    // Límite de pedidos por minuto: es un formulario público y no queremos que lo llenen de basura.
    Route::post('pedido', [Shop\OrderController::class, 'store'])->middleware('throttle:10,1')->name('orders.store');
    Route::get('pedido/{order:token}', [Shop\OrderController::class, 'show'])->name('orders.show');

    Route::get('envios-y-cambios', Shop\PolicyController::class)->name('policies');

    // Botón de arrepentimiento: obligatorio para vender online (Resolución 424/2020)
    Route::get('arrepentimiento', [Shop\WithdrawalController::class, 'create'])->name('withdrawals.create');
    Route::post('arrepentimiento', [Shop\WithdrawalController::class, 'store'])->middleware('throttle:10,1,arrepentimiento')->name('withdrawals.store');

    // Contador de visitas. Sin sesión a propósito: guardarla a la vez que "Agregar al carrito" podría pisar el carrito.
    Route::post('visita', Shop\VisitController::class)
        ->withoutMiddleware([StartSession::class, ShareErrorsFromSession::class, PreventRequestForgery::class])
        // Con nombre propio ("visita"): si no, Laravel suma estas visitas al límite de pedidos y no deja comprar.
        ->middleware('throttle:120,1,visita')
        ->name('visits.store');
    // Tocó un botón de WhatsApp para consultar. También sin sesión, por lo mismo.
    Route::post('visita/whatsapp', Shop\WhatsappInquiryController::class)
        ->withoutMiddleware([StartSession::class, ShareErrorsFromSession::class, PreventRequestForgery::class])
        ->middleware('throttle:30,1,visita-whatsapp')
        ->name('visits.whatsapp');
});

// La tienda antes vivía en /tienda: los links viejos (compartidos, pedidos por WhatsApp) llevan a la dirección nueva.
Route::get('tienda/{path?}', LegacyShopRedirectController::class)->where('path', '.*')->name('shop.legacy');

if (config('app.shop_domain')) {
    // En la dirección de Render: "/" entra al ERP y los links de la tienda pasan a su dominio.
    Route::redirect('/', '/erp');
    Route::get('{path}', LegacyShopRedirectController::class)
        ->where('path', 'productos|blanqueria|bazar|novedades|carrito|nosotros|preguntas-frecuentes|(producto|categoria|pedido)/[^/]+')
        ->name('shop.moved');
}

/*
|--------------------------------------------------------------------------
| Ingreso (ERP y punto de venta). No hay registro: los usuarios se crean con `php artisan erp:usuario`.
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('ingresar', [LoginController::class, 'create'])->name('login');
    Route::post('ingresar', [LoginController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
});
Route::post('salir', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

/*
|--------------------------------------------------------------------------
| ERP (backoffice)
|--------------------------------------------------------------------------
*/
Route::prefix('erp')->name('erp.')->middleware('auth')->group(function () {
    // Entrada al ERP: todavía no hay Panel, así que /erp lleva a Productos (sin sesión, primero al login).
    Route::redirect('/', '/erp/productos')->name('home');

    // Antes del resource: si no, "importar" o "exportar" se tomarían como el {product} de productos/{product}.
    Route::get('productos/importar', [ProductImportController::class, 'create'])->name('products.import');
    Route::get('productos/importar/plantilla', [ProductImportController::class, 'template'])->name('products.import.template');
    Route::post('productos/importar/revisar', [ProductImportController::class, 'preview'])->name('products.import.preview');
    Route::post('productos/importar', [ProductImportController::class, 'store'])->name('products.import.store');
    Route::get('productos/exportar', ProductExportController::class)->name('products.export');

    Route::resource('productos', ProductController::class)
        ->parameters(['productos' => 'product'])
        ->names('products');

    Route::resource('categorias', CategoryController::class)
        ->except('show')
        ->parameters(['categorias' => 'category'])
        ->names('categories');

    Route::patch('productos/{product}/precio', ProductPricingController::class)->name('products.pricing');
    Route::patch('productos/{product}/rapido', ProductQuickUpdateController::class)->name('products.quick-update');
    Route::patch('productos/{product}/destacado', ProductFeaturedController::class)->name('products.featured');
    // scopeBindings: el color o la foto tienen que ser de ese producto.
    Route::scopeBindings()->group(function () {
        Route::post('productos/{product}/colores', [ProductColorController::class, 'store'])->name('products.colors.store');
        Route::put('productos/{product}/colores/stock', ProductColorStockController::class)->name('products.colors.stock');
        Route::delete('productos/{product}/colores/{color}', [ProductColorController::class, 'destroy'])->name('products.colors.destroy');
        Route::post('productos/{product}/fotos', [ProductPhotoController::class, 'store'])->name('products.photos.store');
        Route::delete('productos/{product}/fotos/{photo}', [ProductPhotoController::class, 'destroy'])->name('products.photos.destroy');
    });
    Route::get('productos/{product}/historia', ProductStoryController::class)->name('products.story');

    Route::get('inventario', [InventoryController::class, 'index'])->name('inventory.index');
    Route::get('inventario/ajustar', [InventoryController::class, 'create'])->name('inventory.create');
    Route::post('inventario/ajustes', [InventoryController::class, 'store'])->name('inventory.store');

    Route::resource('proveedores', SupplierController::class)
        ->parameters(['proveedores' => 'supplier'])
        ->names('suppliers');
    Route::get('proveedores/{supplier}/pagos/nuevo', [SupplierPaymentController::class, 'create'])->name('suppliers.payments.create');
    Route::post('proveedores/{supplier}/pagos', [SupplierPaymentController::class, 'store'])->name('suppliers.payments.store');

    Route::resource('compras', PurchaseController::class)
        ->only(['index', 'create', 'store', 'show'])
        ->parameters(['compras' => 'purchase'])
        ->names('purchases');
    Route::post('compras/items/{item}/precio', PurchasePriceReviewController::class)->name('purchases.price-review');

    Route::resource('clientes', CustomerController::class)
        ->parameters(['clientes' => 'customer'])
        ->names('customers');
    Route::get('clientes/{customer}/movimientos/nuevo', [CustomerMovementController::class, 'create'])->name('customers.movements.create');
    Route::post('clientes/{customer}/movimientos', [CustomerMovementController::class, 'store'])->name('customers.movements.store');

    // Encargos: productos que un cliente espera y todavía no están en stock
    Route::get('encargos', [BackorderController::class, 'index'])->name('backorders.index');
    Route::get('encargos/nuevo', [BackorderController::class, 'create'])->name('backorders.create');
    Route::post('encargos', [BackorderController::class, 'store'])->name('backorders.store');
    Route::patch('encargos/{backorder}', [BackorderController::class, 'update'])->name('backorders.update');

    // Deudas del negocio y reparto de ganancias entre los socios
    Route::resource('deudas', DebtController::class)
        ->parameters(['deudas' => 'debt'])
        ->names('debts');
    Route::get('deudas/{debt}/devoluciones/nueva', [DebtPaymentController::class, 'create'])->name('debts.payments.create');
    Route::post('deudas/{debt}/devoluciones', [DebtPaymentController::class, 'store'])->name('debts.payments.store');
    Route::delete('deudas/{debt}/devoluciones/{payment}', [DebtPaymentController::class, 'destroy'])->scopeBindings()->name('debts.payments.destroy');
    Route::get('repartos/nuevo', [DistributionController::class, 'create'])->name('distributions.create');
    Route::post('repartos', [DistributionController::class, 'store'])->name('distributions.store');
    Route::delete('repartos/{distribution}', [DistributionController::class, 'destroy'])->name('distributions.destroy');
    Route::patch('socios/{partner}', [PartnerController::class, 'update'])->name('partners.update');

    Route::get('catalogo', [CatalogController::class, 'index'])->name('catalog.index');
    Route::get('catalogo/pdf', [CatalogController::class, 'pdf'])->name('catalog.pdf');

    Route::get('pedidos', [OrderController::class, 'index'])->name('orders.index');
    Route::get('pedidos/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('pedidos/{order}/estado', OrderStatusController::class)->name('orders.status');
    Route::post('pedidos/{order}/cobro', [OrderPaymentController::class, 'store'])->name('orders.payment.store');
    Route::delete('pedidos/{order}/cobro', [OrderPaymentController::class, 'destroy'])->name('orders.payment.destroy');

    Route::get('arrepentimientos', [WithdrawalController::class, 'index'])->name('withdrawals.index');
    Route::patch('arrepentimientos/{withdrawal}', [WithdrawalController::class, 'update'])->name('withdrawals.update');

    Route::get('visitas', VisitController::class)->name('visits.index');

    Route::get('tienda', [StoreSettingController::class, 'edit'])->name('store.edit');
    Route::put('tienda', [StoreSettingController::class, 'update'])->name('store.update');
});

/*
|--------------------------------------------------------------------------
| Punto de venta (mostrador)
|--------------------------------------------------------------------------
*/
Route::prefix('pos')->name('pos.')->middleware('auth')->group(function () {
    Route::get('/', PosController::class)->name('index');

    Route::get('ventas', [SaleController::class, 'index'])->name('sales.index');
    Route::post('ventas', [SaleController::class, 'store'])->name('sales.store');
    Route::get('ventas/{sale}', [SaleController::class, 'show'])->name('sales.show');
    Route::get('ventas/{sale}/ticket', [SaleController::class, 'ticket'])->name('sales.ticket');

    // Caja: resumen del período + gastos
    Route::get('caja', CashController::class)->name('cash.index');
    Route::resource('caja/gastos', ExpenseController::class)
        ->except(['index', 'show'])
        ->parameters(['gastos' => 'expense'])
        ->names('expenses');
    Route::resource('caja/pases', CashTransferController::class)
        ->only(['create', 'store', 'destroy'])
        ->parameters(['pases' => 'transfer'])
        ->names('transfers');
});
