# Payments

> [!IMPORTANT]
> **BA 3103 · Group 6** owns this module.

## Team — Group 6
| | |
| --- | --- |
| Group GitHub account | [RenzonAlsaybar](https://github.com/RenzonAlsaybar) |
| Members | 5 (names are in the class tracker) |

## Scope
Cash on delivery and online payment through a payment gateway. This semester the gateway is the **mock gateway** in `/mock-gateway`: a separate server that behaves like PayMongo (API key, checkout page, signed webhooks). Handles the webhook and confirms payments. This is the project's main external system integration.

## Progress
**Difficulty:** Hard · starter about 40% done

> [!NOTE]
> **Already done in the starter: do not rebuild these.** Read this code first; your work builds on it.
>
> - [x] `payments` table and `Payment` model
> - [x] Mock payment gateway in `/mock-gateway` (an external system with its own server, API key and signed webhooks)
> - [x] `Gateway/GatewayClient` that creates checkouts on the gateway
> - [x] `createPayment()` for COD and online (online saves `gateway_reference` and `checkout_url`, then checkout redirects there)
> - [x] Webhook route `POST /payments/webhook` (CSRF excluded)

**Your work: Must items (graded)**
- [x] 1. Return pages `/payments/success` and `/payments/failed` the gateway redirects to, showing the order number and status
- [x] 2. Webhook signature check in `WebhookController`: reject with 401 unless `X-Mock-Signature` matches (`hash_equals`)
- [x] 3. `handleWebhook()`: find the payment, update it once (ignore repeats), fire `PaymentConfirmed` on success
- [x] 4. Feature tests: online checkout with `Http::fake()`, valid and invalid webhook signatures, repeated webhook

**Your work: Stretch items (bonus, after all Musts)**
- [ ] "Pay again" button for a pending online order
- [ ] Swap the mock for the real PayMongo test mode (only the URL, keys and signature header change)

## Interface provided — `App\Contracts\PaymentServiceInterface`
| Method | Parameters | Returns | Status |
| --- | --- | --- | --- |
| `createPayment` | `Order $order, string $method` (cod, online) | `Payment` | Done |
| `handleWebhook` | `array $payload` | `void` | Done — processes pending online payments once |

## Events
- Fires: `PaymentConfirmed` (Must 3)
- Listens to: none

## Dependencies used
| Module | Interface / method | Why |
| --- | --- | --- |
| Orders team | `Order` model, `CheckoutController` calls `createPayment` | Amount and order link |

## Database
| Table | Columns | Migration file |
| --- | --- | --- |
| `payments` | order_id, method, status, amount, gateway_reference, checkout_url, paid_at | `database/migrations/2026_01_02_000700_create_payments_table.php` |

## Routes
| Method | URI | Controller@action | Middleware |
| --- | --- | --- | --- |
| POST | `/payments/webhook` | `WebhookController` | web (CSRF excluded) |
| GET | `/payments/success?checkout_id=cs_...` | `PaymentReturnController` | web, auth |
| GET | `/payments/failed?checkout_id=cs_...` | `PaymentReturnController` | web, auth |

### Payment return pages

Both return pages show the customer's own order and saved payment status.
Login is required. These pages do not update payment records.
Both routes were checked with pending payments; paid/failed integration
testing awaits webhook processing.

## Setup and testing
Run two servers in two terminals:

```bash
php artisan serve                              # the shop, http://localhost:8000
php -S localhost:9000 mock-gateway/index.php   # the gateway, http://localhost:9000
```
### Webhook processing

- Finds online payments using `data.id` and `gateway_reference`.
- Successful payments become paid, receive `paid_at`, and fire `PaymentConfirmed`.
- Failed payments become failed without firing `PaymentConfirmed`.
- Already paid or failed payments are unchanged on repeated delivery.
- Unknown checkout references and unsupported event types are ignored.

Manual checks:
- Successful payment: payment Paid, order Paid.
- Failed payment: payment Failed, order Pending.

### Webhook signature verification
WebhookController checks X-Mock-Signature against the expected signature
of the exact request body using hash_equals().
Automated signature tests:
Missing signature: 401 Unauthorized.
Invalid signature: 401 Unauthorized.
Valid signature: 200 OK, with the payload forwarded for processing.

Run: php artisan test --filter=WebhookSignatureTest

Manual checks:
-Missing signature: 401 Unauthorized.
-Invalid signature: 401 Unauthorized.
-Valid signature: 200 OK with {"received":true}.


Existing automated tests: 62 passed, 1 skipped, 235 assertions.

- Settings are in `.env` (`PAYMENT_GATEWAY_URL`, `PAYMENT_GATEWAY_SECRET`, `PAYMENT_GATEWAY_WEBHOOK_SECRET`) and read through `config('services.payment_gateway')`.
- Gateway API: `POST /v1/checkouts` with `Authorization: Bearer sk_test_mock`. Webhook body: `{"type": "checkout.paid" | "checkout.failed", "data": {id, reference, amount, status}}`, header `X-Mock-Signature` = HMAC-SHA256 of the raw body with the webhook secret.
- The gateway dashboard at http://localhost:9000 lists every checkout and webhook it sent, and can resend a webhook (use it to test repeats).
- Manual test: check out with "Pay online", click Pay on the gateway page, check the `payments` row and the order status.
- Automated tests: `php artisan test --filter=PaymentReturnTest`.
  - Both return pages redirect guests to login and reject another customer's checkout with 404.
  - The owner sees the saved order number, amount, reference and payment status.
  - Pending, paid and failed records are checked on both URLs; viewing a return page does not change payment or order records.
  - Verified on the Task 1 code with PHP 8.6.0 and an isolated SQLite test database: 10 return-page cases passed (88 assertions); full suite 72 passed, 1 skipped (323 assertions).
  - These tests create saved payment records directly; gateway webhook processing is covered by the later tasks.

## Online checkout tests
File: tests/Feature/Payments/OnlineCheckoutTest.php

Uses Http::fake() to simulate gateway responses.
Checks that online checkout creates a pending payment with the correct amount.
Checks the gateway request, saved checkout reference and URL, and customer redirect.
Checks that a gateway error leaves the order and payment pending.

Run: php artisan test --filter=OnlineCheckoutTest

### Webhook feature tests

File: `tests/Feature/Payments/PaymentWebhookTest.php`

- Successful payment updates the payment and order to Paid.
- Failed payment leaves the order Pending.
- Missing and invalid signatures return 401 without changing payment records.
- Repeated successful webhooks fire PaymentConfirmed only once.
- Repeated or conflicting deliveries leave completed payment and order records unchanged.

Run: `php artisan test --filter=PaymentWebhookTest`

## Changelog
| Date | Change | PR # | Author |
| --- | --- | --- | --- |
| | Starter code from instructor | — | Instructor |
| 2026-12-10 | Add webhook signature verification | #63 | RANDOLPH MENDOZA |
| 2026-12-11 | Add automated webhook signature tests | #63 | RANDOLPH MENDOZA |
| 2026-12-10 | Add authenticated payment return pages with ownership checks | #56 | Renzon Alsaybar |
| 2026-12-11 | Add return-page feature tests and complete group account details | #56 | Renzon Alsaybar |
| 2026-12-11 | Implement one-time webhook payment processing | #84 | MARWIN ROXAS |
| 2026-12-11 | Add online checkout feature tests using Http::fake() | #86 | DAN MAR CHERRUBIN REYES |
| 2026-12-11 | Add webhook processing and repeated-delivery feature tests | #87 | Jeremy Cruz |