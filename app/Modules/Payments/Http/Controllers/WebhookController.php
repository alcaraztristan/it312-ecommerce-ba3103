<?php

namespace App\Modules\Payments\Http\Controllers;

use App\Contracts\PaymentServiceInterface;
use App\Http\Controllers\Controller;
use App\Modules\Payments\Gateway\GatewayClient;
use Illuminate\Http\Request;

class WebhookController extends Controller
{
    /** The gateway posts here. CSRF is disabled for this URI in bootstrap/app.php. */
    public function __invoke(Request $request, PaymentServiceInterface $payments, GatewayClient $gateway)
    {
        $secret = config('services.payment_gateway.webhook_secret');
        $signature = (string) $request->header('X-Mock-Signature');

    if (! filled($secret)) {
    abort(401, 'Invalid webhook signature.');
    }

        $expectedSignature = $gateway->expectedSignature($request->getContent());

    if (! hash_equals($expectedSignature, $signature)) {
    abort(401, 'Invalid webhook signature.');
    }

        $payments->handleWebhook($request->json()->all());

        return response()->json(['received' => true]);
    }
}
