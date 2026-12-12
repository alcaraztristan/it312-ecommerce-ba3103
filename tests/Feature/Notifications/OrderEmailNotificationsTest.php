<?php

namespace Tests\Feature\Notifications;

use App\Contracts\NotificationServiceInterface;
use App\Events\OrderCancelled;
use App\Events\OrderPlaced;
use App\Events\OrderShipped;
use App\Events\PaymentConfirmed;
use App\Events\StockLow;
use App\Models\User;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Notifications\Mail\OrderNotificationMail;
use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Models\Payment;
use App\Modules\Shipping\Models\Shipment;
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

    public function test_order_shipped_sends_tracking_mailable_and_logs_sent(): void
    {
        Mail::fake();

        $customer = User::factory()->create([
            'email' => 'shipped@example.com',
            'role' => 'customer',
        ]);

        $order = $this->createOrderWithItems($customer, ['status' => Order::SHIPPED]);

        $shipment = Shipment::create([
            'order_id' => $order->id,
            'courier' => 'LBC Express',
            'tracking_number' => 'LBC-998877',
            'status' => 'shipped',
            'shipped_at' => now(),
        ]);

        OrderShipped::dispatch($shipment);

        Mail::assertSent(OrderNotificationMail::class, function (OrderNotificationMail $mail) use ($customer, $order): bool {
            $html = $mail->render();

            return $mail->hasTo($customer->email)
                && $mail->template === 'order_shipped'
                && $mail->emailSubject === "Your order has shipped ({$order->number()})"
                && str_contains($html, 'Order Shipped')
                && str_contains($html, 'LBC Express')
                && str_contains($html, 'LBC-998877')
                && str_contains($html, $order->number())
                && str_contains($html, 'Kapeng Barako 250g')
                && str_contains($html, 'PHP 590.00');
        });

        $this->assertDatabaseHas('notification_logs', [
            'user_id' => $customer->id,
            'template' => 'order_shipped',
            'channel' => 'mail',
            'status' => 'sent',
            'error' => null,
        ]);
    }

    public function test_order_shipped_skips_cleanly_when_order_is_missing(): void
    {
        Mail::fake();

        $shipment = new Shipment([
            'order_id' => 999999,
            'courier' => 'J&T Express',
            'tracking_number' => 'JT-123456',
            'status' => 'shipped',
        ]);

        OrderShipped::dispatch($shipment);

        Mail::assertNothingSent();
        $this->assertDatabaseCount('notification_logs', 0);
    }

    public function test_stock_low_emails_every_admin_and_logs_sent(): void
    {
        Mail::fake();
        // Other test suites may seed admin users into the shared in-memory database.
        User::where('role', 'admin')->update(['role' => 'customer']);

        $adminOne = User::factory()->create([
            'name' => 'Admin One',
            'email' => 'admin1@example.com',
            'role' => 'admin',
        ]);
        $adminTwo = User::factory()->create([
            'name' => 'Admin Two',
            'email' => 'admin2@example.com',
            'role' => 'admin',
        ]);
        $customer = User::factory()->create([
            'email' => 'buyer@example.com',
            'role' => 'customer',
        ]);

        $category = Category::create([
            'name' => 'Coffee',
            'slug' => 'coffee-low-'.uniqid(),
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Sagada Beans 500g',
            'slug' => 'sagada-beans-'.uniqid(),
            'description' => 'Single-origin Benguet coffee.',
            'price' => 350.00,
            'stock' => 3,
            'is_active' => true,
        ]);

        StockLow::dispatch($product);

        Mail::assertSent(OrderNotificationMail::class, 2);

        foreach ([$adminOne, $adminTwo] as $admin) {
            Mail::assertSent(OrderNotificationMail::class, function (OrderNotificationMail $mail) use ($admin): bool {
                $html = $mail->render();

                return $mail->hasTo($admin->email)
                    && $mail->template === 'stock_low'
                    && $mail->emailSubject === 'Low stock alert: Sagada Beans 500g'
                    && str_contains($html, 'Low Stock Alert')
                    && str_contains($html, 'Sagada Beans 500g')
                    && str_contains($html, '3');
            });

            $this->assertDatabaseHas('notification_logs', [
                'user_id' => $admin->id,
                'template' => 'stock_low',
                'channel' => 'mail',
                'status' => 'sent',
                'error' => null,
            ]);
        }

        Mail::assertNotSent(OrderNotificationMail::class, fn (OrderNotificationMail $mail): bool => $mail->hasTo($customer->email));
        $this->assertDatabaseMissing('notification_logs', [
            'user_id' => $customer->id,
            'template' => 'stock_low',
        ]);
    }

    public function test_stock_low_skips_cleanly_when_no_admins_exist(): void
    {
        Mail::fake();
        User::where('role', 'admin')->update(['role' => 'customer']);

        User::factory()->create([
            'email' => 'onlycustomer@example.com',
            'role' => 'customer',
        ]);

        $category = Category::create([
            'name' => 'Tea',
            'slug' => 'tea-'.uniqid(),
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Cordillera Herbal Tea',
            'slug' => 'cordillera-tea-'.uniqid(),
            'description' => 'Herbal tea.',
            'price' => 150.00,
            'stock' => 2,
            'is_active' => true,
        ]);

        StockLow::dispatch($product);

        Mail::assertNothingSent();
        $this->assertDatabaseCount('notification_logs', 0);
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
