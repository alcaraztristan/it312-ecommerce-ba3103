# Checkout & Orders

> [!IMPORTANT]
> **BA 3103 · Group 4** owns this module.

## Team — Group 4
| | |
| --- | --- |
| Group GitHub account | @BreniAlco |
| Members | 5 (names are in the class tracker) |

## Scope
Checkout, order creation from the cart, customer order history and detail, cancellation, and admin order management. **This is the hub module: six teams depend on it.** Keep `OrderServiceInterface` and the order events stable.

## Progress
**Difficulty:** Hard · starter about 40% done

> [!NOTE]
> **Already done in the starter: do not rebuild these.** Read this code first; your work builds on it.
>
> - [x] `Order` and `OrderItem` models, status constants and the allowed `TRANSITIONS` map with `canTransitionTo()`
> - [x] Checkout page and `createFromCart()` (totals, items, clears cart, fires `OrderPlaced`)
> - [x] Customer order history (`/orders`)
> - [x] `hasPurchased()` (used by Reviews team)
> - [x] Listeners `MarkOrderPaid` and `MarkOrderShipped`

**Your work: Must items (graded)**
- [x] 1. Order detail page (`/orders/{order}`): items, totals, address, payment status, tracking from `ShippingServiceInterface`; owner only
- [x] 2. Cancel a pending order (`POST /orders/{order}/cancel`); `updateStatus()` enforces `canTransitionTo()` and fires `OrderCancelled`
- [x] 3. Admin order list with a status dropdown that calls `updateStatus()` (`/admin/orders`)
- [x] 4. Re-check stock for every item before placing the order + feature tests (totals, empty cart, cancel, invalid transition)

