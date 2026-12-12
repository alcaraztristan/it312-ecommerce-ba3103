<?php

namespace App\Modules\Dashboard\Http\Controllers;

use App\Contracts\InventoryServiceInterface;
use App\Contracts\ReportServiceInterface;
use App\Http\Controllers\Controller;
use App\Modules\Dashboard\Services\ReportService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
    public function index(ReportService $reports, InventoryServiceInterface $inventory)
    {
        $summary = $reports->salesSummary();
        $lowStock = $inventory->lowStock(); // empty until Inventory team implements it

        $today = now()->toImmutable()->startOfDay();
        $dailySales = $reports->dailySales($today->subDays(29), $today);

        return view('dashboard::index', compact('summary', 'lowStock', 'dailySales'));
    }

    public function report(Request $request, ReportServiceInterface $reports)
    {
        $dates = $this->validatedDates($request);
        $summary = $reports->salesSummary($dates['from'] ?? null, $dates['to'] ?? null);

        $previousPeriod = null;

        if (isset($dates['from'], $dates['to'])) {
            $from = CarbonImmutable::parse($dates['from']);
            $to = CarbonImmutable::parse($dates['to']);
            $days = (int) $from->diffInDays($to) + 1;
            $previousFrom = $from->subDays($days)->toDateString();
            $previousTo = $from->subDay()->toDateString();
            $previousSummary = $reports->salesSummary($previousFrom, $previousTo);

            $previousPeriod = [
                'from' => $previousFrom,
                'to' => $previousTo,
                'average_order_value' => $previousSummary['order_count'] > 0
                    ? $previousSummary['average_order_value']
                    : null,
            ];
        }

        return view('dashboard::reports.sales', compact('summary', 'dates', 'previousPeriod'));
    }

    public function export(Request $request, ReportServiceInterface $reports): StreamedResponse
    {
        $dates = $this->validatedDates($request);
        $summary = $reports->salesSummary($dates['from'] ?? null, $dates['to'] ?? null);

        return response()->streamDownload(function () use ($summary) {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Metric', 'Value']);
            fputcsv($output, ['Total sales', number_format($summary['total_sales'], 2, '.', '')]);
            fputcsv($output, ['Order count', $summary['order_count']]);
            fputcsv($output, ['Average order value', number_format($summary['average_order_value'], 2, '.', '')]);
            fputcsv($output, []);
            fputcsv($output, ['Orders by status', 'Count']);
            foreach ($summary['orders_by_status'] as $status => $count) {
                fputcsv($output, [$status, $count]);
            }
            fputcsv($output, []);
            fputcsv($output, ['Top products', 'Quantity sold']);
            foreach ($summary['top_products'] as $product) {
                fputcsv($output, [$product->name, $product->quantity_sold]);
            }
            fclose($output);
        }, 'sales-report.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function validatedDates(Request $request): array
    {
        return $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
    }
}
