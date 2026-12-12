# Cart & Wishlist

> [!IMPORTANT]
> **BA 3103 · Group 7** owns this module.

## Team — Group 7
| | |
| --- | --- |
| Group GitHub account | [@ecuz1272-tech](https://github.com/ecuz1272-tech) |
| Members | 3 (names are in the class tracker) |

## Scope
Shopping cart (add, update quantity, remove, subtotal) and wishlist (save for later, move to cart). The cart is stored in the database, so it survives logout.

## Progress
**Difficulty:** Easy · starter about 25% done

> [!NOTE]
> **Already done in the starter: do not rebuild these.** Read this code first; your work builds on it.
>
> - [x] `cart_items` and `wishlist_items` tables and models
> - [x] Add to cart, cart page with subtotal
> - [x] `CartService::getItems()`, `getSubtotal()`, `clear()`

**Your work: Must items (graded)**
- [x] 1. Stock check when adding (`CatalogServiceInterface::isAvailable`)
- [x] 2. Update quantity, with ownership check
- [x] 3. Remove item, with ownership check
- [x] 4. Wishlist: add/remove on the product page and a wishlist page + feature tests (stock limit, another user's item gives 403)

**Your work: Stretch items (bonus, after all Musts)**
- [ ] Move a wishlist item to the cart
- [ ] Cart item count in the nav (coordinate with Platform team; layout is shared)

## Interface provided — `App\Contracts\CartServiceInterface`
| Method | Parameters | Returns | Status |
| --- | --- | --- | --- |
| `getItems` | `int $userId` | `Collection` of `CartItem` with `product` | Done |
| `getSubtotal` | `int $userId` | `float` | Done |
| `clear` | `int $userId` | `void` | Done |

## Events
- Fires: none
- Listens to: none

## Dependencies used
| Module | Interface / method | Why |
| --- | --- | --- |
| Users team | `auth` | Cart belongs to a user |
| Catalog team | `CatalogServiceInterface::isAvailable`, `CatalogServiceInterface::getProduct`, `Product` | Stock check, active-product lookup, product data |
| Orders team | route `checkout.show` | Checkout button |

## Database
| Table | Columns | Migration file |
| --- | --- | --- |
| `cart_items` | user_id, product_id, quantity (unique user+product) | `database/migrations/2026_01_02_000400_create_cart_tables.php` |
| `wishlist_items` | user_id, product_id (unique user+product) | same file |

## Routes
| Method | URI | Controller@action | Middleware |
| --- | --- | --- | --- |
| GET | `/cart` | `CartController@index` | auth |
| POST | `/cart/{product}` | `CartController@add` | auth |
| PATCH | `/cart/items/{item}` | `CartController@update` | auth |
| DELETE | `/cart/items/{item}` | `CartController@remove` | auth |
| GET | `/wishlist` | `WishlistController@index` | auth |
| POST | `/wishlist/{product}` | `WishlistController@toggle` | auth |
## Setup and testing
- Manual test: log in as `customer@shop.test`, add two products, open `/cart`
- Automated tests: `php artisan test tests/Feature/Cart`
- Stock tests cover successful additions, rejection when the combined quantity exceeds stock, and acceptance when it exactly equals stock. Cart additions do not deduct inventory.
- Quantity tests cover successful updates, recalculated subtotals, stock limits, invalid quantities, and HTTP 403 for another customer's item. Rejected updates preserve the saved quantity.
- Removal tests cover owner removal, HTTP 403 for another customer's item, guest protection, empty-cart feedback, preservation of other items, subtotal updates, and unchanged inventory.
- Wishlist tests: `php artisan test --filter=WishlistTest`
- Seven wishlist tests cover saving, removal, product-page button state, customer isolation, guest protection, saving active out-of-stock products, and rejecting inactive products.
- Manual checks: cancel/confirm removal and cart, wishlist, and product-page usability at 375 px width.
- Integration: Catalog's product page includes `cart::partials.wishlist-button`; this change requires Catalog team review.
## Changelog
| Date | Change | PR # | Author |
| --- | --- | --- | --- |
| | Starter code from instructor | — | Instructor |
| 2026-12-11 | Add stock validation for combined cart quantities and three feature tests | #81 | @ecuz1272-tech |
| 2026-12-11 | Add quantity update form, ownership and stock checks, and four feature tests | #81 | @ecuz1272-tech |
| 2026-12-11 | Add item removal with ownership checks, confirmation, mobile support, and four feature tests | #82 | Jahaziel Lacson |
| 2026-12-11 | Add wishlist page and product-page controls with seven feature tests | Pending | Jhanezza Valdez |
