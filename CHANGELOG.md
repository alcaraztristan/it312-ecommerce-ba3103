# Changelog

Maintained by Platform team. One section per release tag on `develop`: v0.1 (week-2 checkpoint) and v1.0 (final demo).

## v0.1 — 2026-12-12
Week-2 checkpoint release on `develop` (Groups 2–7 core modules merged; 248 passed, 1 skipped in CI).

### Added
- **Users & Auth:** Login, registration, profile edit, address book, password reset, and `/admin/users` role management (#38–#42, #85)
- **Product Catalog:** Category listing, product detail gallery, image uploads, multiple product images, related products, and admin category management (#48–#61)
- **Search & Filters:** Keyword search, category filter, price range filter, sorting, suggestions, validation, and minimum rating filter (#49–#70)
- **Checkout & Orders:** Checkout validation/integration, order history, order cancellation, admin order filters, printable receipt, edge-case & event contract tests (#37, #47, #71–#79)
- **Cart & Wishlist:** Cart stock validation, quantity update, item removal, and wishlist management (#81–#83)
- **Payments:** Online checkout redirect, payment return pages, webhook handler, signature verification, and webhook tests — 4/4 Musts (#56, #63, #84, #86, #87)
- **Inventory & Dashboard:** Stock restoration (`restoreStock()`), low-stock tracking, admin sales/inventory reports, CSV export, and `/admin/inventory/{product}/history` (#60, #89)

### Known issues
- Group 8 (Reviews & Ratings) module is still pending.
- Group 9 (Notifications & Shipping) module is still pending.
- `CancelOrderFlowTest` (and pending cross-module integration tests `#45`, `#46`, `#77`, `#80`) remain skipped until Group 8 and Group 9 merge.

## v0.0 — Starter code
- Laravel project with 12 module folders, shared contracts and events
- Working path: browse → cart → COD checkout → stock deducted → email logged → order history → admin dashboard
- `StarterFlowTest` integration test and CI workflow

<!--
## v0.1 — YYYY-MM-DD
### Added
- [Cart] Update and remove cart items (#12)
### Fixed
- [Inventory] Stock no longer goes negative (#15)
### Known issues
-
-->
