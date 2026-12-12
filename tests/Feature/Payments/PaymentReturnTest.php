<?php

namespace Tests\Feature\Payments;

use App\Models\User;
use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PaymentReturnTest extends TestCase
{
    use RefreshDatabase;

    public static function returnPages(): array
    {
        return [
            'success page' => ['payments.success'],
            'failed page' => ['payments.failed'],
        ];
    }

    public static function savedPaymentStatuses(): array
    {
        return [
            'success page, pending payment' => ['payments.success', Payment::PENDING, 'Waiting for payment confirmation'],
            'success page, paid payment' => ['payments.success', Payment::PAID, 'Payment successful'],
            'success page, failed payment' => ['payments.success', Payment::FAILED, 'Payment unsuccessful'],
            'failed page, pending payment' => ['payments.failed', Payment::PENDING, 'Waiting for payment confirmation'],
            'failed page, paid payment' => ['payments.failed', Payment::PAID, 'Payment successful'],
            'failed page, failed payment' => ['payments.failed', Payment::FAILED, 'Payment unsuccessful'],
        ];
    }

    #[DataProvider('returnPages')]
    public function test_guests_are_redirected_to_login(string $page): void
    {
        $payment = $this->createOnlinePayment(User::factory()->create());

        $this->get(route($page, ['checkout_id' => $payment->gateway_reference]))
            ->assertRedirect(route('login'));
    }

    #[DataProvider('savedPaymentStatuses')]
    public function test_owner_sees_saved_details_without_changing_records(
        string $page,
        string $status,
        string $heading,
    ): void {
        $customer = User::factory()->create();
        $payment = $this->createOnlinePayment($customer, $status);
        $order = $payment->order;
        $paymentBefore = $payment->fresh()->getAttributes();
        $orderBefore = $order->fresh()->getAttributes();

        $this->actingAs($customer)
            ->get(route($page, ['checkout_id' => $payment->gateway_reference]))
            ->assertOk()
            ->assertViewIs('payments::result')
            ->assertViewHas('payment', fn ($shown) => $shown->is($payment))
            ->assertViewHas('order', fn ($shown) => $shown->is($order))
            ->assertSee($order->number())
            ->assertSee('1,250.50')
            ->assertSee($payment->gateway_reference)
            ->assertSee($heading)
            ->assertSee(ucfirst($status));

        // A return URL displays the saved result; it must not confirm or fail a payment.
        $this->assertSame($paymentBefore, $payment->fresh()->getAttributes());
        $this->assertSame($orderBefore, $order->fresh()->getAttributes());
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseCount('orders', 1);
    }

    #[DataProvider('returnPages')]
    public function test_customer_cannot_view_another_customers_payment(string $page): void
    {
        $owner = User::factory()->create();
        $otherCustomer = User::factory()->create();
        $payment = $this->createOnlinePayment($owner);

        $this->actingAs($otherCustomer)
            ->get(route($page, ['checkout_id' => $payment->gateway_reference]))
            ->assertNotFound()
            ->assertDontSee($payment->gateway_reference)
            ->assertDontSee($payment->order->number());
    }

    private function createOnlinePayment(User $customer, string $status = Payment::PENDING): Payment
    {
        $order = Order::create([
            'user_id' => $customer->id,
            'status' => Order::PENDING,
            'subtotal' => 1100.50,
            'discount' => 0,
            'shipping_fee' => 150,
            'total' => 1250.50,
            'payment_method' => 'online',
        ]);

        return Payment::create([
            'order_id' => $order->id,
            'method' => 'online',
            'status' => $status,
            'amount' => 1250.50,
            'gateway_reference' => 'cs_return_'.$order->id,
            'checkout_url' => 'http://localhost:9000/checkout/cs_return_'.$order->id,
            'paid_at' => $status === Payment::PAID ? now() : null,
        ]);
    }
}
