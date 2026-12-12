<?php

namespace Database\Seeders;

use App\Modules\Shipping\Models\ShippingRate;
use Illuminate\Database\Seeder;

class ShippingRateSeeder extends Seeder
{
    public function run(): void
    {
        $rates = [
            // Province-specific rates
            ['province' => 'Batangas', 'region' => 'Region IV-A', 'fee' => 80.00],
            ['province' => 'Cavite', 'region' => 'Region IV-A', 'fee' => 100.00],
            ['province' => 'Laguna', 'region' => 'Region IV-A', 'fee' => 100.00],
            ['province' => 'Metro Manila', 'region' => 'NCR', 'fee' => 120.00],

            // Region-level fallback rates (province is null)
            ['province' => null, 'region' => 'Region IV-A', 'fee' => 115.00],
            ['province' => null, 'region' => 'NCR', 'fee' => 120.00],
            ['province' => null, 'region' => 'Region III', 'fee' => 135.00],
            ['province' => null, 'region' => 'Visayas', 'fee' => 180.00],
            ['province' => null, 'region' => 'Mindanao', 'fee' => 200.00],
        ];

        foreach ($rates as $rate) {
            ShippingRate::updateOrCreate(
                ['province' => $rate['province'], 'region' => $rate['region']],
                ['fee' => $rate['fee']],
            );
        }
    }
}
