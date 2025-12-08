<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CartController extends Controller
{
    /**
     * index() → list cart user
     */
    public function index()
    {
        $user = Auth::user();

        // Ambil item keranjang milik user, muat relasi product
        $cartItems = $user->carts()->with('product')->get();

        // Hitung total harga keranjang
        $totalAmount = $cartItems->sum(function($item) {
            return $item->quantity * $item->product->price;
        });

        return response()->json([
            'cart_items' => $cartItems,
            'total_amount' => $totalAmount,
        ]);
    }

    /**
     * addItem(Request $request) → tambah produk ke cart
     */
    public function addItem(Request $request)
    {
        $user = Auth::user();
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'nullable|integer|min:1',
        ]);

        $productId = $request->product_id;
        $quantity = $request->quantity ?? 1;
        $product = Product::find($productId);

        if ($product->stock < $quantity) {
            return response()->json(['message' => 'Insufficient stock for this product.'], 400);
        }

        // Cek apakah produk sudah ada di keranjang user
        $cartItem = Cart::where('user_id', $user->id)
                        ->where('product_id', $productId)
                        ->first();

        if ($cartItem) {
            $newQuantity = $cartItem->quantity + $quantity;
            if ($product->stock < $newQuantity) {
                 return response()->json(['message' => 'Adding this quantity exceeds current stock.'], 400);
            }
            $cartItem->update(['quantity' => $newQuantity]);
        } else {
            $cartItem = Cart::create([
                'user_id' => $user->id,
                'product_id' => $productId,
                'quantity' => $quantity,
            ]);
        }

        return response()->json($cartItem->load('product'), 201);
    }

    /**
     * updateItem(Request $request, $id) → ubah quantity
     */
    public function updateItem(Request $request, $id)
    {
        $user = Auth::user();
        $request->validate(['quantity' => 'required|integer|min:1']);

        // Cari item cart milik user saat ini
        $cartItem = Cart::where('user_id', $user->id)->findOrFail($id);
        $product = Product::find($cartItem->product_id);
        $newQuantity = $request->quantity;

        if ($product->stock < $newQuantity) {
            return response()->json(['message' => 'New quantity exceeds current stock.'], 400);
        }

        $cartItem->update(['quantity' => $newQuantity]);

        return response()->json($cartItem->load('product'));
    }

    /**
     * removeItem($id) → hapus item
     */
    public function removeItem($id)
    {
        $user = Auth::user();
        // Cari dan hapus item cart milik user saat ini
        $cartItem = Cart::where('user_id', $user->id)->findOrFail($id);

        $cartItem->delete();

        return response()->json(null, 204);
    }
}
