<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Pesanan;
use App\Models\Produk;

class MidtransCallbackController extends Controller
{
    public function handle(Request $request)
    {
        // Log semua data yang masuk
        Log::info('🔥 MIDTRANS CALLBACK MASUK', [
            'all_data' => $request->all(),
            'headers' => $request->headers->all()
        ]);

        try {
            $serverKey = config('midtrans.serverKey');

            // Validasi data required
            if (!$request->order_id || !$request->status_code || !$request->gross_amount) {
                Log::error('❌ Data tidak lengkap', $request->all());
                return response()->json(['message' => 'Invalid data'], 400);
            }

            // Validasi signature
            $signature = hash(
                'sha512',
                $request->order_id .
                $request->status_code .
                $request->gross_amount .
                $serverKey
            );

            Log::info('🔐 Signature Check', [
                'expected' => $signature,
                'received' => $request->signature_key,
                'match' => $signature === $request->signature_key
            ]);

            if ($signature !== $request->signature_key) {
                Log::error('❌ Invalid signature', [
                    'expected' => $signature,
                    'received' => $request->signature_key
                ]);
                return response()->json(['message' => 'Invalid signature'], 403);
            }

            // Cari pesanan berdasarkan midtrans_order_id
            $pesanan = Pesanan::with(['detail.product', 'pembayaran'])
                ->whereHas('pembayaran', function ($q) use ($request) {
                    $q->where('midtrans_order_id', $request->order_id);
                })
                ->first();

            if (!$pesanan) {
                Log::error('❌ Pesanan tidak ditemukan', [
                    'order_id' => $request->order_id,
                    'searching_in' => 'pembayarans.midtrans_order_id'
                ]);
                return response()->json(['message' => 'Pesanan tidak ditemukan'], 404);
            }

            Log::info('✅ Pesanan ditemukan', [
                'pesanan_id' => $pesanan->id,
                'user_id' => $pesanan->user_id,
                'current_status' => $pesanan->status,
                'current_payment_status' => $pesanan->payment_status
            ]);

            // Proses callback dalam transaction
            DB::transaction(function () use ($pesanan, $request) {
                
                $transactionStatus = $request->transaction_status;
                $fraudStatus = $request->fraud_status ?? 'accept';

                Log::info('📋 Processing transaction', [
                    'order_id' => $request->order_id,
                    'transaction_status' => $transactionStatus,
                    'fraud_status' => $fraudStatus,
                    'payment_type' => $request->payment_type
                ]);

                // ✅ PEMBAYARAN SUKSES
                if (in_array($transactionStatus, ['capture', 'settlement'])) {
                    
                    // Cek fraud untuk kartu kredit
                    if ($transactionStatus == 'capture') {
                        if ($fraudStatus == 'accept') {
                            $this->processSuccessfulPayment($pesanan, $request);
                        } else {
                            Log::warning('⚠️ Pembayaran ditahan (fraud)', [
                                'order_id' => $request->order_id,
                                'fraud_status' => $fraudStatus
                            ]);
                        }
                    } else {
                        // Settlement - langsung proses
                        $this->processSuccessfulPayment($pesanan, $request);
                    }
                }

                // ⏳ PEMBAYARAN PENDING
                elseif ($transactionStatus == 'pending') {
                    $pesanan->pembayaran->update([
                        'status_pembayaran' => 'pending',
                        'transaction_id' => $request->transaction_id,
                        'payment_type' => $request->payment_type,
                    ]);

                    Log::info('⏳ Pembayaran pending', [
                        'order_id' => $request->order_id,
                        'payment_type' => $request->payment_type
                    ]);
                }

                // ❌ PEMBAYARAN GAGAL
                elseif (in_array($transactionStatus, ['deny', 'expire', 'cancel'])) {
                    $pesanan->pembayaran->update([
                        'status_pembayaran' => 'failed',
                        'transaction_id' => $request->transaction_id,
                        'payment_type' => $request->payment_type,
                    ]);

                    $pesanan->update([
                        'payment_status' => 'belum_bayar',
                        'status' => 'dibatalkan'
                    ]);

                    Log::warning('❌ Pembayaran gagal', [
                        'order_id' => $request->order_id,
                        'status' => $transactionStatus
                    ]);
                }
            });

            Log::info('✅ Callback processed successfully');
            return response()->json(['message' => 'OK']);

        } catch (\Exception $e) {
            Log::error('💥 CALLBACK ERROR', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'message' => 'Internal server error',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Proses pembayaran sukses
     */
    private function processSuccessfulPayment($pesanan, $request)
    {
        Log::info('💰 Processing successful payment', [
            'pesanan_id' => $pesanan->id,
            'order_id' => $request->order_id
        ]);

        // Update pembayaran
        $pesanan->pembayaran->update([
            'status_pembayaran' => 'success',
            'transaction_id' => $request->transaction_id,
            'payment_type' => $request->payment_type,
            'paid_at' => now(),
        ]);

        Log::info('✅ Pembayaran updated to success');

        // Kurangi stok produk
        $stokUpdates = [];
        foreach ($pesanan->detail as $item) {
            $produk = Produk::lockForUpdate()->find($item->product_id);
            
            if (!$produk) {
                Log::error('❌ Produk tidak ditemukan', [
                    'product_id' => $item->product_id
                ]);
                continue;
            }

            $stokSebelum = $produk->stok;
            
            if ($produk->stok >= $item->qty) {
                $produk->decrement('stok', $item->qty);
                $stokSesudah = $produk->stok;
                
                $stokUpdates[] = [
                    'product_id' => $produk->id,
                    'nama' => $produk->nama,
                    'qty_terjual' => $item->qty,
                    'stok_sebelum' => $stokSebelum,
                    'stok_sesudah' => $stokSesudah
                ];

                Log::info('✅ Stok dikurangi', [
                    'product_id' => $produk->id,
                    'product_name' => $produk->nama,
                    'qty' => $item->qty,
                    'stok_sebelum' => $stokSebelum,
                    'stok_sesudah' => $stokSesudah
                ]);
            } else {
                Log::error('❌ Stok tidak cukup', [
                    'product_id' => $item->product_id,
                    'required' => $item->qty,
                    'available' => $produk->stok
                ]);
            }
        }

        // Update status pesanan ke DIKEMAS
        $pesanan->update([
            'payment_status' => 'dibayar',
            'status' => 'dikemas'
        ]);

        Log::info('🎉 PEMBAYARAN BERHASIL DIPROSES', [
            'order_id' => $request->order_id,
            'pesanan_id' => $pesanan->id,
            'status' => 'dikemas',
            'payment_status' => 'dibayar',
            'stok_updates' => $stokUpdates
        ]);
    }
}