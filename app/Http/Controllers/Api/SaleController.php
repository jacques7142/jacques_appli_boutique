<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Refund;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SaleController extends Controller
{
    public function index()
    {
        return response()->json(Sale::with(['user', 'customer', 'items.product'])->latest()->get());
    }

    public function store(Request $request)
    {
        $request->validate([
            'customer_id' => 'nullable|exists:customers,id',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'payment_method' => 'required|in:cash,mobile_money,card'
        ]);

        return DB::transaction(function () use ($request) {
            $total = 0;
            foreach ($request->items as $item) {
                $product = Product::find($item['product_id']);
                $total += $product->price * $item['quantity'];
            }

            $sale = Sale::create([
                'user_id' => auth()->id(),
                'customer_id' => $request->customer_id,
                'total' => $total,
                'amount_paid' => $total,
                'change_due' => 0,
                'payment_method' => $request->payment_method,
            ]);

            foreach ($request->items as $item) {
                $product = Product::find($item['product_id']);
                SaleItem::create([
                    'sale_id' => $sale->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $product->price,
                    'total_price' => $product->price * $item['quantity'],
                ]);

                $product->decrement('stock', $item['quantity']);

                StockMovement::create([
                    'product_id' => $item['product_id'],
                    'type' => 'sortie',
                    'quantity' => $item['quantity'],
                    'reason' => 'vente',
                    'sale_id' => $sale->id
                ]);
            }

            // FCM notification nouvelle vente
            broadcast(new \App\Events\NewSale($sale));

            return response()->json($sale->load('items.product'), 201);
        });
    }

    public function refund(Request $request, Sale $sale)
    {
        $request->validate(['reason' => 'required|string']);

        Refund::create([
            'sale_id' => $sale->id,
            'user_id' => auth()->id(),
            'reason' => $request->reason,
            'amount' => $sale->total
        ]);

        $sale->update(['status' => 'refunded']);

        foreach ($sale->items as $item) {
            $product = Product::find($item->product_id);
            $product->increment('stock', $item->quantity);

            StockMovement::create([
                'product_id' => $item->product_id,
                'type' => 'entrée',
                'quantity' => $item->quantity,
                'reason' => 'remboursement',
                'sale_id' => $sale->id
            ]);
        }

        return response()->json(['message' => 'Vente remboursée']);
    }
}