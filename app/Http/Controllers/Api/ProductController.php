<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Product;
use Illuminate\Support\Facades\Auth;

class ProductController extends Controller
{
    // ============================================================
    // 🔹 GET: Menampilkan daftar produk
    // ============================================================
    public function index()
    {
        $user = Auth::user();

        // Admin dapat melihat semua produk
        if ($user->role === 'admin') {
            return response()->json([
                'message' => 'Daftar semua produk',
                'data' => Product::with('user:id,name,email,role')
                    ->orderBy('created_at', 'desc')
                    ->get()
            ]);
        }

        // User hanya bisa melihat produknya sendiri
        $products = Product::where('user_id', $user->id)
            ->with('user:id,name,email,role')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'message' => 'Daftar produk milik user',
            'data' => $products,
        ]);
    }

    // ============================================================
    // 🔹 POST: Menambahkan produk baru
    // ============================================================
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'  => 'required|string',
            'price' => 'required|numeric',
            'stock' => 'required|numeric',
        ]);

        // Menyimpan produk milik user login
        $product = Product::create([
            ...$validated,
            'user_id' => auth()->id(), // otomatis isi user_id
        ]);

        return response()->json([
            'message' => 'Produk berhasil ditambahkan',
            'data' => $product->load('user:id,name,email,role'),
        ], 201);
    }

    // ============================================================
    // 🔹 GET: Menampilkan detail produk
    // ============================================================
    public function show(Product $product)
    {
        $user = Auth::user();

        // Admin boleh melihat semua produk
        if ($user->role === 'admin' || $product->user_id === $user->id) {
            return response()->json([
                'message' => 'Detail produk',
                'data' => $product->load('user:id,name,email,role'),
            ]);
        }

        return response()->json(['message' => 'Forbidden'], 403);
    }

    // ============================================================
    // 🔹 PUT: Memperbarui produk
    // ============================================================
    public function update(Request $request, Product $product)
    {
        $user = Auth::user();

        // User hanya boleh mengedit produk miliknya
        if ($user->role !== 'admin' && $product->user_id !== $user->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $validated = $request->validate([
            'name'  => 'required|string',
            'price' => 'required|numeric',
            'stock' => 'required|numeric',
        ]);

        $product->update($validated);

        return response()->json([
            'message' => 'Produk berhasil diperbarui',
            'data' => $product->load('user:id,name,email,role'),
        ]);
    }

    // ============================================================
    // 🔹 DELETE: Menghapus produk
    // ============================================================
    public function destroy(Product $product)
    {
        $user = Auth::user();

        // Cek izin hapus
        if ($user->role !== 'admin' && $product->user_id !== $user->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $product->delete();

        return response()->json(['message' => 'Produk berhasil dihapus']);
    }
}
