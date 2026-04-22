<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

// Models
use App\Models\Pesanan;
use App\Models\Pembayaran;

// Midtrans
use Midtrans\Snap;
use Midtrans\Config;

class PaymentController extends Controller
{
    public function pay(Request $request, $id)
    {
        $user = $request->user();

        // Ambil pesanan milik user dengan relasi
        $pesanan = Pesanan::with(['pengiriman', 'detail.product'])
            ->where('id', $id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        // ✅ Cegah bayar ulang
        if ($pesanan->payment_status === 'dibayar') {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan sudah dibayar'
            ], 400);
        }

        // ✅ Ongkir belum ditentukan
        if (!$pesanan->pengiriman || $pesanan->pengiriman->ongkir === null) {
            return response()->json([
                'success' => false,
                'message' => 'Ongkir belum ditentukan oleh admin'
            ], 400);
        }

        // ✅ Validasi stok sebelum pembayaran
        foreach ($pesanan->detail as $item) {
            if ($item->product->stok < $item->qty) {
                return response()->json([
                    'success' => false,
                    'message' => "Stok produk {$item->product->nama} tidak mencukupi"
                ], 400);
            }
        }

        // Total bayar (produk + ongkir)
        $totalBayar = $pesanan->total_harga + $pesanan->pengiriman->ongkir;

        // Konfigurasi Midtrans
        Config::$serverKey = config('midtrans.serverKey');
        Config::$isProduction = config('midtrans.isProduction');
        Config::$isSanitized = true;
        Config::$is3ds = true;

        // Order ID unik (WAJIB)
        $orderId = 'DWJ-' . $pesanan->id . '-' . time();

        // Simpan / update pembayaran → PENDING
        Pembayaran::updateOrCreate(
            ['pesanan_id' => $pesanan->id],
            [
                'user_id'           => $user->id,
                'midtrans_order_id' => $orderId,
                'gross_amount'      => $totalBayar,
                'status_pembayaran' => 'pending',
            ]
        );

        // Parameter Midtrans Snap
        $params = [
            'transaction_details' => [
                'order_id'     => $orderId,
                'gross_amount' => (int) $totalBayar,
            ],
            'customer_details' => [
                'first_name' => $user->name,
                'email'      => $user->email,
            ],
            'item_details' => $this->buildItemDetails($pesanan),
        ];

        try {
            // Generate Snap Token
            $snapToken = Snap::getSnapToken($params);

            Log::info('Payment initiated', [
                'order_id' => $orderId,
                'user_id' => $user->id,
                'amount' => $totalBayar
            ]);

            return response()->json([
                'success' => true,
                'snap_token' => $snapToken,
                'order_id' => $orderId
            ]);

        } catch (\Exception $e) {
            Log::error('Midtrans error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Gagal membuat transaksi pembayaran'
            ], 500);
        }
    }

    /**
     * Build item details untuk Midtrans
     */
    private function buildItemDetails($pesanan)
    {
        $items = [];

        foreach ($pesanan->detail as $item) {
            $items[] = [
                'id'       => $item->product->id,
                'price'    => (int) $item->harga,
                'quantity' => $item->qty,
                'name'     => $item->product->nama,
            ];
        }

        // Tambahkan ongkir
        if ($pesanan->pengiriman) {
            $items[] = [
                'id'       => 'ONGKIR',
                'price'    => (int) $pesanan->pengiriman->ongkir,
                'quantity' => 1,
                'name'     => 'Ongkos Kirim',
            ];
        }

        return $items;
    }
}