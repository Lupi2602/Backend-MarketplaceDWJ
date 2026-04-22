<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Cart;
use App\Models\Produk;

class CartController extends Controller
{
    // GET /api/cart
    public function index(Request $request)
    {
        $userId = $request->user()->id;

        $carts = Cart::with('product')
            ->where('user_id', $userId)
            ->get();

        return response()->json([
            'success' => true,
            'data' => $carts
        ]);
    }

    // POST /api/cart
    public function store(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:produks,id',
            'quantity'   => 'required|integer|min:1'
        ]);

        $userId = $request->user()->id;

        $cart = Cart::where('user_id', $userId)
            ->where('product_id', $request->product_id)
            ->first();

        if ($cart) {
            $cart->quantity += $request->quantity;
            $cart->save();
        } else {
            $cart = Cart::create([
                'user_id'    => $userId,
                'product_id' => $request->product_id,
                'quantity'   => $request->quantity,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Produk ditambahkan ke keranjang',
            'data'    => $cart
        ]);
    }

    // PUT /api/cart/{id}
    public function update(Request $request, $id)
    {
        $request->validate([
            'quantity' => 'required|integer|min:1'
        ]);

        $userId = $request->user()->id;

        $cart = Cart::where('user_id', $userId)
            ->where('id', $id)
            ->first();

        if (!$cart) {
            return response()->json([
                'success' => false,
                'message' => 'Item tidak ditemukan'
            ], 404);
        }

        $cart->quantity = $request->quantity;
        $cart->save();

        return response()->json([
            'success' => true,
            'message' => 'Quantity berhasil diperbarui',
            'data'    => $cart
        ]);
    }

    // DELETE /api/cart/{id}
    public function destroy(Request $request, $id)
    {
        $userId = $request->user()->id;

        $cart = Cart::where('user_id', $userId)
            ->where('id', $id)
            ->first();

        if (!$cart) {
            return response()->json([
                'success' => false,
                'message' => 'Item tidak ditemukan'
            ], 404);
        }

        $cart->delete();

        return response()->json([
            'success' => true,
            'message' => 'Item berhasil dihapus'
        ]);
    }
}
