<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Produk;

class ProdukController extends Controller
{
    // GET /api/produk
    public function index()
    {
        // Ambil semua produk + relasi kategori
        $produk = Produk::with('kategori')->get();

        // Tambah URL gambar
        $produk = $produk->map(function ($item) {
            $item->gambar_url = $item->gambar 
                ? asset('storage/' . $item->gambar) 
                : null;
            return $item;
        });

        return response()->json([
            'success' => true,
            'data' => $produk
        ]);
    }

    // GET /api/produk/{id}
    public function show($id)
    {
        $produk = Produk::with('kategori')->find($id);

        if (!$produk) {
            return response()->json([
                'success' => false,
                'message' => 'Produk tidak ditemukan'
            ], 404);
        }

        $produk->gambar_url = $produk->gambar 
            ? asset('storage/' . $produk->gambar) 
            : null;

        return response()->json([
            'success' => true,
            'data' => $produk
        ]);
    }
}
