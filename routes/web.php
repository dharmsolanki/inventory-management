<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\BusinessProfileController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\BarcodeController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\ReportController;
use Illuminate\Http\Request;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\StoreController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\DayBillController;
use App\Http\Controllers\PlanController;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }

    return view('landing');
})->name('home');

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified', 'active'])
    ->name('dashboard');

Route::middleware('auth')->get('/account/pending', function (Request $request) {
    $user = $request->user();

    if ($user->hasAccess()) {
        return redirect()->route('dashboard');
    }

    return view('account.pending', ['expired' => $user->isExpired()]);
})->name('account.pending');

Route::middleware(['auth', 'verified', 'active', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::get('/users/{user}', [AdminUserController::class, 'show'])->name('users.show');
        Route::put('/users/{user}', [AdminUserController::class, 'update'])->name('users.update');
        Route::post('/users/{user}/activate', [AdminUserController::class, 'activate'])->name('users.activate');
        Route::post('/users/{user}/deactivate', [AdminUserController::class, 'deactivate'])->name('users.deactivate');
    });

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
});

Route::middleware(['auth', 'verified', 'active'])->group(function () {
    // owner + staff
    Route::resource('products', ProductController::class)->only(['index']);
    Route::resource('customers', CustomerController::class)->except(['show', 'destroy']);

    Route::get('/stores', [StoreController::class, 'index'])->name('stores.index');
    Route::post('/stores', [StoreController::class, 'store'])->name('stores.store');
    Route::post('/stores/switch', [StoreController::class, 'switchStore'])->name('stores.switch');

    Route::get('/staff', [StaffController::class, 'index'])->name('staff.index');
    Route::post('/staff', [StaffController::class, 'store'])->name('staff.store');
    Route::post('/staff/{staff}/toggle', [StaffController::class, 'toggle'])->name('staff.toggle');

    Route::get('/business-profile', [BusinessProfileController::class, 'edit'])->name('business-profile.edit');
    Route::put('/business-profile', [BusinessProfileController::class, 'update'])->name('business-profile.update');

    Route::get('/barcodes', [BarcodeController::class, 'index'])->name('barcodes.index');
    Route::post('/barcodes/print', [BarcodeController::class, 'print'])->name('barcodes.print');

    Route::get('/billing', [BillingController::class, 'create'])->name('billing.create');
    Route::get('/billing/products', [BillingController::class, 'products'])->name('billing.products');
    Route::post('/billing', [BillingController::class, 'store'])->name('billing.store');
    Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
    Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
    Route::get('/day-bill', [DayBillController::class, 'show'])->name('day-bill.show');

    // sirf owner
    Route::middleware('owner')->group(function () {
        Route::resource('products', ProductController::class)->except(['index', 'show']);
        Route::delete('/customers/{customer}', [CustomerController::class, 'destroy'])->name('customers.destroy');

        Route::get('/products/{product}/stock', [StockController::class, 'create'])->name('products.stock.create');
        Route::post('/products/{product}/stock', [StockController::class, 'store'])->name('products.stock.store');
        Route::post('/products/{product}/stock/adjust', [StockController::class, 'adjust'])->name('products.stock.adjust');

        Route::post('/invoices/{invoice}/cancel', [InvoiceController::class, 'cancel'])->name('invoices.cancel');

        Route::get('/purchases', [PurchaseController::class, 'index'])->name('purchases.index');
        Route::get('/purchases/create', [PurchaseController::class, 'create'])->name('purchases.create');
        Route::post('/purchases', [PurchaseController::class, 'store'])->name('purchases.store');
        Route::get('/purchases/{purchase}', [PurchaseController::class, 'show'])->name('purchases.show');

        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    });
});

// 'active' middleware nahi: expired user ko bhi pay karna hai
Route::middleware('auth')->group(function () {
    Route::get('/plan', [PlanController::class, 'index'])->name('plan.index');
    Route::post('/plan/order', [PlanController::class, 'order'])->name('plan.order');
    Route::post('/plan/verify', [PlanController::class, 'verify'])->name('plan.verify');
});

Route::post('/webhook/razorpay', [PlanController::class, 'webhook']);

require __DIR__ . '/auth.php';
