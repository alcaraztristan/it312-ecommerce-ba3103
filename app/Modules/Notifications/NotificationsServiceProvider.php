<?php

namespace App\Modules\Notifications;

use App\Contracts\NotificationServiceInterface;
use App\Events\OrderCancelled;
use App\Events\OrderPlaced;
use App\Events\OrderShipped;
use App\Events\PaymentConfirmed;
use App\Events\StockLow;
use App\Modules\Notifications\Listeners\SendLowStockAlertEmail;
use App\Modules\Notifications\Listeners\SendOrderCancelledEmail;
use App\Modules\Notifications\Listeners\SendOrderPlacedEmail;
use App\Modules\Notifications\Listeners\SendOrderShippedEmail;
use App\Modules\Notifications\Listeners\SendPaymentConfirmedEmail;
use App\Modules\Notifications\Services\NotificationService;
use App\Providers\ModuleServiceProvider;

/** Notifications team - Notifications */
class NotificationsServiceProvider extends ModuleServiceProvider
{
    protected string $module = 'Notifications';

    protected string $viewNamespace = 'notifications';

    public $singletons = [
        NotificationServiceInterface::class => NotificationService::class,
    ];

    protected array $listen = [
        OrderPlaced::class => SendOrderPlacedEmail::class,
        PaymentConfirmed::class => SendPaymentConfirmedEmail::class,
        OrderCancelled::class => SendOrderCancelledEmail::class,
        OrderShipped::class => SendOrderShippedEmail::class,
        StockLow::class => SendLowStockAlertEmail::class,
    ];
}
