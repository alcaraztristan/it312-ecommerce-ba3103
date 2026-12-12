# Inventory & Stock

> [!IMPORTANT]
> **BA 3103 · Group 5** owns this module.
> Your group also owns **Admin Dashboard & Reports** (`app/Modules/Dashboard`).
> **Graded for your group:** Must 1–2 in this module and Must 1–2 in Admin Dashboard & Reports. Must 3–4 in both modules count as Stretch (bonus).

## Team — Group 5
| | |
| --- | --- |
| Group GitHub account | invited by school email |
| Members | Nirro Gabriel Belarmino (@nirrogabriel11); Jim Gabriel Casalla (@mellowchi); Kristine Katigbak (@gitty-tine); Kyle Cedrick Villajin (@kylevillajin) |

## Scope
Keeps `products.stock` correct: deducts on orders, restores on cancellation, records every change, alerts on low stock, and lets admins restock or correct stock. **The only module allowed to change `products.stock`.**

## Progress
**Difficulty:** Medium–hard · starter about 40% done

> [!NOTE]
> **Already done in the starter: do not rebuild these.** Read this code first; your work builds on it.
>
> - [x] `stock_movements` table and `StockMovement` model
> - [x] `deductStock()` with row locking, one `sale` movement per item, run by the `DeductStockOnOrder` listener
> - [x] `RestoreStockOnCancel` listener registered
> - [x] Low-stock threshold in `config/inventory.php` (`LOW_STOCK_THRESHOLD`, default 5) and `lowStock()`

**Your work: Must items (graded)**
- [x] 1. `restoreStock()`: add quantities back, record `cancel` movements, run only once per order
- [x] 2. Fire `StockLow` when a sale takes a product to or below the threshold
- [x] 3. Admin stock page (`/admin/inventory`): every product's stock with a restock form that records a `restock` movement
- [x] 4. Feature tests: order deducts, cancel restores once, restock adds, `StockLow` fires (`Event::fake()`)

**Your work: Stretch items (bonus, after all Musts)**
- [x] Per-product stock history page (admin-only, newest first, with pagination)
- [x] Manual correction with a required explanation (`adjustment` movements, can be negative)

## Interface provided — `App\Contracts\InventoryServiceInterface`
| Method | Parameters | Returns | Status |
| --- | --- | --- | --- |
| `deductStock` | `Order $order` | `void` | Done |
| `restoreStock` | `Order $order` | `void` | Done |
| `lowStock` | — | `Collection` of `Product` | Done |

## Events
- Fires: `StockLow` (Must 2)
- Listens to: `OrderPlaced` → `DeductStockOnOrder`, `OrderCancelled` → `RestoreStockOnCancel`

## Dependencies used
| Module | Interface / method | Why |
| --- | --- | --- |
| Catalog team | `Product` | Stock column |
| Orders team | `Order`, order events | What to deduct or restore |

## Database
| Table | Columns | Migration file |
| --- | --- | --- |
| `stock_movements` | product_id, order_id (nullable), user_id (nullable), change, reason, notes (nullable), created_at, updated_at | `database/migrations/2026_01_02_000800_create_stock_movements_table.php`, `2026_12_12_000900_add_notes_to_stock_movements_table.php` |

History reads the existing records without changing stock or the service interface. It shows signed quantities, reasons, timestamps in the app timezone, notes, and available user names/emails and order numbers/statuses. Missing details show `—`. Manual adjustments require an explanation stored in the movement's `notes` field. No service contract changes are required.

The low-stock threshold is a setting, not a column: `config('inventory.low_stock_threshold')`, set by `LOW_STOCK_THRESHOLD` in `.env`.

## Routes
| Method | URL | Action | Middleware |
| --- | --- | --- | --- |
| GET | `/admin/inventory` | `InventoryController@index` | auth, admin |
| GET | `/admin/inventory/{product}/history` | `InventoryController@history` (`admin.inventory.history`) | auth, admin |
| POST | `/admin/inventory/{product}/restock` | `InventoryController@restock` | auth, admin |
| POST | `/admin/inventory/{product}/adjust` | `InventoryController@adjust` | auth, admin |

## Setup and testing
- Manual test: note a product's stock; place an order for 2 and verify stock drops by 2 with a `sale` movement; cancel the order and verify stock is restored once with a `cancel` movement; restock from `/admin/inventory` and verify the stock and `restock` movement.
- Automated tests (2026-12-12, PHP 8.3.37): `php artisan test` — 264 passed, 1 skipped (1,737 assertions).
- History manual test: sign in as an admin, open `/admin/inventory`, and choose **View history** for a product. Restock it, then verify the new movement appears first with a positive quantity and the admin's details. Check a product without movements and confirm a customer receives HTTP 403 at the history URL; guests should be redirected to login.
- Adjustment manual test: sign in as an admin, submit a positive change and a negative change with explanations at `/admin/inventory`, and verify stock and `adjustment` history entries. Try a decrease that would put stock below zero and confirm it is rejected without changing stock. A customer receives HTTP 403 and a guest is redirected to login.
- History feature tests: `php artisan test --filter=StockHistoryTest` covers admin/guest/customer access, dates and signed changes, related details, newest-first ordering with ID tie-breaking, product isolation, empty/unknown products, 25-row pagination, deleted relations, escaped optional notes, and inventory links.
- Adjustment feature tests: `php artisan test --filter=StockAdjustmentTest` covers positive and negative changes, required explanations, admin attribution, rejection below zero, admin-only access, and the adjustment form. Results: 7 passed (26 assertions); all Inventory feature tests: 20 passed (88 assertions).
- History test results: 11 passed (52 assertions). Pint passed for the changed PHP files. Browser checks passed for guest/customer access, checkout, restocking, inventory-to-history navigation, empty history and a missing product. [Screenshot](docs/stock-history.png).

## Changelog
| Date | Change | PR # | Author |
| --- | --- | --- | --- |
| | Starter code from instructor | — | Instructor |
| 2026-12-11 | Completed stock restoration, low-stock alerts, admin restocking, and feature tests; feature tests passed (66 passed, 1 skipped). | #60 | @mellowchi |
| 2026-12-11 | Added admin-only per-product stock history and feature tests ([issue #88](https://github.com/batstateu-arasof-cics/it312-ecommerce-ba3103/issues/88)); 248 tests passed, 1 skipped. | — | @gitty-tine |
| 2026-12-12 | Added admin-only stock corrections with required explanations and adjustment movements ([issue #95](https://github.com/batstateu-arasof-cics/it312-ecommerce-ba3103/issues/95)). | #98 | @kylevillajin |
