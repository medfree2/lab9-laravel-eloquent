<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function create(array $data): Order
    {
        return DB::transaction(function () use ($data) {
            $order = Order::create(['client_id' => $data['client_id'], 'status' => 'pending', 'total_amount' => 0]);
            $total = 0;
            // Stable lock order prevents deadlocks when two orders use the same products.
            $items = collect($data['items'])->sortBy('product_id');
            foreach ($items as $item) {
                $product = Product::lockForUpdate()->findOrFail($item['product_id']);
                if ($product->stock < $item['quantity']) {
                    throw ValidationException::withMessages(['items' => "Stock insuffisant pour le produit {$product->id}."]);
                }
                // Decimal prices are converted to integer cents: no cumulative floating-point arithmetic.
                [$euros,$cents] = explode('.', $product->price);
                $unit = ((int) $euros) * 100 + (int) $cents;
                $total += $unit * $item['quantity'];
                if ($total > 9999999999) {
                    throw ValidationException::withMessages(['items' => 'Montant total trop élevé.']);
                }
                $order->items()->create(['product_id' => $product->id, 'quantity' => $item['quantity'], 'unit_price' => $product->price]);
                $product->decrement('stock', $item['quantity']);
            }
            $order->update(['total_amount' => sprintf('%d.%02d', intdiv($total, 100), $total % 100)]);

            return $order->load(['client', 'items.product.category']);
        }, 3);
    }
}
