<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\DeliveryController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StaffLogisticController;
use App\Http\Controllers\StockAdjustmentController;
use App\Http\Controllers\StokController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\SystemSettingController;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Laravel\Socialite\Facades\Socialite;

// --- REDIRECT UTAMA ---
Route::get('/', function () {
    if (Auth::check()) {
        return Auth::user()->isAdmin()
            ? redirect()->route('dashboard')
            : redirect()->route('staff.dashboard');
    }

    return redirect()->route('login');
});

// --- RUTE PROFIL (ADMIN & STAFF LOGISTIC) ---
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Legacy operational alias redirecting to the user's role home
    Route::get('/admin/admdash', [AdminController::class, 'dashboardTeman'])->name('admin.admdash');
});

// --- RUTE ROLE: ADMIN (CONSOLIDATED EXECUTIVE + WAREHOUSE MANAGEMENT) ---
Route::middleware(['auth', 'role:admin'])->group(function () {
    // Dashboard & Legacy Superadmin Alias
    Route::get('/admin/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/superadmin/dashboard', fn () => redirect()->route('dashboard'))->name('superadmin.dashboard');

    // Manajemen User (Admin & Staff Logistic)
    Route::get('/admin/users', [AdminController::class, 'users'])->name('admin.users.index');
    Route::post('/admin/user/{id}/jabatan', [AdminController::class, 'updateJabatan'])->name('admin.user.update.jabatan');
    Route::post('/admin/user/{id}/role', [AdminController::class, 'role'])->name('admin.user.role');
    Route::post('/admin/user/{id}/toggle', [AdminController::class, 'toggle'])->name('admin.user.toggle');
    Route::delete('/admin/user/{id}', [AdminController::class, 'delete'])->name('admin.user.delete');
    Route::get('/admin/approve/{id}', [RegisteredUserController::class, 'approveUser'])->name('admin.approve');

    // Fitur Barang
    Route::get('/admin/barang', [ItemController::class, 'index'])->name('barang.index');
    Route::post('/admin/barang', [ItemController::class, 'store'])->name('barang.store');
    Route::delete('/admin/barang/{id}', [ItemController::class, 'destroy'])->name('barang.destroy');
    Route::get('/admin/barang/{id}/edit', [ItemController::class, 'edit'])->name('barang.edit');
    Route::put('/admin/barang/{id}', [ItemController::class, 'update'])->name('barang.update');

    // Fitur Supplier & Klasifikasi
    Route::get('/admin/suppliers', [SupplierController::class, 'index'])->name('suppliers.index');
    Route::post('/admin/suppliers', [SupplierController::class, 'store'])->name('suppliers.store');
    Route::get('/admin/suppliers/{supplier}', [SupplierController::class, 'show'])->name('suppliers.show');
    Route::get('/admin/suppliers/{supplier}/edit', [SupplierController::class, 'edit'])->name('suppliers.edit');
    Route::put('/admin/suppliers/{supplier}', [SupplierController::class, 'update'])->name('suppliers.update');
    Route::delete('/admin/suppliers/{supplier}', [SupplierController::class, 'destroy'])->name('suppliers.destroy');

    // Fitur Stok
    Route::get('/admin/stok', [StokController::class, 'index'])->name('stok.index');
    Route::post('/admin/stok', [StokController::class, 'store'])->name('stok.store');

    // Persetujuan Penyesuaian Stok (Stock Adjustments)
    Route::get('/admin/adjustments', [StockAdjustmentController::class, 'index'])->name('admin.adjustments.index');
    Route::post('/admin/adjustments/{adjustment}/approve', [StockAdjustmentController::class, 'approve'])->name('admin.adjustments.approve');
    Route::post('/admin/adjustments/{adjustment}/reject', [StockAdjustmentController::class, 'reject'])->name('admin.adjustments.reject');

    // Monitoring Pengiriman (Delivery Tracking)
    Route::get('/admin/deliveries', [DeliveryController::class, 'index'])->name('admin.deliveries.index');
    Route::get('/admin/deliveries/{transaction}', [DeliveryController::class, 'show'])->name('admin.deliveries.show');
    Route::post('/admin/deliveries/{transaction}/status', [DeliveryController::class, 'updateStatus'])->name('admin.deliveries.update');

    // Fitur Laporan
    Route::get('/admin/laporan', [LaporanController::class, 'index'])->name('laporan.index');
    Route::get('/admin/laporan/export/{type}', [LaporanController::class, 'export'])->name('laporan.export');

    // Activity Logs & System Settings
    Route::get('/admin/activity-logs', [ActivityLogController::class, 'index'])->name('admin.activity-logs.index');
    Route::get('/admin/settings', [SystemSettingController::class, 'index'])->name('admin.settings.index');
    Route::post('/admin/settings', [SystemSettingController::class, 'update'])->name('admin.settings.update');
});

