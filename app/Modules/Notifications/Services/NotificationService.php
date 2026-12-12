<?php

namespace App\Modules\Notifications\Services;

use App\Contracts\NotificationServiceInterface;
use App\Models\User;
use App\Modules\Notifications\Mail\OrderNotificationMail;
use App\Modules\Notifications\Models\NotificationLog;
use Illuminate\Support\Facades\Mail;
use Throwable;

class NotificationService implements NotificationServiceInterface
{
    public function send(User $user, string $template, array $data = []): void
    {
        try {
            // TODO (Notifications team): queue the mail (implements ShouldQueue) so checkout is not slowed down
            Mail::to($user->email)->send(new OrderNotificationMail(
                template: $template,
                emailSubject: $this->subject($template, $data),
                data: $data,
                recipientName: $user->name,
            ));

            $this->log($user, $template, $data, 'sent');
        } catch (Throwable $e) {
            $this->log($user, $template, $data, 'failed', $e->getMessage());
        }
    }

    private function subject(string $template, array $data = []): string
    {
        $orderSuffix = isset($data['order_number']) && $data['order_number'] !== ''
            ? " ({$data['order_number']})"
            : '';

        return match ($template) {
            'order_placed' => 'We received your order'.$orderSuffix,
            'payment_confirmed' => 'Payment receipt for your order'.$orderSuffix,
            'order_cancelled' => 'Your order has been cancelled'.$orderSuffix,
            'order_shipped' => 'Your order has shipped'.$orderSuffix,
            'stock_low' => 'Low stock alert'.(isset($data['product_name']) && $data['product_name'] !== '' ? ": {$data['product_name']}" : ''),
            default => 'Update from '.config('app.name'),
        };
    }

    private function log(User $user, string $template, array $data, string $status, ?string $error = null): void
    {
        NotificationLog::create([
            'user_id' => $user->id,
            'template' => $template,
            'channel' => 'mail',
            'status' => $status,
            'data' => $data,
            'error' => $error,
        ]);
    }
}
