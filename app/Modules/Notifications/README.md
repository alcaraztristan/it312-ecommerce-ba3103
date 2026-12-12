# Notifications

> [!IMPORTANT]
> **BA 3103 · Group 9** owns this module.
> Your group also owns **Shipping & Tracking** (`app/Modules/Shipping`).
> **Graded for your group:** Must 1–2 in this module and Must 1–2 in Shipping & Tracking. Must 3–4 in both modules count as Stretch (bonus).

## Team — Group 9
| | |
| --- | --- |
| Group GitHub account | [03Samaniego](https://github.com/03Samaniego) |
| Members | 4 (names are in the class tracker) |

## Scope
Emails for every order event (placed, paid, cancelled, shipped) and low-stock alerts to admins, sent through a queue and logged. In development, mail goes to the log or to Mailtrap (an external integration).

## Progress
**Difficulty:** Medium · starter about 25% done

> [!NOTE]
> **Already done in the starter: do not rebuild these.** Read this code first; your work builds on it.
>
> - [x] `notification_logs` table and model
> - [x] `NotificationService::send()` sends plain-text mail and logs it
> - [x] `SendOrderPlacedEmail` listener on `OrderPlaced`

**Your work: Must items (graded)**
- [x] 1. One Mailable with a Blade template for the order email (order number, items, total)
- [x] 2. Listeners and templates for `PaymentConfirmed` (receipt), `OrderCancelled`, `OrderShipped` (tracking number)
- [x] 3. `StockLow` listener that emails every admin
- [x] 4. Feature tests with `Mail::fake()` for each event

**Your work: Stretch items (bonus, after all Musts)**
- [ ] Queue the mails (`ShouldQueue`) and use Mailtrap
- [ ] Admin page listing `notification_logs` with "resend" for failed ones

## Interface provided — `App\Contracts\NotificationServiceInterface`
| Method | Parameters | Returns | Status |
| --- | --- | --- | --- |
| `send` | `User $user, string $template, array $data` | `void` | Complete (Blade templates for `order_placed`, `payment_confirmed`, `order_cancelled`, `order_shipped`, `stock_low`) |

## Events
- Fires: none
- Listens to: `OrderPlaced`, `PaymentConfirmed`, `OrderCancelled`, `OrderShipped`, `StockLow` (all done)

## Dependencies used
| Module | Interface / method | Why |
| --- | --- | --- |
| Users team | `User` email, admin role | Recipients |
| Orders team | `Order`, order events | Content |
| Payments team | `PaymentConfirmed` | Receipt |
| Inventory team | `StockLow` | Admin alert |
| Shipping team | `OrderShipped`, `Shipment` | Tracking email |

## Database
| Table | Columns | Migration file |
| --- | --- | --- |
| `notification_logs` | user_id, template, channel, status, data, error | `database/migrations/2026_01_02_001000_create_notification_logs_table.php` |

## Routes
None yet.

## Setup and testing
- With `MAIL_MAILER=log`, sent mails appear in `storage/logs/laravel.log`
- Manual test: place an order, check the log file and the `notification_logs` table
- Automated tests: `php artisan test --filter=OrderEmailNotificationsTest` (uses `Mail::fake()` to verify `order_placed`, `payment_confirmed`, `order_cancelled`, `order_shipped`, and `stock_low` Blade emails to multiple admins, missing-order/no-admin guards, and `notification_logs` sent/failed logging)

## Changelog
| Date | Change | PR # | Author |
| --- | --- | --- | --- |
| | Starter code from instructor | — | Instructor |
| 2026-12-12 | Add Blade Mailable (`OrderNotificationMail`), `order_placed`/`payment_confirmed`/`order_cancelled` views & listeners, and feature tests | #90 | 03Samaniego |
| 2026-12-12 | Add `OrderShipped` and `StockLow` listeners, Blade views, and full `Mail::fake()` feature tests | TBD | KyrusEsguerra22-creator |
