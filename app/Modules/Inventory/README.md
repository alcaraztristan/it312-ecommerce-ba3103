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
- [ ] Per-product stock history page
- [ ] Manual correction with a reason (`adjustment` movements, can be negative)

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
| `stock_movements` | product_id, order_id, user_id, change, reason | `database/migrations/2026_01_02_000800_create_stock_movements_table.php` |

The low-stock threshold is a setting, not a column: `config('inventory.low_stock_threshold')`, set by `LOW_STOCK_THRESHOLD` in `.env`.

## Routes
| GET | `/admin/inventory` | `InventoryController@index` | auth, admin |
| POST | `/admin/inventory/{product}/restock` | `InventoryController@restock` | auth, admin |

## Setup and testing
- Manual test: note a product's stock; place an order for 2 and verify stock drops by 2 with a `sale` movement; cancel the order and verify stock is restored once with a `cancel` movement; restock from `/admin/inventory` and verify the stock and `restock` movement.
- Automated tests: `php artisan test` — 66 passed, 1 skipped.

## Changelog
| Date | Change | PR # | Author |
| --- | --- | --- | --- |
| | Starter code from instructor | — | Instructor |
| 2026-12-11 | Completed stock restoration, low-stock alerts, admin restocking, and feature tests; feature tests passed (66 passed, 1 skipped). | #60 | @mellowchi |
