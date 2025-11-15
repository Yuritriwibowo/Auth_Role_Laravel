<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProductController;
use App\Models\Product;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
| Aplikasi ini menggunakan Sanctum untuk autentikasi token.
| Kita membedakan hak akses berdasarkan role:
| - user: CRUD produk miliknya sendiri
| - admin: lihat semua penjualan dari semua user
|--------------------------------------------------------------------------
*/

// ============================
// 🔐 AUTHENTICATION ROUTES
// ============================
Route::prefix('auth')->group(function () {
    // Register user baru
    Route::post('/register', [AuthController::class, 'register']);

    // Login user (mendapatkan token)
    Route::post('/login', [AuthController::class, 'login']);

    // Logout user (hapus token)
    Route::middleware('auth:sanctum')->post('/logout', [AuthController::class, 'logout']);

    // Mendapatkan data user yang sedang login
    Route::middleware('auth:sanctum')->get('/me', [AuthController::class, 'me']);
});


// ============================
// 👤 USER & ADMIN ROUTES
// ============================
// User bisa CRUD produknya sendiri, admin bisa melihat semua

Route::middleware(['auth:sanctum', 'role:user,admin'])->group(function () {

    // Lihat semua produk (user → produk miliknya, admin → semua produk)
    Route::get('/products', [ProductController::class, 'index']);

    // Tambah produk (user → otomatis user_id = user login)
    Route::post('/products', [ProductController::class, 'store']);

    // Lihat detail produk (user hanya miliknya, admin semua)
    Route::get('/products/{product}', [ProductController::class, 'show']);

    // Update produk (user hanya miliknya, admin semua)
    Route::put('/products/{product}', [ProductController::class, 'update']);

    // Hapus produk (user hanya miliknya, admin semua)
    Route::delete('/products/{product}', [ProductController::class, 'destroy']);
});


// ============================
// 🧑‍💼 ADMIN-ONLY ROUTES
// ============================
// Admin dapat melihat semua penjualan user

Route::middleware(['auth:sanctum', 'role:admin'])->group(function () {

    // Lihat semua penjualan (produk dari semua user)
    Route::get('/admin/sales', function () {
        return Product::with('user:id,name,email,role')
            ->latest()
            ->get();
    });

    // (Opsional) Admin menghapus produk dari siapa pun
    Route::delete('/admin/products/{product}', [ProductController::class, 'destroy']);
});


// ============================
// ⚙️ LARAVEL DEFAULT TEST
// ============================
// Route bawaan Laravel untuk uji token Sanctum
Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});
