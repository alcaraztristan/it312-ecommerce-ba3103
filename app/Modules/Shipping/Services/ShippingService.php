<?php

namespace App\Modules\Shipping\Services;

use App\Contracts\ShippingServiceInterface;
use App\Modules\Shipping\Models\Shipment;
use App\Modules\Shipping\Models\ShippingRate;
use App\Modules\Users\Models\Address;

class ShippingService implements ShippingServiceInterface
{
    /** Used when there is no address or no matching rate. */
    public const DEFAULT_FEE = 150.00;

    public function getShippingFee(?Address $address): float
    {
        if ($address === null) {
            return self::DEFAULT_FEE;
        }

        $province = trim((string) ($address->province ?? ''));
        $region = trim((string) ($address->region ?? ''));

        if ($province !== '') {
            $provinceRate = ShippingRate::query()
                ->whereNotNull('province')
                ->whereRaw("TRIM(province) != ''")
                ->whereRaw('LOWER(TRIM(province)) = ?', [mb_strtolower($province)])
                ->orderByRaw("CASE WHEN LOWER(TRIM(COALESCE(region, ''))) = ? THEN 0 ELSE 1 END", [mb_strtolower($region)])
                ->first();

            if ($provinceRate !== null) {
                return (float) $provinceRate->fee;
            }
        }

        if ($region !== '') {
            $regionRate = ShippingRate::query()
                ->where(function ($query) {
                    $query->whereNull('province')
                        ->orWhereRaw("TRIM(province) = ''");
                })
                ->whereNotNull('region')
                ->whereRaw("TRIM(region) != ''")
                ->whereRaw('LOWER(TRIM(region)) = ?', [mb_strtolower($region)])
                ->first();

            if ($regionRate !== null) {
                return (float) $regionRate->fee;
            }
        }

        // TODO (Shipping team): free shipping above a subtotal (needs a coordinated interface change with Orders team)
        return self::DEFAULT_FEE;
    }

    public function getTracking(int $orderId): ?Shipment
    {
        return Shipment::where('order_id', $orderId)->first();
    }
}
