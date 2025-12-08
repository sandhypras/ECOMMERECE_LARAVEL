<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Cart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    /**
     * index() → lihat daftar pembayaran user/admin
     */
    public function index()
    {
        $user = Auth::user();

        if ($user->role === 'admin') {
            // Admin bisa melihat semua pembayaran
            return Payment::with('user')->get();
        } else {
            // Customer hanya bisa melihat pembayarannya sendiri
            return $user->payments()->get();
        }
    }

    /**
     * store(Request $request) → buat pembayaran manual (dari Cart)
     */
    public function store(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'payment_method' => ['required', Rule::in(['transfer'])],
        ]);

        // 1. Hitung total dari Cart
        $cartItems = $user->carts()->with('product')->get();
        if ($cartItems->isEmpty()) {
            return response()->json(['message' => 'Your cart is empty. Cannot proceed with payment.'], 400);
        }

        $calculatedAmount = $cartItems->sum(function($item) {
            return $item->quantity * $item->product->price;
        });

        // 2. Buat entitas Payment
        $payment = Payment::create([
            'user_id' => $user->id,
            'amount' => $calculatedAmount,
            'status' => 'pending', // Default status
            'payment_method' => $request->payment_method,
        ]);

        // 3. Kosongkan Cart setelah Payment dibuat (asumsi ini adalah checkout)
        Cart::where('user_id', $user->id)->delete();

        return response()->json([
            'message' => 'Payment initiated successfully. Total amount: ' . $calculatedAmount,
            'payment' => $payment,
        ], 201);
    }

    public function show(Payment $payment)
    {
        $user = Auth::user();

        // Admin atau pemilik yang boleh melihat
        if ($user->role !== 'admin' && $payment->user_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        return $payment->load('user');
    }

    /**
     * Update status payment (Hanya untuk Admin)
     */
    public function update(Request $request, Payment $payment)
    {
        if (Auth::user()->role !== 'admin') {
            return response()->json(['message' => 'Unauthorized. Only admins can update payment status.'], 403);
        }

        $request->validate([
            'status' => ['required', Rule::in(['pending', 'paid'])],
        ]);

        $payment->update(['status' => $request->status]);

        return $payment->load('user');
    }

    /**
     * Destroy payment (Hanya untuk Admin)
     */
    public function destroy(Payment $payment)
    {
        if (Auth::user()->role !== 'admin') {
            return response()->json(['message' => 'Unauthorized. Only admins can delete payments.'], 403);
        }

        $payment->delete();
        return response()->json(null, 204);
    }
}
