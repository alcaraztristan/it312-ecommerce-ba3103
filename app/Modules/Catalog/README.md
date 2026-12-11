# Product Catalog

> [!IMPORTANT]
> **BA 3103 · Group 2** owns this module.
> Your group also owns **Search & Filters** (`app/Modules/Search`).
> **Graded for your group:** Must 1–2 in this module and Must 1–2 in Search & Filters. Must 3–4 in both modules count as Stretch (bonus).

## Team — Group 2
| | |
| --- | --- |
| Group GitHub account | @SheenaLei |
| Members | 3 (names are in the class tracker) |

## Scope
Categories, product listing, product detail page, and admin product management with main-image and gallery uploads. Owner of the `products`, `categories`, and `product_images` tables.

## Progress
**Difficulty:** Medium–easy · starter about 25% done

> [!NOTE]
> **Already done in the starter: do not rebuild these.** Read this code first; your work builds on it.
>
> - [x] `Category` and `Product` models, core tables
> - [x] Product listing with pagination and product detail page
> - [x] `CatalogService::getProduct()` and `isAvailable()`

**Your work: Must items (graded)**
- [x] 1. Category page (`/categories/{slug}`) and working links in the sidebar
- [x] 2. Admin product list, create, edit, deactivate (`/admin/products`) with validation (price > 0, unique slug from name)
- [x] 3. Product image upload to `storage/app/public/products`; update `Product::imageUrl()`
- [x] 4. Admin category create, edit, delete + feature tests for the admin pages

**Your work: Stretch items (bonus, after all Musts)**
- [x] Multiple images per product
- [x] "Related products" on the product page

## Interface provided — `App\Contracts\CatalogServiceInterface`
| Method | Parameters | Returns | Status |
| --- | --- | --- | --- |
| `getProduct` | `int $id` | `?Product` (active only) | Done |
| `isAvailable` | `int $productId, int $qty` | `bool` | Done |

## Events
- Fires: none
- Listens to: none

## Dependencies used
| Module | Interface / method | Why |
| --- | --- | --- |
| Users team | `admin` middleware | Protect admin pages |
| Cart team | route `cart.add` | Add to cart button on the product page |
| Reviews team | view `reviews::partials.product-reviews` | Reviews section on the product page |

## Database
| Table | Columns | Migration file |
| --- | --- | --- |
| `categories` (core) | name, slug, parent_id | `database/migrations/2026_01_01_000100_create_catalog_tables.php` |
| `products` (core) | category_id, name, slug, description, price, stock, image, is_active | same file |
| `product_images` | id, product_id (foreign key, cascade on delete), path, sort_order, timestamps | `app/Modules/Catalog/database/migrations/2026_12_10_134616_create_product_images_table.php` |

`stock` is changed only by Inventory team. The admin form may set the starting stock when a product is created.

## Routes
| Method | URI | Controller@action | Middleware |
| --- | --- | --- | --- |
| GET | `/products` | `ProductController@index` | — |
| GET | `/products/{product:slug}` | `ProductController@show` | — |
| GET | `/admin/categories` | `AdminCategoryController@index` | auth, admin |
| GET | `/admin/categories/create` | `AdminCategoryController@create` | auth, admin |
| POST | `/admin/categories` | `AdminCategoryController@store` | auth, admin |
| GET | `/admin/categories/{category}/edit` | `AdminCategoryController@edit` | auth, admin |
| PUT/PATCH | `/admin/categories/{category}` | `AdminCategoryController@update` | auth, admin |
| DELETE | `/admin/categories/{category}` | `AdminCategoryController@destroy` | auth, admin |
| GET | `/categories/{category:slug}` | `ProductController@category` | — |
| GET | `/admin/products` | `AdminProductController@index` | auth, admin |
| GET | `/admin/products/create` | `AdminProductController@create` | auth, admin |
| POST | `/admin/products` | `AdminProductController@store` | auth, admin |
| GET | `/admin/products/{product}/edit` | `AdminProductController@edit` | auth, admin |
| PUT/PATCH | `/admin/products/{product}` | `AdminProductController@update` | auth, admin |
| DELETE | `/admin/products/{product}` | `AdminProductController@destroy` (deactivate) | auth, admin |

