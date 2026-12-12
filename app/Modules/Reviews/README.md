# Reviews & Ratings

> [!IMPORTANT]
> **BA 3103 · Group 8** owns this module.

## Team — Group 8
| | |
| --- | --- |
| Group GitHub account | `@cedillajanine` |
| Members | 3 (names are in the class tracker) |

## Scope
Star ratings and written reviews on the product page. Only customers who bought the product can review it, once per product. Admins can hide reviews.

## Progress
**Difficulty:** Easy · starter about 25% done

> [!NOTE]
> **Already done in the starter: do not rebuild these.** Read this code first; your work builds on it.
>
> - [x] `reviews` table and `Review` model
> - [x] `getAverageRating()` and the reviews section on the product page
> - [x] Seeded sample reviews; `OrderServiceInterface::hasPurchased()` is ready to use

**Your work: Must items (graded)**
- [x] 1. Review form and `POST /products/{product}/reviews` with validation (rating 1–5)
- [x] 2. Only buyers can review (`hasPurchased`), one review per product
- [x] 3. Admin review list with hide/show (`/admin/reviews`)
- [x] 4. Move the queries out of the partial into the service + feature tests (non-buyer 403, duplicate rejected)

**Your work: Stretch items (bonus, after all Musts)**
- [ ] Edit or delete your own review
- [ ] Star breakdown (how many 5-star, 4-star, ...)

## Interface provided — `App\Contracts\ReviewServiceInterface`
| Method | Parameters | Returns | Status |
| --- | --- | --- | --- |
| `getAverageRating` | `int $productId` | `?float` | Done |

## Events
- Fires: none
- Listens to: none

## Dependencies used
| Module | Interface / method | Why |
| --- | --- | --- |
| Users team | `auth`, `admin` | Who may post and moderate |
| Catalog team | product page includes the partial | Where reviews show |
| Orders team | `OrderServiceInterface::hasPurchased` | Buyers only |

## Database
| Table | Columns | Migration file |
| --- | --- | --- |
| `reviews` | product_id, user_id, rating, comment, is_approved | `database/migrations/2026_01_02_001200_create_reviews_table.php` |

## Routes
| Method | URI | Name | Middleware | Controller |
| --- | --- | --- | --- | --- |
| `POST` | `/products/{product}/reviews` | `reviews.store` | `auth` | `ReviewController@store` |
| `GET` | `/admin/reviews` | `admin.reviews.index` | `auth`, `admin` | `AdminReviewController@index` |
| `PATCH` | `/admin/reviews/{review}/toggle` | `admin.reviews.toggle` | `auth`, `admin` | `AdminReviewController@toggle` |

## Setup and testing
- Database setup: `php artisan migrate:fresh --seed`
- Manual test: open any seeded product and check the Reviews section; sign in as admin (`admin@shop.test`) and visit `/admin/reviews` to toggle visibility
- Reviews test suite: `php artisan test tests/Feature/Reviews`
- Cross-module smoke test: `php artisan test tests/Feature/StarterFlowTest.php`

## Changelog
| Date | Change | PR # | Author |
| --- | --- | --- | --- |
| | Starter code from instructor | — | Instructor |
| 2026-12-12 | Add review submission form and rating validation (`POST /products/{product}/reviews`) | — | @cedillajanine |
| 2026-12-12 | Enforce buyer-only and one-review-per-product guards | — | @cedillajanine |
| 2026-12-12 | Add query, creation, and moderation methods to `ReviewService` (Part of #32) | — | @francinekim2 |
| 2026-12-12 | Add admin review moderation list and hide/show toggle (`Closes #31`) | — | @Angel27-lab |
| 2026-12-12 | Move partial/controller queries to `ReviewService` and add integration matrix tests (`Closes #32`) | — | @francinekim2 |
