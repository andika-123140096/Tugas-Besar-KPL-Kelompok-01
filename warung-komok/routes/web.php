<?php



use App\Http\Controllers\Account\AccountAdministrationController;

use App\Http\Controllers\Account\AddressController;

use App\Http\Controllers\Account\PasswordController;

use App\Http\Controllers\Account\PasswordRecoveryController;

use App\Http\Controllers\Account\ProfileController;

use App\Http\Controllers\Account\SessionController;

use App\Http\Controllers\Auth\AuthenticatedSessionController;

use App\Http\Controllers\Auth\RegisteredUserController;

use App\Http\Controllers\Auth\ResetPasswordController;

use App\Http\Controllers\CartController;

use App\Http\Controllers\CatalogController;

use App\Http\Controllers\CheckoutController;

use App\Http\Controllers\OrderController;

use App\Http\Controllers\Owner\AuditLogController;

use App\Http\Controllers\Owner\StatisticsController;

use App\Http\Controllers\Owner\StoreSettingController;

use App\Http\Controllers\ProductPhotoController;

use App\Http\Controllers\Staff\OrderController as StaffOrderController;

use App\Http\Controllers\Staff\ProductController;

use Illuminate\Support\Facades\Route;



Route::get('/', [CatalogController::class, 'index'])->name('home');

Route::get('/produk/{product}/foto', [ProductPhotoController::class, 'show'])->where('product', '[0-9A-Za-z]{26}')->name('products.photo');



Route::middleware('guest')->group(function (): void {

    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');

    Route::post('/register', [RegisteredUserController::class, 'store'])->middleware('throttle:registration')->name('register.store');

    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');

    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:login')->name('login.store');

});



Route::middleware('auth')->group(function (): void {

    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::patch('/akun/profil', [ProfileController::class, 'update'])->name('account.profile.update');

    Route::get('/akun/alamat', [AddressController::class, 'edit'])->middleware('role:pembeli')->name('account.address.edit');

    Route::patch('/akun/alamat', [AddressController::class, 'update'])->middleware('role:pembeli')->name('account.address.update');

    Route::get('/akun/password', [PasswordController::class, 'edit'])->name('account.password.edit');

    Route::put('/akun/password', [PasswordController::class, 'update'])->name('account.password.update');

    Route::get('/akun/sesi', [SessionController::class, 'index'])->name('account.sessions.index');

    Route::delete('/akun/sesi/lainnya', [SessionController::class, 'destroyOthers'])->name('account.sessions.destroy-others');

    Route::delete('/akun/sesi/{handle}', [SessionController::class, 'destroy'])->where('handle', '[a-f0-9]{64}')->name('account.sessions.destroy');

    Route::get('/akun/profil', [ProfileController::class, 'show'])->name('account.profile.edit');

});



Route::middleware(['auth', 'role:pembeli'])->group(function (): void {

    Route::get('/keranjang', [CartController::class, 'index'])->name('cart.index');

    Route::post('/keranjang', [CartController::class, 'store'])->name('cart.store');

    Route::patch('/keranjang/{cartItem}', [CartController::class, 'update'])->whereNumber('cartItem')->name('cart.update');

    Route::delete('/keranjang/{cartItem}', [CartController::class, 'destroy'])->whereNumber('cartItem')->name('cart.destroy');



    Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');

    Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:checkout')->name('checkout.store');

    Route::get('/checkout/{order}', [CheckoutController::class, 'summary'])->where('order', '[0-9A-Za-z]{26}')->name('checkout.summary');

    Route::get('/checkout/{order}/qris', [CheckoutController::class, 'qris'])->where('order', '[0-9A-Za-z]{26}')->name('checkout.qris');



    Route::get('/pesanan', [OrderController::class, 'index'])->name('orders.index');

    Route::get('/pesanan/{order}', [OrderController::class, 'show'])->where('order', '[0-9A-Za-z]{26}')->name('orders.show');

    Route::get('/pesanan/{order}/qris', [OrderController::class, 'qris'])->where('order', '[0-9A-Za-z]{26}')->name('orders.qris');

    Route::get('/pesanan/{order}/bukti-pembayaran', [OrderController::class, 'paymentProof'])->where('order', '[0-9A-Za-z]{26}')->name('orders.payment-proof');

    Route::post('/pesanan/{order}/bukti-pembayaran', [OrderController::class, 'uploadPaymentProof'])->where('order', '[0-9A-Za-z]{26}')->middleware('throttle:payment-proof')->name('orders.payment-proof.store');

});



Route::get('/reset/{token}', [ResetPasswordController::class, 'edit'])->name('password.reset');

Route::post('/reset/{token}', [ResetPasswordController::class, 'update'])->middleware('throttle:recovery-use')->name('password.update');



