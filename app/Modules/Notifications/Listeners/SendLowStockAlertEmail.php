<?php

namespace App\Modules\Notifications\Listeners;

use App\Contracts\NotificationServiceInterface;
use App\Events\StockLow;
use App\Models\User;

class SendLowStockAlertEmail
{
    public function __construct(private NotificationServiceInterface $notifications) {}

    public function handle(StockLow $event): void
    {
        $product = $event->product;
        $admins = User::where('role', 'admin')->get();

        if ($admins->isEmpty()) {
            return;
        }

        $data = [
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_slug' => $product->slug,
            'stock' => (int) $product->stock,
            'threshold' => (int) config('inventory.low_stock_threshold'),
        ];

        foreach ($admins as $admin) {
            $this->notifications->send($admin, 'stock_low', $data);
        }
    }
}
