<?php

namespace App\Modules\Shipping\Http\Controllers;

use App\Events\OrderShipped;
use App\Http\Controllers\Controller;
use App\Modules\Orders\Models\Order;
use App\Modules\Shipping\Models\Shipment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminShipmentController extends Controller
{
    public function index(Request $request): View
    {
        $allowedStatuses = ['preparing', 'shipped', 'delivered'];
        $requestedStatus = $request->query('status');
        $activeStatus = in_array($requestedStatus, $allowedStatuses, true) ? $requestedStatus : null;

        $statusCounts = Shipment::selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $shipments = Shipment::with(['order.user'])
            ->when($activeStatus, fn ($query) => $query->where('status', $activeStatus))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('shipping::admin.shipments.index', [
            'shipments' => $shipments,
            'statusCounts' => $statusCounts,
            'totalShipmentsCount' => (int) $statusCounts->sum(),
            'activeStatus' => $activeStatus,
        ]);
    }

    public function ship(Request $request, Shipment $shipment): RedirectResponse
    {
        $data = $request->validate([
            'courier' => ['required', 'string', 'max:100'],
            'tracking_number' => ['required', 'string', 'max:100'],
        ]);

        if ($shipment->status !== 'preparing') {
            return redirect()
                ->route('admin.shipments.index')
                ->with('error', 'This shipment has already been dispatched.');
        }

        $shipment->loadMissing('order');

        if ($shipment->order && $shipment->order->status === Order::CANCELLED) {
            return redirect()
                ->route('admin.shipments.index')
                ->with('error', 'Cannot ship a cancelled order.');
        }

        $shipment->update([
            'courier' => $data['courier'],
            'tracking_number' => $data['tracking_number'],
            'status' => 'shipped',
            'shipped_at' => now(),
        ]);

        OrderShipped::dispatch($shipment);

        return redirect()
            ->route('admin.shipments.index')
            ->with('success', 'Shipment marked as shipped.');
    }
}
