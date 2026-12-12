<?php

namespace App\Modules\Dashboard\Services;

use App\Contracts\ReportServiceInterface;
use App\Modules\Catalog\Models\Product;
use App\Modules\Orders\Models\Order;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ReportService implements ReportServiceInterface
{
    public function salesSummary(?string $from = null, ?string $to = null): array
    {
        $orders = $this->salesOrders($from, $to);

        $ordersByStatus = Order::query()
            ->when($from, fn ($q) => $q->whereDate('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('created_at', '<=', $to))
            ->select('status', DB::raw('COUNT(*) as order_count'))
            ->groupBy('status')
            ->pluck('order_count', 'status')
            ->all();

        $topProducts = Product::query()
            ->join('order_items', 'products.id', '=', 'order_items.product_id')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', '!=', Order::CANCELLED)
            ->when($from, fn ($q) => $q->whereDate('orders.created_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('orders.created_at', '<=', $to))
            ->select('products.id', 'products.name', DB::raw('SUM(order_items.quantity) as quantity_sold'))
            ->groupBy('products.id', 'products.name')
            ->orderByDesc('quantity_sold')
            ->limit(5)
            ->get();

        $totalSales = (float) (clone $orders)->sum('total');
        $orderCount = (clone $orders)->count();

        return [
            'total_sales' => $totalSales,
            'order_count' => $orderCount,
            'orders_by_status' => $ordersByStatus,
            'top_products' => $topProducts,
            'average_order_value' => $orderCount ? $totalSales / $orderCount : 0.0,
        ];
    }

    /** @return array<string, float> Sales totals keyed by date, including days without sales. */
    public function dailySales(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $totals = $this->salesOrders($from->toDateString(), $to->toDateString())
            ->selectRaw('DATE(created_at) as sale_date, SUM(total) as total_sales')
            ->groupByRaw('DATE(created_at)')
            ->pluck('total_sales', 'sale_date');

        $dailySales = [];
        for ($day = $from; $day <= $to; $day = $day->addDay()) {
            $date = $day->toDateString();
            $dailySales[$date] = (float) ($totals[$date] ?? 0);
        }

        return $dailySales;
    }

    private function salesOrders(?string $from, ?string $to): Builder
    {
        return Order::where('status', '!=', Order::CANCELLED)
            ->when($from, fn ($q) => $q->whereDate('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('created_at', '<=', $to));
    }
}
