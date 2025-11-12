<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index()
    {
        return response()->json(Product::with('category')->get());
    }

    public function store(Request $request)
    {
        $request->validate([
            'barcode' => 'required|string|unique:products',
            'name' => 'required|string',
            'price' => 'required|numeric',
            'stock' => 'required|integer',
            'category_id' => 'required|exists:categories,id'
        ]);

        $product = Product::create($request->all());

        StockMovement::create([
            'product_id' => $product->id,
            'type' => 'entrée',
            'quantity' => $product->stock,
            'reason' => 'ajout_initial'
        ]);

        return response()->json($product, 201);
    }

    public function show(Product $product)
    {
        return response()->json($product->load('category'));
    }

    public function update(Request $request, Product $product)
    {
        $request->validate([
            'barcode' => 'string|unique:products,barcode,' . $product->id,
            'name' => 'string',
            'price' => 'numeric',
            'stock' => 'integer',
            'category_id' => 'exists:categories,id'
        ]);

        $oldStock = $product->stock;
        $product->update($request->all());

        if ($request->has('stock') && $request->stock != $oldStock) {
            $diff = $request->stock - $oldStock;
            StockMovement::create([
                'product_id' => $product->id,
                'type' => $diff > 0 ? 'entrée' : 'sortie',
                'quantity' => abs($diff),
                'reason' => 'mise_à_jour_stock'
            ]);
        }

        return response()->json($product);
    }

    public function destroy(Product $product)
    {
        $product->delete();
        return response()->json(['message' => 'Produit supprimé']);
    }

    public function scan(Request $request)
    {
        $request->validate(['barcode' => 'required|string']);
        $product = Product::where('barcode', $request->barcode)->firstOrFail();

        if ($product->stock <= $product->low_stock_threshold) {
            // Trigger FCM notification (page 3)
            broadcast(new \App\Events\LowStockAlert($product));
        }

        return response()->json($product);
    }
}