// --- RUTE ROLE: STAFF LOGISTIC ---
Route::middleware(['auth', 'role:staff_logistic'])->prefix('staff')->name('staff.')->group(function () {
    Route::get('/dashboard', [StaffLogisticController::class, 'dashboard'])->name('dashboard');

    Route::get('/incoming', [StaffLogisticController::class, 'incoming'])->name('incoming');
    Route::post('/incoming', [StaffLogisticController::class, 'storeIncoming'])->name('incoming.store');

    Route::get('/outgoing', [StaffLogisticController::class, 'outgoing'])->name('outgoing');
    Route::post('/outgoing', [StaffLogisticController::class, 'storeOutgoing'])->name('outgoing.store');

    Route::get('/picking-packing', [StaffLogisticController::class, 'pickingPacking'])->name('picking');
    Route::post('/picking-packing/{transaction}/pick', [StaffLogisticController::class, 'markPicked'])->name('picking.pick');
    Route::post('/picking-packing/{transaction}/pack', [StaffLogisticController::class, 'markPacked'])->name('picking.pack');

    Route::get('/deliveries', [StaffLogisticController::class, 'deliveries'])->name('deliveries');
    Route::get('/deliveries/{transaction}', [StaffLogisticController::class, 'showDelivery'])->name('deliveries.show');
    Route::post('/deliveries/{transaction}/status', [StaffLogisticController::class, 'updateDelivery'])->name('deliveries.update');

    Route::get('/history', [StaffLogisticController::class, 'history'])->name('history');

    Route::get('/stock-checks', [StaffLogisticController::class, 'stockChecks'])->name('stock-checks');
    Route::post('/stock-checks', [StaffLogisticController::class, 'storeStockCheck'])->name('stock-checks.store');
});

// --- GOOGLE AUTHENTICATION ---
Route::get('/auth/google', fn () => Socialite::driver('google')->redirect())->name('google.login');

Route::get('/auth/google/callback', function () {
    $googleUser = Socialite::driver('google')->user();
    $isAdminDomain = str_ends_with($googleUser->email, '@slogistix.id');
    $defaultRole = $isAdminDomain ? User::ROLE_ADMIN : User::ROLE_STAFF_LOGISTIC;

    $user = User::updateOrCreate(
        ['email' => $googleUser->email],
        [
            'first_name' => $googleUser->user['given_name'] ?? $googleUser->name,
            'last_name' => $googleUser->user['family_name'] ?? '',
            'google_id' => $googleUser->id,
            'role' => $defaultRole,
            'jabatan' => $defaultRole,
            'email_verified_at' => now(),
        ]
    );

    Auth::login($user);

    return $user->isAdmin()
        ? redirect()->route('dashboard')
        : redirect()->route('staff.dashboard');
});

// --- LAIN-LAIN (APPROVAL & OTP) ---
Route::get('/check-approval/{email}', [RegisteredUserController::class, 'checkApproval']);
Route::post('/verify-otp', [RegisteredUserController::class, 'verifyOtp'])->name('verify.otp');

require __DIR__ . '/auth.php';