## Setup and testing
- Seeded data: 4 categories, 12 products
- Manual test: open `/products`, open a product, check price and stock
- Related products manual test: open `/products/abaca-placemat-set` and scroll below Reviews. Verify that Banig Table Runner and Rattan Fruit Basket appear and their cards open the matching product pages.
- Related products behavior: up to 4 active products from the same category, excluding the current product, ordered newest first with descending ID for ties. The section is hidden when no matches exist. No new routes or tables are required.
- Automated tests: `php artisan test tests/Feature/Catalog/RelatedProductsTest.php` (5 passed, 23 assertions).
- Historical related-products suite before integration: `php artisan test` (67 passed, 1 intentionally skipped integration test, 2026-12-10).
- Admin category manual test: log in as `admin@shop.test`, open `/admin/categories`, create a category with an optional parent, edit its name/parent, and delete it when it has no products.
- Validation: name required (maximum 200 characters); parent must exist and cannot be the category itself or a descendant. Slugs are generated from names, with numeric suffixes for duplicates; renaming updates the slug.
- Deletion is blocked for categories with any products, including inactive ones. Deleting an empty parent preserves its children as top-level categories, using the existing foreign key behavior.
- Guests are redirected to login; customers receive 403. Forms preserve valid input after validation errors. The category list is paginated at 12 rows.
- Automated tests: `php artisan test tests/Feature/Catalog/AdminCategoryTest.php` (10 passed, 94 assertions).
- Historical admin-category suite before integration: `php artisan test` (72 passed, 1 intentionally skipped integration test, 2026-12-10).
- Category page manual test: click a category in the product sidebar; verify the category heading and matching products. An unknown category slug returns 404.
- Automated tests: `php artisan test tests/Feature/Catalog/CategoryPageTest.php` (5 tests: sidebar slug links, category heading and active-product isolation, pagination, empty category, unknown slug).
- Historical category-page suite before integration: `php artisan test` (67 passed, 1 intentionally skipped integration test on 2026-12-10).
- Admin products: log in as `admin@shop.test`, open `/admin/products`, create a product, edit its price, deactivate it, and verify its public detail page returns 404. Reactivate it through Edit.
- Validation: existing category required; name required (maximum 200 characters); price greater than zero with at most 2 decimal places; starting stock a non-negative integer on creation. Slugs are generated from names with numeric suffixes for duplicates and updated when a product is renamed.
- The admin list includes active and inactive products, paginated at 12 rows. Deactivation preserves the product record. Edit never changes existing stock; Inventory owns subsequent stock changes.
- All admin product routes require authentication and the admin role. Customers receive 403; guests are redirected to login. Forms retain valid values after validation errors.
- Automated tests: `php artisan test tests/Feature/Catalog/AdminProductTest.php` (11 passed, 134 assertions).
- Image uploads: run `php artisan storage:link` once to expose public uploads. Admin Create and Edit forms accept an optional JPG/JPEG or PNG image up to 2 MB, stored with a generated filename in `storage/app/public/products`. Forms use multipart encoding.
- Image display: `Product::imageUrl()` resolves stored paths through `/storage/`, preserves existing HTTP/HTTPS image URLs, and returns a placeholder when no image is set. Edit shows a current-image preview.
- Replacement: leaving the upload blank preserves the existing image. A replaced upload is deleted only after the new record is saved; a failed database save removes the newly uploaded file. Invalid input leaves the current file untouched.
- Upload manual test: log in as admin, edit a product, select a JPG/PNG within 2 MB, save, then verify the image on Edit and the public product page. Try an oversized or unsupported file and check the validation message.
- Image tests: `php artisan test tests/Feature/Catalog/ProductImageUploadTest.php` (10 passed, 80 assertions; fake public storage and in-memory database).
- Gallery setup: run `php artisan migrate` to create `product_images`. This branch builds on image upload PR #59 and admin product management PR #57; merge those dependencies first.
- Gallery uploads: Create and Edit accept optional `gallery_images[]`, up to 10 additional JPG/JPEG or PNG files per submission, at most 2 MB per file. Hold Ctrl in the file picker to select multiple files. After validation errors, select files again.
- Gallery storage and ordering: `Product::images()` returns `ProductImage` records ordered by `sort_order`, then ID. Paths point to generated filenames in public `products/` storage. `ProductImage::imageUrl()` resolves each path through `/storage/`. Existing gallery images are kept on Edit; new images are appended in selection order.
- Gallery display: Edit previews existing images. The public product page shows a "More product images" section only when gallery images exist; each image links to its full-size file. The main image remains separate.
- Gallery save failures: product and gallery database changes use one transaction. If saving fails, new files are removed and existing images remain. Invalid files reject the request before any uploads are saved.
- Gallery manual test: create or edit a product with two additional JPG/PNG files, save, and check both Edit previews and the public gallery. Add another image and verify it follows the existing images. Save without files and verify existing images remain. Try an unsupported file, a file over 2 MB, or more than 10 files and check validation.
- Gallery tests: `php artisan test tests/Feature/Catalog/MultipleProductImagesTest.php` (10 passed, 101 assertions; includes uploads, limits, append order, retained images, access restrictions, public display, validation messages, and transaction rollback).
- Historical gallery suite before integration: `php artisan test` (93 passed, 1 skipped integration test, 550 assertions, 2026-12-10).
- Historical image-upload suite before integration: `php artisan test` (83 passed, 1 intentionally skipped integration test, 2026-12-10).
- Historical admin-product suite before integration: `php artisan test` (73 passed, 1 intentionally skipped integration test, 2026-12-10).

## Changelog
| Date | Change | PR # | Author |
| --- | --- | --- | --- |
| | Starter code from instructor | — | Instructor |
| 2026-12-10 | Add multiple product images: ordered gallery table and models, validated Create/Edit uploads, previews, public gallery, transactional cleanup, and 10 feature tests; depends on PR #59 (which depends on #57) | #61 | JOHN MARIE GOMEZ (@24-77400-design) |
| 2026-12-10 | Implement Must 3: optional validated JPG/PNG uploads up to 2 MB, public-storage image URLs, create/edit inputs and preview, replacement cleanup, and 10 upload tests; builds on admin product management in PR #57 | #59 | JOHN MARIE GOMEZ (@24-77400-design) |
| 2026-12-10 | Add Related products bonus: up to 4 active same-category products with linked cards, current product exclusion, empty-section handling, and 5 feature tests | #55 | @SheenaLei |
| 2026-12-10 | Implement Must 4: protected admin category list/create/edit/delete, parent validation and cycle prevention, unique generated slugs, product deletion protection, and 10 feature tests | #53 | @SheenaLei |
| 2026-12-10 | Implement Must 1: category route and page with active products, pagination, sidebar links and selected category heading; add 5 feature tests | #48 | @SheenaLei |
| 2026-12-10 | Implement Must 2: protected admin product list/create/edit/deactivate, validation, unique generated slugs, starting-stock-only creation, retained forms, pagination, and 11 feature tests | #57 | JOHN MARIE GOMEZ (@24-77400-design) |