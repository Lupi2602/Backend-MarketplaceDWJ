<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

use App\Models\Cart;
use App\Models\Pesanan;
use App\Models\DetailPesanan;
use App\Models\Produk;

class CheckoutController extends Controller
{
    /**
     * Checkout dari cart
     */
    public function store(Request $request)
    {
        $userId = auth()->id();

        if (!$userId) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated',
            ], 401);
        }

        $request->validate([
            'alamat_pengiriman' => 'required|string',
            'metode_pengiriman' => 'required|in:antar_toko,ekspedisi',
        ]);

        $carts = Cart::with('product')
            ->where('user_id', $userId)
            ->get();

        if ($carts->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Keranjang kosong',
            ], 400);
        }

        DB::beginTransaction();

        try {
            // =============================
            // HITUNG SUBTOTAL PRODUK
            // =============================
            $subtotal = 0;

            foreach ($carts as $item) {
                if ($item->product->stok < $item->quantity) {
                    throw new \Exception(
                        'Stok tidak mencukupi untuk produk: ' . $item->product->nama
                    );
                }

                $subtotal += $item->quantity * $item->product->harga;
            }

            // =============================
            // BUAT PESANAN (MENUNGGU ONGKIR)
            // =============================
            $pesanan = Pesanan::create([
                'user_id' => $userId,
                'total_harga' => $subtotal,
                'status' => 'menunggu_ongkir',
                'payment_status' => 'belum_bayar',
                'alamat_pengiriman' => $request->alamat_pengiriman,
            ]);
            
            // =============================
            // DETAIL PESANAN
            // =============================
            foreach ($carts as $item) {
                DetailPesanan::create([
                    'pesanan_id' => $pesanan->id,
                    'product_id' => $item->product_id,
                    'qty' => $item->quantity,
                    'harga' => $item->product->harga,
                    'subtotal' => $item->quantity * $item->product->harga,
                ]);
            }

            // =============================
            // DATA PENGIRIMAN (ONGKIR NULL)
            // =============================
            $pesanan->pengiriman()->create([
                'metode_pengiriman' => $request->metode_pengiriman,
                'ongkir' => null,
                'status_pengiriman' => 'waiting',
            ]);

            // =============================
            // KOSONGKAN CART
            // =============================
            Cart::where('user_id', $userId)->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Pesanan berhasil dibuat, menunggu konfirmasi ongkir',
                'data' => [
                    'pesanan_id' => $pesanan->id,
                    'subtotal' => $subtotal,
                    'total_harga' => $subtotal,
                    'status' => $pesanan->status,
                ],
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Checkout gagal',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Buy Now (langsung 1 produk)
     */
    public function buyNow(Request $request)
    {
        $userId = auth()->id();

        if (!$userId) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated',
            ], 401);
        }

        $request->validate([
            'product_id' => 'required|exists:produks,id',
            'qty' => 'required|integer|min:1',
            'alamat_pengiriman' => 'required|string',
            'metode_pengiriman' => 'required|in:antar_toko,ekspedisi',
        ]);

        $produk = Produk::findOrFail($request->product_id);

        if ($produk->stok < $request->qty) {
            return response()->json([
                'success' => false,
                'message' => 'Stok tidak mencukupi',
            ], 400);
        }

        DB::beginTransaction();

        try {
            $subtotal = $produk->harga * $request->qty;

            // PESANAN
            $pesanan = Pesanan::create([
                'user_id' => $userId,
                'subtotal' => $subtotal,
                'total_harga' => $subtotal,
                'status' => 'menunggu_ongkir',
                'alamat_pengiriman' => $request->alamat_pengiriman,
            ]);

            // DETAIL
            DetailPesanan::create([
                'pesanan_id' => $pesanan->id,
                'product_id' => $produk->id,
                'qty' => $request->qty,
                'harga' => $produk->harga,
                'subtotal' => $subtotal,
            ]);

            // PENGIRIMAN
            $pesanan->pengiriman()->create([
                'metode_pengiriman' => $request->metode_pengiriman,
                'ongkir' => null,
                'status_pengiriman' => 'waiting',
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Pesanan berhasil dibuat, menunggu konfirmasi ongkir',
                'data' => [
                    'pesanan_id' => $pesanan->id,
                    'subtotal' => $subtotal,
                    'status' => $pesanan->status,
                ],
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Buy Now gagal',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
