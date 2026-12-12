<?php

namespace Tests\Feature\Notifications;

use App\Contracts\NotificationServiceInterface;
use App\Events\OrderCancelled;
use App\Events\OrderPlaced;
use App\Events\PaymentConfirmed;
use App\Models\User;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Notifications\Mail\OrderNotificationMail;
use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

class OrderEmailNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_placed_sends_blade_mailable_with_items_and_logs_sent(): void
    {
        Mail::fake();

        $customer = User::factory()->create([
            'name' => 'Maria Santos',
            'email' => 'maria@example.com',
            'role' => 'customer',
        ]);

        $order = $this->createOrderWithItems($customer);

        OrderPlaced::dispatch($order);

        Mail::assertSent(OrderNotificationMail::class, function (OrderNotificationMail $mail) use ($customer, $order): bool {
            $html = $mail->render();

            return $mail->hasTo($customer->email)
                && $mail->template === 'order_placed'
                && str_contains($html, $order->number())
                && str_contains($html, 'Kapeng Barako 250g')
                && str_contains($html, 'PHP 220.00')
                && str_contains($html, 'PHP 440.00')
                && str_contains($html, 'PHP 590.00');
        });

        $this->assertDatabaseHas('notification_logs', [
            'user_id' => $customer->id,
            'template' => 'order_placed',
            'channel' => 'mail',
            'status' => 'sent',
            'error' => null,
        ]);
    }

    public function test_payment_confirmed_sends_receipt_mailable_and_logs_sent(): void
    {
        Mail::fake();

        $customer = User::factory()->create([
            'email' => 'payer@example.com',
            'role' => 'customer',
        ]);

        $order = $this->createOrderWithItems($customer, ['payment_method' => 'online']);

        $payment = Payment::create([
            'order_id' => $order->id,
            'method' => 'online',
            'status' => Payment::PAID,
            'amount' => $order->total,
            'gateway_reference' => 'cs_paid_98765',
            'paid_at' => now(),
        ]);

        PaymentConfirmed::dispatch($payment);

        Mail::assertSent(OrderNotificationMail::class, function (OrderNotificationMail $mail) use ($customer, $order): bool {
            $html = $mail->render();

            return $mail->hasTo($customer->email)
                && $mail->template === 'payment_confirmed'
                && str_contains($html, 'Payment Receipt')
                && str_contains($html, $order->number())
                && str_contains($html, 'cs_paid_98765')
                && str_contains($html, 'Kapeng Barako 250g')
                && str_contains($html, 'PHP 590.00');
        });

        $this->assertDatabaseHas('notification_logs', [
            'user_id' => $customer->id,
            'template' => 'payment_confirmed',
            'channel' => 'mail',
            'status' => 'sent',
            'error' => null,
        ]);
    }

    public function test_payment_confirmed_skips_cleanly_when_order_is_missing(): void
    {
        Mail::fake();

        $payment = new Payment([
            'order_id' => 999999,
            'method' => 'online',
            'status' => Payment::PAID,
            'amount' => 370.00,
        ]);

        PaymentConfirmed::dispatch($payment);

        Mail::assertNothingSent();
        $this->assertDatabaseCount('notification_logs', 0);
    }

    public function test_order_cancelled_sends_cancellation_mailable_and_logs_sent(): void
    {
        Mail::fake();

        $customer = User::factory()->create([
            'email' => 'canceller@example.com',
            'role' => 'customer',
        ]);

        $order = $this->createOrderWithItems($customer, ['status' => Order::CANCELLED]);

        OrderCancelled::dispatch($order);

        Mail::assertSent(OrderNotificationMail::class, function (OrderNotificationMail $mail) use ($customer, $order): bool {
            $html = $mail->render();

            return $mail->hasTo($customer->email)
                && $mail->template === 'order_cancelled'
                && str_contains($html, 'Order Cancelled')
                && str_contains($html, $order->number())
                && str_contains($html, 'Kapeng Barako 250g')
                && str_contains($html, 'PHP 590.00');
        });

        $this->assertDatabaseHas('notification_logs', [
            'user_id' => $customer->id,
            'template' => 'order_cancelled',
            'channel' => 'mail',
            'status' => 'sent',
            'error' => null,
        ]);
    }

    public function test_notification_service_logs_failed_status_when_mailing_throws(): void
    {
        $customer = User::factory()->create([
            'email' => 'fail@example.com',
            'role' => 'customer',
        ]);

        Mail::shouldReceive('to')
            ->once()
            ->with($customer->email)
            ->andThrow(new RuntimeException('SMTP connection failed'));

        app(NotificationServiceInterface::class)->send($customer, 'order_placed', [
            'order_number' => 'ORD-000099',
            'total' => '590.00',
        ]);

        $this->assertDatabaseHas('notification_logs', [
            'user_id' => $customer->id,
            'template' => 'order_placed',
            'channel' => 'mail',
            'status' => 'failed',
            'error' => 'SMTP connection failed',
        ]);
    }

    /**
     * @param  array<string, mixed>  $orderOverrides
     */
    private function createOrderWithItems(User $customer, array $orderOverrides = []): Order
    {
        $category = Category::create([
            'name' => 'Coffee',
            'slug' => 'coffee-'.uniqid(),
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Kapeng Barako 250g',
            'slug' => 'kapeng-barako-'.uniqid(),
            'description' => 'Rich Batangas coffee.',
            'price' => 220.00,
            'stock' => 20,
            'is_active' => true,
        ]);

        $order = Order::create(array_merge([
            'user_id' => $customer->id,
            'status' => Order::PENDING,
            'subtotal' => 440.00,
            'discount' => 0.00,
            'shipping_fee' => 150.00,
            'total' => 590.00,
            'payment_method' => 'cod',
            'shipping_address' => '45 Mabini St, Nasugbu, Batangas',
        ], $orderOverrides));

        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'quantity' => 2,
            'unit_price' => 220.00,
        ]);

        return $order;
    }
}
