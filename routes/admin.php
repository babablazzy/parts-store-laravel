<?php

use App\Http\Controllers\Account\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\BlogCategoryController;
use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ContentPageController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\InventoryAdjustmentController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PostController;
use App\Http\Controllers\Admin\ProductActionController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductImportController;
use App\Http\Controllers\Admin\ProductTypeController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\ShipmentController;
use App\Http\Controllers\Admin\ShippingMethodController;
use App\Http\Controllers\Admin\ShippingZoneController;
use App\Http\Controllers\Admin\SupportInboxController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin Routes
|--------------------------------------------------------------------------
|
| The store's single Super Admin. Everyone signs in at /login; the old
| /admin/login address forwards there. The "admin" middleware lets in the
| active admin only.
|
*/

Route::prefix('admin')->name('admin.')->group(function () {
    // One sign-in page for everyone: keep old bookmarks working.
    Route::get('login', fn () => redirect()->route('login', ['return' => '/admin'], 301))->name('login');

    Route::middleware(['admin', 'no-store'])->group(function () {
        Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

        Route::get('/', DashboardController::class)->name('dashboard');

        // Products
        Route::post('products/bulk', [ProductActionController::class, 'bulk'])->name('products.bulk');
        Route::patch('products/{product:id}/status', [ProductActionController::class, 'status'])->name('products.status');
        Route::post('products/{product:id}/duplicate', [ProductActionController::class, 'duplicate'])->name('products.duplicate');
        Route::post('products/{product:id}/inventory-adjustments', [InventoryAdjustmentController::class, 'store'])->name('products.inventory-adjustments.store');
        Route::resource('products', ProductController::class)
            ->scoped(['product' => 'id'])
            ->middlewareFor(['store', 'update'], 'throttle:admin-uploads');

        // Catalogue structure
        Route::middleware('can:manage-catalogue-structure')->group(function () {
            Route::patch('categories/{category:id}/archive', [CategoryController::class, 'archive'])->name('categories.archive');
            Route::patch('categories/{category:id}/restore', [CategoryController::class, 'restore'])->name('categories.restore');
            Route::resource('categories', CategoryController::class)->except('show')->scoped(['category' => 'id']);

            Route::patch('brands/{brand:id}/archive', [BrandController::class, 'archive'])->name('brands.archive');
            Route::patch('brands/{brand:id}/restore', [BrandController::class, 'restore'])->name('brands.restore');
            Route::resource('brands', BrandController::class)->except('show')->scoped(['brand' => 'id']);

            Route::resource('product-types', ProductTypeController::class)->except('show')->scoped(['product_type' => 'id']);
        });

        // Import and export
        Route::middleware('can:import-export-products')->group(function () {
            Route::get('imports', [ProductImportController::class, 'create'])->name('imports.create');
            Route::post('imports/preview', [ProductImportController::class, 'preview'])->middleware('throttle:admin-uploads')->name('imports.preview');
            Route::post('imports', [ProductImportController::class, 'store'])->name('imports.store');
            Route::get('imports/template', [ProductImportController::class, 'template'])->name('imports.template');
            Route::get('exports/products', [ProductImportController::class, 'export'])->name('exports.products');
        });

        // Orders
        Route::middleware('can:view-orders')->group(function () {
            Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
            Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');
            Route::get('orders/{order}/invoice', [OrderController::class, 'invoice'])->name('orders.invoice');
            Route::post('orders/{order}/status', [OrderController::class, 'updateStatus'])->middleware('can:manage-orders')->name('orders.status');
            Route::post('orders/{order}/notes', [OrderController::class, 'storeNote'])->middleware('can:manage-orders')->name('orders.notes.store');
            Route::post('orders/{order}/refunds', [OrderController::class, 'refund'])->middleware(['can:process-refunds', 'throttle:10,1'])->name('orders.refunds.store');

            // Fulfilment (carrier calls are rate limited to protect the API account).
            Route::middleware(['can:manage-orders', 'throttle:30,1'])->group(function () {
                Route::post('orders/{order}/shipments/quote', [ShipmentController::class, 'quote'])->name('orders.shipments.quote');
                Route::post('orders/{order}/shipments', [ShipmentController::class, 'store'])->name('orders.shipments.store');
                Route::post('shipments/{shipment}/resolve', [ShipmentController::class, 'resolve'])->name('shipments.resolve');
                Route::post('shipments/{shipment}/status', [ShipmentController::class, 'updateStatus'])->name('shipments.status');
                Route::post('shipments/{shipment}/refresh', [ShipmentController::class, 'refresh'])->name('shipments.refresh');
            });
        });

        // Shipping and coupons
        Route::middleware('can:manage-shipping')->group(function () {
            Route::get('shipping', [ShippingZoneController::class, 'index'])->name('shipping.index');
            Route::resource('shipping/zones', ShippingZoneController::class)->except(['index', 'show'])->names('shipping.zones');
            Route::resource('shipping/zones.methods', ShippingMethodController::class)->except(['index', 'show'])->names('shipping.methods');
        });
        Route::resource('coupons', CouponController::class)->except('show')->middleware('can:manage-coupons');

        // Integration and store settings (super admins only)
        Route::middleware('can:manage-settings')->prefix('settings')->name('settings.')->group(function () {
            Route::get('/', [SettingsController::class, 'edit'])->name('edit');
            Route::put('/', [SettingsController::class, 'update'])->middleware('throttle:20,1')->name('update');
            Route::post('test/gig', [SettingsController::class, 'testGig'])->middleware('throttle:6,1')->name('test-gig');
            Route::post('test/email', [SettingsController::class, 'testEmail'])->middleware('throttle:3,1')->name('test-email');
        });

        // Customers
        Route::middleware('can:manage-customers')->prefix('customers')->name('customers.')->group(function () {
            Route::get('/', [CustomerController::class, 'index'])->name('index');
            Route::get('{customer:id}', [CustomerController::class, 'show'])->name('show');
            Route::post('{customer:id}/status', [CustomerController::class, 'updateStatus'])->name('status');
            Route::post('{customer:id}/password-reset', [CustomerController::class, 'sendPasswordReset'])->middleware('throttle:6,1')->name('password-reset');
        });

        // Reports
        Route::middleware('can:view-reports')->group(function () {
            Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
            Route::get('reports/export/{type}', [ReportController::class, 'export'])->middleware('throttle:10,1')->name('reports.export');
        });

        // Content (pages and blog)
        Route::middleware('can:manage-content')->prefix('content')->name('content.')->group(function () {
            Route::post('preview', [ContentPageController::class, 'preview'])->middleware('throttle:60,1')->name('preview');
            Route::resource('pages', ContentPageController::class)->except('show')->scoped(['page' => 'id']);
            Route::resource('posts', PostController::class)->except('show')->scoped(['post' => 'id'])->middlewareFor(['store', 'update'], 'throttle:admin-uploads');
            Route::get('blog-categories', [BlogCategoryController::class, 'index'])->name('categories.index');
            Route::post('blog-categories', [BlogCategoryController::class, 'store'])->name('categories.store');
            Route::put('blog-categories/{category:id}', [BlogCategoryController::class, 'update'])->name('categories.update');
            Route::delete('blog-categories/{category:id}', [BlogCategoryController::class, 'destroy'])->name('categories.destroy');
        });

        // Support inbox
        Route::middleware('can:manage-support-chat')->prefix('support')->name('support.')->group(function () {
            Route::get('/', [SupportInboxController::class, 'index'])->name('index');
            Route::post('heartbeat', [SupportInboxController::class, 'heartbeat'])->middleware('throttle:10,1')->name('heartbeat');
            Route::get('{conversation}', [SupportInboxController::class, 'show'])->name('show');
            Route::post('{conversation}/status', [SupportInboxController::class, 'updateStatus'])->name('status');
        });

        Route::get('audit-log', [AuditLogController::class, 'index'])->middleware('can:view-audit-log')->name('audit-logs.index');
    });
});