Route::middleware(['auth', 'role:staf'])->prefix('staf/pesanan')->name('staff.orders.')->group(function (): void {

    Route::get('/', [StaffOrderController::class, 'index'])->name('index');

    Route::get('/{order}', [StaffOrderController::class, 'show'])->where('order', '[0-9A-Za-z]{26}')->name('show');

    Route::get('/{order}/qris', [StaffOrderController::class, 'qris'])->where('order', '[0-9A-Za-z]{26}')->name('qris');

    Route::get('/{order}/bukti-pembayaran', [StaffOrderController::class, 'paymentProof'])->where('order', '[0-9A-Za-z]{26}')->name('payment-proof');

    Route::post('/{order}/verifikasi', [StaffOrderController::class, 'verify'])->where('order', '[0-9A-Za-z]{26}')->name('verify');

    Route::post('/{order}/tolak', [StaffOrderController::class, 'reject'])->where('order', '[0-9A-Za-z]{26}')->name('reject');

    Route::post('/{order}/kirim', [StaffOrderController::class, 'ship'])->where('order', '[0-9A-Za-z]{26}')->name('ship');

    Route::post('/{order}/selesai', [StaffOrderController::class, 'complete'])->where('order', '[0-9A-Za-z]{26}')->name('complete');

});



Route::middleware(['auth', 'role:staf'])->prefix('staf/produk')->name('staff.products.')->group(function (): void {

    Route::get('/', [ProductController::class, 'index'])->name('index');

    Route::get('/buat', [ProductController::class, 'create'])->name('create');

    Route::post('/', [ProductController::class, 'store'])->name('store');

    Route::get('/{product}/ubah', [ProductController::class, 'edit'])->where('product', '[0-9A-Za-z]{26}')->name('edit');

    Route::put('/{product}', [ProductController::class, 'update'])->where('product', '[0-9A-Za-z]{26}')->name('update');

    Route::get('/{product}/hapus', [ProductController::class, 'confirmDelete'])->where('product', '[0-9A-Za-z]{26}')->name('destroy.confirm');

    Route::delete('/{product}', [ProductController::class, 'destroy'])->where('product', '[0-9A-Za-z]{26}')->name('destroy');

});



Route::middleware(['auth', 'role:owner'])->prefix('owner/statistik')->name('owner.statistics.')->group(function (): void {

    Route::get('/', [StatisticsController::class, 'index'])->name('index');

});



Route::middleware(['auth', 'role:owner'])->prefix('owner/pengaturan')->name('owner.settings.')->group(function (): void {

    Route::get('/', [StoreSettingController::class, 'edit'])->name('edit');

    Route::patch('/', [StoreSettingController::class, 'update'])->name('update');

    Route::get('/qris', [StoreSettingController::class, 'qris'])->name('qris');

});



Route::middleware(['auth', 'role:owner'])->prefix('owner/audit-log')->name('owner.audit.')->group(function (): void {

    Route::get('/', [AuditLogController::class, 'index'])->name('index');

    Route::get('/{auditLog}', [AuditLogController::class, 'show'])->whereNumber('auditLog')->name('show');

});



Route::middleware(['auth', 'role:staf'])->prefix('staf/pembeli')->name('staff.customers.')->group(function (): void {

    Route::get('/', [AccountAdministrationController::class, 'index'])->name('index');

    Route::get('/{user}/reset', [PasswordRecoveryController::class, 'confirm'])->name('recovery.confirm');

    Route::post('/{user}/reset', [PasswordRecoveryController::class, 'issue'])->middleware('throttle:recovery-issue')->name('recovery.issue');

    Route::get('/{user}', [AccountAdministrationController::class, 'show'])->name('show');

    Route::get('/{user}/blokir', [AccountAdministrationController::class, 'confirmBlock'])->name('block.confirm');

    Route::post('/{user}/blokir', [AccountAdministrationController::class, 'block'])->name('block');

    Route::get('/{user}/buka-blokir', [AccountAdministrationController::class, 'confirmUnblock'])->name('unblock.confirm');

    Route::post('/{user}/buka-blokir', [AccountAdministrationController::class, 'unblock'])->name('unblock');

});



Route::middleware(['auth', 'role:owner'])->prefix('owner/staf')->name('owner.staff.')->group(function (): void {

    Route::get('/', [AccountAdministrationController::class, 'index'])->name('index');

    Route::get('/buat', [PasswordRecoveryController::class, 'create'])->name('create');

    Route::post('/', [PasswordRecoveryController::class, 'store'])->middleware('throttle:recovery-issue')->name('store');

    Route::get('/{user}/reset', [PasswordRecoveryController::class, 'confirm'])->name('recovery.confirm');

    Route::post('/{user}/reset', [PasswordRecoveryController::class, 'issue'])->middleware('throttle:recovery-issue')->name('recovery.issue');

    Route::get('/{user}', [AccountAdministrationController::class, 'show'])->name('show');

    Route::get('/{user}/hapus', [AccountAdministrationController::class, 'confirmDelete'])->name('destroy.confirm');

    Route::delete('/{user}', [AccountAdministrationController::class, 'destroy'])->name('destroy');

});

