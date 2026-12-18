<?php

use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartCheckoutController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CrewDashboardController;
use App\Http\Controllers\OwnerDashboardController;
use App\Http\Controllers\UserProfileController;
use Illuminate\Support\Facades\Route;

// Katalog Publik & Cek Ketersediaan Real-Time
Route::get('/', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/katalog/{slug}/ketersediaan', [CatalogController::class, 'checkAvailability'])->name('catalog.availability');
Route::get('/katalog/{slug}', [CatalogController::class, 'show'])->name('catalog.show');

// Autentikasi Pengguna (Login via Email / No. HP, Google OAuth & Register)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    Route::get('/auth/google', [AuthController::class, 'redirectToGoogle'])->name('auth.google');
    Route::get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback'])->name('auth.google.callback');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.submit');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Keranjang Sewa
Route::get('/keranjang', [CartCheckoutController::class, 'index'])->name('cart.index');
Route::post('/keranjang/tambah', [CartCheckoutController::class, 'add'])->name('cart.add');
Route::delete('/keranjang/{rowId}', [CartCheckoutController::class, 'remove'])->name('cart.remove');
Route::delete('/keranjang', [CartCheckoutController::class, 'clear'])->name('cart.clear');

// Area Pelanggan (Wajib Login — Khusus Role Customer untuk Checkout & Pesanan Saya)
Route::middleware(['auth', 'role:customer'])->group(function () {
    Route::post('/checkout', [CartCheckoutController::class, 'checkout'])->name('checkout.submit');
    Route::get('/pesanan-saya', [CartCheckoutController::class, 'myOrders'])->name('orders.index');
    Route::post('/pesanan/{orderCode}/bayar', [CartCheckoutController::class, 'payOrder'])->name('orders.pay');
});

// Detail Pesanan, Invoice & Pembatalan (Customer pemilik pesanan, Admin, atau Owner)
Route::middleware(['auth', 'role:customer,admin,owner'])->group(function () {
    Route::get('/pesanan/{orderCode}', [CartCheckoutController::class, 'showOrder'])->name('orders.show');
    Route::get('/pesanan/{orderCode}/invoice', [CartCheckoutController::class, 'printInvoice'])->name('orders.invoice');
    Route::post('/pesanan/{orderCode}/batalkan', [CartCheckoutController::class, 'cancelOrder'])->name('orders.cancel');
    Route::get('/pembayaran/{payment}/bukti', [CartCheckoutController::class, 'showPaymentProof'])->name('payments.proof.show');
});

// Webhook Callback Resmi Payment Gateway (Midtrans)
Route::post('/payments/webhook/midtrans', [CartCheckoutController::class, 'midtransWebhook'])->name('payments.midtrans.webhook');

// Halaman Profil Pengguna / User Page (Semua role yang login)
Route::middleware('auth')->group(function () {
    Route::get('/profil', [UserProfileController::class, 'show'])->name('user.profile');
    Route::post('/profil', [UserProfileController::class, 'update'])->name('user.profile.update');
});

// Area Khusus Admin & Kasir Operasional
Route::middleware(['auth', 'role:admin,owner'])->group(function () {
    Route::get('/admin/dashboard', [AdminDashboardController::class, 'index'])->name('admin.dashboard');
    Route::post('/admin/packages', [AdminDashboardController::class, 'storePackage'])->name('admin.packages.store');
    Route::post('/admin/orders/{orderCode}/verify-settlement', [AdminDashboardController::class, 'verifySettlement'])->name('admin.orders.settle');
    Route::post('/admin/pembayaran/{payment}/verifikasi', [AdminDashboardController::class, 'verifyPaymentProof'])->name('admin.payments.verify');
    Route::post('/admin/pembayaran/{payment}/tolak', [AdminDashboardController::class, 'rejectPaymentProof'])->name('admin.payments.reject');
    Route::post('/admin/orders/{orderCode}/confirm-pickup', [AdminDashboardController::class, 'confirmPickup'])->name('admin.orders.pickup');
    Route::post('/admin/orders/{orderCode}/no-show', [AdminDashboardController::class, 'markNoShow'])->name('admin.orders.no_show');
    Route::get('/admin/pengembalian/{orderCode}', [AdminDashboardController::class, 'showReturn'])->name('admin.returns.show');
    Route::post('/admin/pengembalian/{orderCode}', [AdminDashboardController::class, 'completeReturn'])->name('admin.returns.complete');
    Route::post('/admin/units/{unitId}/restore', [AdminDashboardController::class, 'restoreUnitCondition'])->name('admin.units.restore');
    Route::post('/admin/blacklist-proposals', [AdminDashboardController::class, 'proposeBlacklist'])->name('admin.blacklist.propose');
    Route::post('/admin/stock/adjust', [AdminDashboardController::class, 'adjustStock'])->name('admin.stock.adjust');
    Route::get('/admin/cetak/struk-58', [AdminDashboardController::class, 'printReceipt58'])->name('admin.print.receipt_58');
    Route::get('/admin/cetak/struk-80', [AdminDashboardController::class, 'printReceipt80'])->name('admin.print.receipt_80');
    Route::get('/admin/cetak/packing-slip', [AdminDashboardController::class, 'printPackingSlip'])->name('admin.print.packing_slip');
});

// Area Khusus Crew (Call Sheet, Operator Lapangan & QC Alat)
Route::middleware(['auth', 'role:crew,admin,owner'])->group(function () {
    Route::get('/crew/dashboard', [CrewDashboardController::class, 'index'])->name('crew.dashboard');
    Route::post('/crew/assignments/{id}/respond', [CrewDashboardController::class, 'respondAssignment'])->name('crew.assignments.respond');
    Route::post('/crew/units/{unitId}/condition', [CrewDashboardController::class, 'updateUnitCondition'])->name('crew.units.update');
});

// Area Khusus Owner (Eksekutif, Finansial & Otoritas Penuh Pengurusan Kru)
Route::middleware(['auth', 'role:owner'])->group(function () {
    Route::get('/owner/dashboard', [OwnerDashboardController::class, 'index'])->name('owner.dashboard');
    Route::post('/owner/expenses', [OwnerDashboardController::class, 'storeExpense'])->name('owner.expenses.store');
    Route::post('/owner/crews/register', [OwnerDashboardController::class, 'storeCrew'])->name('owner.crews.store');
    Route::post('/owner/crews/{id}/toggle', [OwnerDashboardController::class, 'toggleCrewStatus'])->name('owner.crews.toggle');
    Route::post('/owner/crews/assign', [OwnerDashboardController::class, 'assignCrew'])->name('owner.crews.assign');
    Route::post('/owner/crews/{id}/negotiate', [OwnerDashboardController::class, 'updateCrewNegotiation'])->name('owner.crews.negotiate');
    Route::post('/owner/crews/{id}/payout', [OwnerDashboardController::class, 'payoutCrew'])->name('owner.crews.payout');
    Route::post('/owner/blacklists/{id}/verify', [OwnerDashboardController::class, 'verifyBlacklist'])->name('owner.blacklist.verify');
    Route::post('/owner/blacklists/{id}/resolve', [OwnerDashboardController::class, 'resolveBlacklist'])->name('owner.blacklist.resolve');
});
