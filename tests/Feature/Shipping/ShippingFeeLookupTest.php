<?php

namespace Tests\Feature\Shipping;

use App\Contracts\ShippingServiceInterface;
use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Orders\Models\Order;
use App\Modules\Shipping\Models\ShippingRate;
use App\Modules\Shipping\Services\ShippingService;
use App\Modules\Users\Models\Address;
use Database\Seeders\ShippingRateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShippingFeeLookupTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_null_address_returns_default_fee(): void
    {
        $service = app(ShippingServiceInterface::class);

        $this->assertSame(ShippingService::DEFAULT_FEE, $service->getShippingFee(null));
    }

    public function test_province_rate_takes_precedence_over_region_rate(): void
    {
        ShippingRate::create(['province' => null, 'region' => 'Region IV-A', 'fee' => 115.00]);
        ShippingRate::create(['province' => 'Batangas', 'region' => 'Region IV-A', 'fee' => 80.00]);

        $address = new Address([
            'province' => 'Batangas',
            'region' => 'Region IV-A',
        ]);

        $fee = app(ShippingServiceInterface::class)->getShippingFee($address);

        $this->assertSame(80.00, $fee);
    }

    public function test_province_and_region_matching_is_case_insensitive_and_trimmed(): void
    {
        ShippingRate::create(['province' => 'Metro Manila', 'region' => 'NCR', 'fee' => 120.00]);
        ShippingRate::create(['province' => null, 'region' => 'Visayas', 'fee' => 180.00]);

        $service = app(ShippingServiceInterface::class);

        $this->assertSame(120.00, $service->getShippingFee(new Address([
            'province' => '  metro manila  ',
            'region' => 'ncr',
        ])));

        $this->assertSame(180.00, $service->getShippingFee(new Address([
            'province' => 'Cebu',
            'region' => '  visayas ',
        ])));
    }

    public function test_falls_back_to_region_rate_when_province_has_no_rate(): void
    {
        ShippingRate::create(['province' => 'Batangas', 'region' => 'Region IV-A', 'fee' => 80.00]);
        ShippingRate::create(['province' => null, 'region' => 'Region IV-A', 'fee' => 115.00]);

        $service = app(ShippingServiceInterface::class);

        $this->assertSame(115.00, $service->getShippingFee(new Address([
            'province' => 'Quezon',
            'region' => 'Region IV-A',
        ])));

        $this->assertSame(115.00, $service->getShippingFee(new Address([
            'province' => '',
            'region' => 'Region IV-A',
        ])));
    }

    public function test_does_not_match_other_province_row_as_region_fallback(): void
    {
        ShippingRate::create(['province' => 'Batangas', 'region' => 'Region IV-A', 'fee' => 80.00]);

        $fee = app(ShippingServiceInterface::class)->getShippingFee(new Address([
            'province' => 'Quezon',
            'region' => 'Region IV-A',
        ]));

        $this->assertSame(ShippingService::DEFAULT_FEE, $fee);
    }

    public function test_falls_back_to_default_fee_when_neither_province_nor_region_matches(): void
    {
        $this->seed(ShippingRateSeeder::class);

        $fee = app(ShippingServiceInterface::class)->getShippingFee(new Address([
            'province' => 'Palawan',
            'region' => 'Region IV-B',
        ]));

        $this->assertSame(ShippingService::DEFAULT_FEE, $fee);
    }

    public function test_shipping_rate_seeder_seeds_provinces_and_regions_idempotently(): void
    {
        $this->seed(ShippingRateSeeder::class);
        $countAfterFirstRun = ShippingRate::count();

        $this->seed(ShippingRateSeeder::class);

        $this->assertSame($countAfterFirstRun, ShippingRate::count());

        foreach (['Batangas', 'Metro Manila', 'Cavite', 'Laguna'] as $province) {
            $this->assertDatabaseHas('shipping_rates', ['province' => $province]);
        }

        $this->assertDatabaseHas('shipping_rates', [
            'province' => null,
            'region' => 'Region IV-A',
        ]);
    }

    public function test_checkout_applies_province_rate_from_customer_address(): void
    {
        $this->seed(ShippingRateSeeder::class);

        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $product = Product::firstOrFail();

        $address = Address::create([
            'user_id' => $customer->id,
            'recipient' => 'Juan Dela Cruz',
            'phone' => '09171234567',
            'street' => '45 Mabini St',
            'barangay' => 'Brgy. 1',
            'city' => 'Nasugbu',
            'province' => 'Batangas',
            'region' => 'Region IV-A',
            'postal_code' => '4231',
            'is_default' => true,
        ]);

        $this->actingAs($customer)
            ->post(route('cart.add', $product), ['quantity' => 1])
            ->assertRedirect(route('cart.index'));

        $this->actingAs($customer)
            ->post(route('checkout.store'), [
                'payment_method' => 'cod',
                'address_id' => $address->id,
            ])
            ->assertRedirect(route('orders.index'));

        $order = Order::where('user_id', $customer->id)->latest('id')->firstOrFail();

        $this->assertSame(80.00, (float) $order->shipping_fee);
        $this->assertEquals((float) $product->price + 80.00, (float) $order->total);
    }
}