**Your work: Stretch items (bonus, after all Musts)**
- [x] Address picker at checkout (after Users team's address book)
- [x] Admin order filters by status and date, admin order detail page

## Interface provided — `App\Contracts\OrderServiceInterface`
| Method | Parameters | Returns | Status |
| --- | --- | --- | --- |
| `createFromCart` | `int $userId, array $checkout` (address_id, voucher_code, payment_method) | `Order` | Done (includes stock re-check) |
| `find` | `int $orderId` | `?Order` with items | Done |
| `updateStatus` | `int $orderId, string $status` | `Order` | Done (enforces transitions, fires `OrderCancelled`) |
| `hasPurchased` | `int $userId, int $productId` | `bool` | Done |

## Events
- Fires: `OrderPlaced` (done), `OrderCancelled` (done)
- Listens to: `PaymentConfirmed` → `MarkOrderPaid` (done), `OrderShipped` → `MarkOrderShipped` (done)

## Dependencies used
| Module | Interface / method | Why |
| --- | --- | --- |
| Users team | `UserServiceInterface::getDefaultAddress` | Shipping address |
| Catalog team | `CatalogServiceInterface::isAvailable` | Stock re-check before order creation |
| Cart team | `CartServiceInterface::getItems`, `getSubtotal`, `clear` | Build the order |
| Vouchers (unassigned) | `VoucherServiceInterface::apply` | Discount |
| Payments team | `PaymentServiceInterface::createPayment` | Payment record / online checkout |
| Shipping team | `ShippingServiceInterface::getShippingFee`, `getTracking` | Shipping fee and order tracking |

## Integration diagrams

### Cross-module service and event integration

```mermaid
flowchart TD
    subgraph Orders["Orders Module (Group 4)"]
        CC["CheckoutController"]
        OC["OrderController / AdminOrderController"]
        OS["OrderService (OrderServiceInterface)"]
        MOP["MarkOrderPaid Listener"]
        MOS["MarkOrderShipped Listener"]
    end

    subgraph Contracts["Cross-Module Service Contracts"]
        Cart["CartServiceInterface"]
        Catalog["CatalogServiceInterface"]
        Users["UserServiceInterface"]
        Vouchers["VoucherServiceInterface"]
        Shipping["ShippingServiceInterface"]
        Payments["PaymentServiceInterface"]
    end

    subgraph Events["Domain Events"]
        EPlaced["OrderPlaced (to Inventory, Vouchers, Shipping, Notifications)"]
        ECancelled["OrderCancelled (to Inventory, Notifications)"]
        EPaid["PaymentConfirmed (from Payments)"]
        EShipped["OrderShipped (from Shipping)"]
    end

    CC -->|"getItems, getSubtotal"| Cart
    CC -->|"isAvailable"| Catalog
    CC -->|"getDefaultAddress"| Users
    CC -->|"apply"| Vouchers
    CC -->|"getShippingFee"| Shipping
    CC -->|"createFromCart"| OS
    CC -->|"createPayment"| Payments

    OC -->|"getTracking"| Shipping
    OC -->|"updateStatus"| OS

    OS -->|"getItems, getSubtotal, clear"| Cart
    OS -->|"isAvailable"| Catalog
    OS -->|"getDefaultAddress"| Users
    OS -->|"apply"| Vouchers
    OS -->|"getShippingFee"| Shipping

    OS -.->|"dispatches on createFromCart"| EPlaced
    OS -.->|"dispatches on cancelled status"| ECancelled

    EPaid -.->|"handled by"| MOP
    MOP -->|"find, updateStatus to paid"| OS

    EShipped -.->|"handled by"| MOS
    MOS -->|"find, updateStatus to shipped"| OS
```

### Allowed order status transitions (`Order::TRANSITIONS`)

```mermaid
stateDiagram-v2
    [*] --> pending : createFromCart (fires OrderPlaced)
    pending --> paid : PaymentConfirmed (MarkOrderPaid) or Admin updateStatus
    pending --> cancelled : Customer cancel or Admin updateStatus (fires OrderCancelled)
    paid --> shipped : OrderShipped (MarkOrderShipped) or Admin updateStatus
    paid --> cancelled : Admin updateStatus (fires OrderCancelled)
    shipped --> completed : Admin updateStatus
    completed --> [*]
    cancelled --> [*]
```

## Database
| Table | Columns | Migration file |
| --- | --- | --- |
| `orders` (core) | user_id, status, subtotal, discount, shipping_fee, total, voucher_code, payment_method, address_id, shipping_address | `database/migrations/2026_01_01_000200_create_orders_tables.php` |
| `order_items` (core) | order_id, product_id, product_name, quantity, unit_price | same file |

## Routes
| Method | URI | Controller@action | Middleware |
| --- | --- | --- | --- |
| GET | `/checkout` | `CheckoutController@show` | auth |
| POST | `/checkout` | `CheckoutController@store` | auth |
| GET | `/orders` | `OrderController@index` | auth |
| GET | `/orders/{order}` | `OrderController@show` | auth |
| POST | `/orders/{order}/cancel` | `OrderController@cancel` | auth |
| GET | `/admin/orders` | `AdminOrderController@index` | auth, admin |
| GET | `/admin/orders/{order}` | `AdminOrderController@show` | auth, admin |
| PATCH | `/admin/orders/{order}/status` | `AdminOrderController@updateStatus` | auth, admin |

## Setup and testing
- Manual test: add items to the cart, check out with COD, filter by status or search via `?q=` in `/orders`, print the receipt or cancel a pending order in `/orders/{order}`, and manage statuses/filters in `/admin/orders`
- Automated tests: `php artisan test tests/Feature/Orders` (`OrdersModuleTest`, `OrderEventsContractTest`, `OrderEdgeCasesTest`, `AdminOrderFiltersTest`)

## Changelog
| Date | Change | PR # | Author |
| --- | --- | --- | --- |
| | Starter code from instructor | — | Instructor |
| 2026-11-27 | Implement Must 1–4: customer order detail (`/orders/{order}`) with items, totals, address, payment status, and `ShippingServiceInterface` tracking; customer pending order cancellation (`POST /orders/{order}/cancel`) + `OrderService::updateStatus()` transition enforcement and `OrderCancelled` event; admin order list/detail and status updates (`/admin/orders`); checkout stock re-check (`CatalogServiceInterface::isAvailable()`) and `OrdersModuleTest` feature tests | — | Brent Alcover (@BreniAlco) / Group 4 |
| 2026-11-27 | Review & polish Checkout & Orders: add checkout address picker with ownership validation and `latest('id')` ordering, pre-voucher product/stock check, voucher code normalization/preview/validation, transactional status locking, status badges & progress timeline, customer order status filter & empty states, admin search/status/date filters, responsive UI refresh, and expanded `OrdersModuleTest` coverage | #37 | Jasmine Ramos (@jaesumin02) |
| 2026-12-11 | Add edge-case feature tests for paid-order cancellation (`OrderCancelled` once + duplicate block), full admin status transition map & invalid status validation, and deactivated-product checkout guard; sync `feature/orders-tests-docs` with `develop` (65 passed, 1 skipped; `OrdersModuleTest`: 17 passed, 132 assertions) | #47 | Jasmine Ramos (@jaesumin02) |
| 2026-12-11 | Add admin cancel confirmation guard on `/admin/orders` and `/admin/orders/{order}` status forms, normalize `voucher_code` in `OrderService::createFromCart()`, and add cross-module event and listener contract tests (`OrderEventsContractTest`) | PR #71 | Brent Alcover (@BreniAlco) |
| 2026-12-11 | Add service and model edge-case feature tests (`OrderEdgeCasesTest`) for Orders | #73 | Ezra Mendoza (@ezralala) |
| 2026-12-11 | Add `AdminOrderFiltersTest` feature tests covering admin order search by customer name/email, combined status/date filters with pagination query string persistence, empty-filter state, and 404 handling for non-existent order IDs | #76 | Laparan, Wynchele Vea D. (@Veanggg) |
| 2026-12-11 | Add cross-module integration flowchart and `Order::TRANSITIONS` state diagram to module README, and sync Orders automated test command and changelog | #74 | Laparan, Wynchele Vea D. (@Veanggg) |
| 2026-12-11 | Add customer order search filter (`?q=` by order number or product name, preserved pagination query string, and empty state with clear option) in `/orders`, add printable receipt button (`Print receipt`) with `print:hidden` interactive controls in `/orders/{order}`, sync with `develop`, and add 5 `?q=` order search feature tests in `OrdersModuleTest` | #72 | Mendoza, Ezra Sabina (@ezralala) |
| 2026-12-11 | Add address book link (`addresses.index` / `addresses.create` guarded with `Route::has`) in checkout shipping address section and "Continue online payment" resume link in order detail payment card | — | Colecha, Christine Joy M. (@ceejl22) |
