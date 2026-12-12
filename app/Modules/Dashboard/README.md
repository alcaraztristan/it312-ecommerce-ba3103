# Admin Dashboard & Reports

> [!IMPORTANT]
> **BA 3103 · Group 5** owns this module.
> Your group also owns **Inventory & Stock** (`app/Modules/Inventory`).
> **Graded for your group:** Must 1–2 in this module and Must 1–2 in Inventory & Stock. Must 3–4 in both modules count as Stretch (bonus).

## Team — Group 5
| | |
| --- | --- |
| Group GitHub account | invited by school email |
| Members | Nirro Gabriel Belarmino (@nirrogabriel11); Jim Gabriel Casalla (@mellowchi); Kristine Katigbak (@gitty-tine); Kyle Cedrick Villajin (@kylevillajin) |

## Scope
The admin home page (`/admin`): sales figures, orders by status, top products, low-stock list, and a date-range sales report with CSV export. Also the admin navigation that links to every team's admin pages. Owns no tables.

## Progress
**Difficulty:** Medium–easy · starter about 25% done

> [!NOTE]
> **Already done in the starter: do not rebuild these.** Read this code first; your work builds on it.
>
> - [x] `/admin` page with total sales and order count
> - [x] `ReportService::salesSummary()` with optional date range
> - [x] Low-stock panel (shows seeded low-stock products)

**Your work: Must items (graded)**
- [x] 1. Orders by status and top 5 products by quantity sold on the dashboard
- [x] 2. Sales report page with a date range (`/admin/reports/sales`)
- [x] 3. CSV export of the report
- [x] 4. Admin menu partial (`dashboard::partials.admin-menu`) with Inventory links + feature tests (403 for customers, figures match orders)

**Your work: Stretch items (bonus, after all Musts)**
- [x] Daily sales chart on the dashboard using Chart.js from a CDN ([#100](https://github.com/batstateu-arasof-cics/it312-ecommerce-ba3103/issues/100))
- [x] Average order value comparison on the sales report ([#101](https://github.com/batstateu-arasof-cics/it312-ecommerce-ba3103/issues/101))

## Interface provided — `App\Contracts\ReportServiceInterface`
| Method | Parameters | Returns | Status |
| --- | --- | --- | --- |
| `salesSummary` | `?string $from, ?string $to` (Y-m-d) | `array` (total_sales, order_count, …) | Done |

## Events
- Fires: none
- Listens to: `StockLow` (optional, e.g. flash an alert)

## Dependencies used
| Module | Interface / method | Why |
| --- | --- | --- |
| Users team | `admin` middleware | Admin only |
| Catalog team | `Product` | Top products |
| Orders team | `Order`, `OrderItem` | Sales figures |
| Inventory team | `InventoryServiceInterface::lowStock` | Low-stock panel |

## Database
None.

## Routes
| Method | URI | Controller@action | Middleware |
| --- | --- | --- | --- |
| GET | `/admin` | `DashboardController@index` | auth, admin |
| GET | `/admin/reports/sales` | `DashboardController@report` | auth, admin |
| GET | `/admin/reports/sales/export` | `DashboardController@export` | auth, admin |

## Setup and testing
- Manual test: log in as `admin@shop.test`; verify orders by status and the top 5 products on `/admin`, then open `/admin/reports/sales`, choose a date range, and export the CSV. Confirm the report figures match orders in that range.
- Daily sales uses the dashboard's existing sales calculation for the last 30 calendar days, including today. Days with no sales appear as zero. **View daily sales data** opens the underlying figures even when the CDN is unavailable.
- For the sales report, choose both **From** and **To** to compare average order value with the immediately preceding range of the same inclusive length. The report shows a message when the previous range has no qualifying orders.
- Run `php artisan test tests/Feature/Dashboard` for Dashboard feature tests and `php artisan test` for the full suite.

## Changelog
| Date | Change | PR # | Author |
| --- | --- | --- | --- |
| | Starter code from instructor | — | Instructor |
| 2026-12-11 | Completed dashboard order summaries, sales report and CSV export, and admin navigation; feature tests passed (66 passed, 1 skipped). | #60 | @mellowchi |
| 2026-12-12 | Added the daily sales chart and the previous-period average order value comparison. | Pending | @nirrogabriel11 |
