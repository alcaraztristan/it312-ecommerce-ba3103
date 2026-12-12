<?php

namespace App\Modules\Inventory\Services;

use App\Contracts\InventoryServiceInterface;
use App\Events\StockLow;
use App\Modules\Catalog\Models\Product;
use App\Modules\Inventory\Models\StockMovement;
use App\Modules\Orders\Models\Order;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class InventoryService implements InventoryServiceInterface
{
    public function deductStock(Order $order): void
    {
        $lowStockProducts = DB::transaction(function () use ($order) {
            $lowStockProducts = [];
            foreach ($order->items as $item) {
                $product = Product::lockForUpdate()->find($item->product_id);

                if (! $product) {
                    continue;
                }

                $quantity = min($item->quantity, $product->stock);
                $product->decrement('stock', $quantity);
                $product->refresh();

                StockMovement::create([
                    'product_id' => $product->id,
                    'order_id' => $order->id,
                    'change' => -$quantity,
                    'reason' => 'sale',
                ]);

                if ($product->stock <= config('inventory.low_stock_threshold')) {
                    $lowStockProducts[$product->id] = $product;
                }
            }

            return $lowStockProducts;
        });

        foreach ($lowStockProducts as $product) {
            StockLow::dispatch($product);
        }
    }

    public function restoreStock(Order $order): void
    {
        DB::transaction(function () use ($order) {
            Order::whereKey($order->id)->lockForUpdate()->first();

            if (StockMovement::where('order_id', $order->id)->where('reason', 'cancel')->exists()) {
                return;
            }

            foreach ($order->items as $item) {
                $product = Product::lockForUpdate()->find($item->product_id);
                if (! $product) {
                    continue;
                }

                $product->increment('stock', $item->quantity);
                StockMovement::create([
                    'product_id' => $product->id,
                    'order_id' => $order->id,
                    'change' => $item->quantity,
                    'reason' => 'cancel',
                ]);
            }
        });
    }

    public function lowStock(): Collection
    {
        return Product::active()
            ->where('stock', '<=', config('inventory.low_stock_threshold'))
            ->orderBy('stock')
            ->get();
    }
}
