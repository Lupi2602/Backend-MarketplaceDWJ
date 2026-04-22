<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Pesanan;

class PesananController extends Controller
{
    /**
     * GET /pesanan?tab=
     * Untuk tab di Order.vue
     */
    public function index(Request $request)
    {
        $userId = auth()->id();
        $tab = $request->query('tab', 'menunggu_ongkir');

        $query = Pesanan::where('user_id', $userId)
            ->with(['detail.product', 'pengiriman'])
            ->withCount('detail')
            ->latest();

        switch ($tab) {
            case 'menunggu_ongkir':
                // Pesanan baru, belum ada ongkir
                $query->where('status', 'menunggu_ongkir')
                    ->where('payment_status', 'belum_bayar');
                break;

            case 'menunggu_pembayaran':
                // Sudah ada ongkir, tapi belum dibayar
                $query->where('payment_status', 'belum_bayar')
                    ->whereHas('pengiriman', function ($q) {
                        $q->whereNotNull('ongkir');
                    });
                break;

            case 'dikemas':
                // Sudah dibayar, sedang dikemas
                $query->where('status', 'dikemas')
                    ->where('payment_status', 'dibayar');
                break;

            case 'dikirim':
                // Sudah dikirim
                $query->where('status', 'dikirim')
                    ->where('payment_status', 'dibayar');
                break;

            case 'selesai':
                // Transaksi selesai
                $query->where('status', 'selesai')
                    ->where('payment_status', 'dibayar');
                break;

            case 'dibatalkan':
                // Dibatalkan
                $query->where('status', 'dibatalkan');
                break;

            default:
                // Fallback ke menunggu ongkir
                $query->where('status', 'menunggu_ongkir');
                break;
        }

        $pesanan = $query->get();

        return response()->json([
            'success' => true,
            'data' => $pesanan->map(function ($p) {
                return [
                    'id' => $p->id,
                    'tanggal' => $p->created_at->format('d M Y'),
                    'total_harga' => $p->total_harga,
                    'ongkir' => $p->pengiriman ? $p->pengiriman->ongkir : null,
                    'total_bayar' => $p->pengiriman
                        ? $p->total_harga + $p->pengiriman->ongkir
                        : $p->total_harga,
                    'status' => $p->status,
                    'payment_status' => $p->payment_status,
                    'jumlah_item' => $p->detail_count,
                    'bisa_bayar' => $p->payment_status === 'belum_bayar'
                        && $p->pengiriman
                        && $p->pengiriman->ongkir !== null,
                ];
            })
        ]);
    }

    /**
     * GET /pesanan/{id}
     * Detail pesanan
     */
    public function show($id)
    {
        $pesanan = Pesanan::with(['detail.product', 'pengiriman', 'pembayaran'])
            ->where('id', $id)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $pesanan->id,
                'tanggal' => $pesanan->created_at->format('d M Y H:i'),
                'total_harga' => $pesanan->total_harga,
                'ongkir' => $pesanan->pengiriman ? $pesanan->pengiriman->ongkir : null,
                'total_bayar' => $pesanan->pengiriman
                    ? $pesanan->total_harga + $pesanan->pengiriman->ongkir
                    : $pesanan->total_harga,
                'status' => $pesanan->status,
                'payment_status' => $pesanan->payment_status,
                'alamat_pengiriman' => $pesanan->alamat_pengiriman,
                'detail' => $pesanan->detail->map(function ($item) {
                    return [
                        'product_id' => $item->product_id,
                        'nama' => $item->product->nama,
                        'gambar' => $item->product->gambar,
                        'qty' => $item->qty,
                        'harga' => $item->harga,
                        'subtotal' => $item->subtotal,
                    ];
                }),
                'pengiriman' => $pesanan->pengiriman ? [
                    'metode_pengiriman' => $pesanan->pengiriman->metode_pengiriman,
                    'kurir' => $pesanan->pengiriman->kurir,
                    'nomor_resi' => $pesanan->pengiriman->nomor_resi,
                    'ongkir' => $pesanan->pengiriman->ongkir,
                    'status_pengiriman' => $pesanan->pengiriman->status_pengiriman,
                ] : null,
                'pembayaran' => $pesanan->pembayaran ? [
                    'payment_type' => $pesanan->pembayaran->payment_type,
                    'transaction_id' => $pesanan->pembayaran->transaction_id,
                    'paid_at' => $pesanan->pembayaran->paid_at?->format('d M Y H:i'),
                ] : null,
            ]
        ]);
    }

    /**
     * PATCH /pesanan/{id}/cancel
     */
    public function cancel($id)
    {
        $pesanan = Pesanan::where('id', $id)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        // ❌ Sudah dibayar
        if ($pesanan->payment_status === 'dibayar') {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan sudah dibayar dan tidak bisa dibatalkan'
            ], 400);
        }

        // ❌ Sudah dikemas/dikirim
        if (in_array($pesanan->status, ['dikemas', 'dikirim', 'selesai'])) {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan sudah diproses dan tidak bisa dibatalkan'
            ], 400);
        }

        $pesanan->update([
            'status' => 'dibatalkan'
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Pesanan berhasil dibatalkan'
        ]);
    }

    /**
     * PATCH /pesanan/{id}/terima
     * Konfirmasi pesanan diterima
     */
    public function terima($id)
    {
        $pesanan = Pesanan::where('id', $id)
            ->where('user_id', auth()->id())
            ->where('status', 'dikirim')
            ->firstOrFail();

        $pesanan->update([
            'status' => 'selesai'
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Pesanan berhasil dikonfirmasi diterima'
        ]);
    }
}