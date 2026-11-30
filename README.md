# Cabinet

A PHP/MySQL vending machine with inventory management, purchases, receipts, and role-based access. Customers use a vending-machine interface; administrators use a separate inventory panel. Purchases are simulated.

[Live preview](https://cabinet.jojojackson.online) · [Latest release](https://github.com/withzeus/cabinet/releases/latest) · [Deployment workflow](https://github.com/withzeus/cabinet/actions/workflows/deploy.yml)

Technical sections follow the assignment task numbers. The hosted application runs on Ubuntu with Nginx, PHP 8.4 FPM, and MySQL 8.4.

## Stack and structure

64-bit PHP 8.3+, PDO MySQL, MySQL 8.4, and Composer PSR-4 autoloading. PHP templates, CSS, and vanilla JavaScript provide the frontend. No application framework or frontend build step is required.

| Location                                     | Responsibility                                                                             |
| -------------------------------------------- | ------------------------------------------------------------------------------------------ |
| [`public/`](public/)                         | Front controller, Apache routing, styles, scripts, and local fonts. The web document root. |
| [`src/Controllers/`](src/Controllers/)       | HTTP actions and responses.                                                                |
| [`src/Services/`](src/Services/)             | Authentication and purchase rules.                                                         |
| [`src/Repositories/`](src/Repositories/)     | Prepared SQL queries and persistence.                                                      |
| [`src/Http/`](src/Http/)                     | Requests, responses, route attributes, and access checks.                                  |
| [`src/Domain/`](src/Domain/)                 | Validation, exact money calculations, slugs, and receipt UUIDs.                            |
| [`views/`](views/)                           | Customer screens and admin forms.                                                          |
| [`database/schema.sql`](database/schema.sql) | Tables, relationships, indexes, and constraints.                                           |

## Task 1: Database design

InnoDB tables use a `utf8mb4` connection. Each transaction belongs to one user and one product; either can have many transactions.

| Table          | Key fields                                                                                                                                                                  |
| -------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `products`     | Integer `id`, `name`, unique `slug`, `price DECIMAL(12,3)`, integer `quantity_available`, `active`, and timestamps.                                                         |
| `users`        | Integer `id`, `name`, unique `email`, `password_hash`, `role` (`Admin` or `User`), `active`, and creation time.                                                             |
| `transactions` | Internal integer `id`, unique public UUID, user/product foreign keys, product-name snapshot, quantity, unit price, total, request key, maintenance note, and creation time. |

Two supporting tables store hashed API tokens with expiration times and failed login attempts.

Prices retain three decimal places to support the brief's **Coke $3.990, Pepsi $6.885, and Water $0.500**. Transaction totals use `DECIMAL(16,3)`. Database checks enforce positive prices and purchase quantities, and non-negative stock.

Foreign keys use `ON DELETE RESTRICT`. Product-name and price snapshots preserve receipts after catalog edits. A unique `(user_id, request_key)` constraint prevents duplicate purchases.

## Task 2: PDO and CRUD

[`Connection`](src/Database/Connection.php) configures PDO with native prepared statements, exceptions, associative results, and a UTC database session. Values use bound parameters; sortable columns are allowlisted.

The three repositories provide create, read, update, and delete operations:

- **Products:** create, list, find, update, and archive.
- **Users:** create, find, update identity/role, and deactivate.
- **Transactions:** create, find, list by owner, update a maintenance note, and delete at repository level.

Products and users use soft deletion. Transaction updates cannot rewrite purchased items, prices, or totals. Transaction deletion and user management are not exposed as public application endpoints.

## Tasks 3-4: Authentication and authorization

[`AuthService`](src/Services/AuthService.php) verifies passwords using `password_verify()`; account creation uses `password_hash()`. Browser authentication uses PHP sessions, with session ID and CSRF token rotation after login.

| Access | Allowed actions                                                                                  |
| ------ | ------------------------------------------------------------------------------------------------ |
| Public | Read product data and submit login credentials. The customer interface opens with a login modal. |
| User   | Purchase drinks and read their own receipt history.                                              |
| Admin  | User actions plus product creation, editing, and removal.                                        |

The router authorizes requests before invoking protected actions. Each request refreshes account status and role. Browser mutations require CSRF tokens; session cookies use HttpOnly, SameSite=Lax, and configurable Secure flags.

Receipt lookups require the UUID and owner's ID; other accounts, including Admins, receive `404`. Login throttling blocks further attempts after ten failures per IP within fifteen minutes.

## Tasks 5-6: Product controller and purchases

[`ProductsController`](src/Controllers/ProductsController.php) handles product listing, detail, creation, editing, removal, and purchasing. Browser and API purchases share [`PurchaseService`](src/Services/PurchaseService.php).

A purchase:

1. Validates quantity and the request key, then checks for an existing matching purchase.
2. Starts a database transaction and locks the product row with `SELECT ... FOR UPDATE`.
3. Rechecks the request key and available stock.
4. Calculates the total from the stored price, reduces stock, and inserts the receipt.
5. Commits both changes, or rolls both back on failure.

Integer thousandths of a dollar avoid floating-point rounding: two Pepsis cost exactly **$13.770**. The browser uses `BigInt`; the server independently calculates the final amount.

Matching retries return the original receipt; conflicting reuse of a key returns `409`. Row locking prevents two customers from buying the same last unit.

## Tasks 7-9: Views, listing, and purchase input

A PHP-rendered shell provides SPA interactions for login, browsing, purchases, receipts, and logout. Fetch requests update the screen; the History API preserves product and receipt URLs.

- **Catalog:** three drinks per page, search, and sorting by name, price, or stock. Admin/API listings also support ascending and descending order.
- **Purchase screen:** product name, stock, quantity controls, exact total, and a dispense action. Sold-out products and duplicate submissions are disabled in the interface.
- **Receipts:** purchase confirmation and paginated history open in modals. Background scrolling is locked while a modal is open.
- **Admin panel:** `/admin/products` has separate list, create, edit, and removal-confirmation views. Server-side authorization protects every management action.

Layouts adapt to mobile screens. Fonts are hosted locally. Product illustrations are CSS artwork; image uploads and customer registration are not implemented.

## Tasks 10-11: Routing and public identifiers

[`Route`](src/Http/Route.php) attributes declare paths, methods, and access levels. [`Router`](src/Http/Router.php) registers them through reflection, resolves route parameters, and applies authorization and CSRF checks.

```php
#[Route('/products/{slug}/purchase', 'POST', 'User')]
public function purchaseBySlug(Request $request, string $slug): Response
```

Customer product URLs use stored slugs, such as `/products/pepsi`. Renaming a product preserves its slug; duplicate names receive suffixes. Legacy numeric product links redirect to the canonical slug.

Receipts use random UUID v4 identifiers in browser URLs and API responses. Numeric receipt routes return `404`. UUIDs complement ownership checks; they do not grant access by themselves.

## Tasks 12-13: Validation

[`ProductValidator`](src/Domain/ProductValidator.php) validates required fields before persistence. PHP rejects invalid data even when browser validation is bypassed.

| Field              | Accepted value                                               |
| ------------------ | ------------------------------------------------------------ |
| Name               | Trimmed, non-empty string, up to 100 characters.             |
| Price              | `0.001` to `999999.999`, with at most three decimal places.  |
| Available quantity | Whole number from `0` to `1,000,000`.                        |
| Purchase quantity  | Whole number from `1` to `10,000`, subject to current stock. |

HTML input constraints and JavaScript provide immediate feedback. Admin forms retain submitted values and show field errors. Purchase failures appear in the machine interface. API validation failures return `422` with an error message and applicable field details.

## Tasks 14-15: Tests and dependency injection

Constructor injection supplies `ProductsController` with product and purchase contracts, a validator, and a view. PHPUnit mocks and stubs isolate controller actions from external dependencies.

**Recorded local verification: 50 tests, 154 assertions, all passing.** Coverage includes:

- Controller validation, product lookup, partial updates, purchase delegation, and redirects.
- Role enforcement, CSRF checks, and receipt ownership.
- Exact totals, safe retries, insufficient stock, and transaction rollback.
- Concurrent purchases for the last unit, token expiration/revocation, and stable public identifiers.

Separate browser checks passed for SPA navigation, modal login, purchases, receipts, mobile layouts, local fonts, scroll locking, and the admin workspace.

Test suites and tooling are retained locally and intentionally excluded from this source-only repository. There is no test command in the published Composer manifest.

## Tasks 16-17: REST API and token authentication

The API uses JSON under `/api/v1`. Authenticate with an email and password at `POST /api/v1/auth/token`, then send `Authorization: Bearer <token>` on protected requests.

Random 256-bit opaque tokens are stored as SHA-256 hashes, expire after one hour, and can be revoked. This satisfies token-based authentication without JWT, which the brief lists as an example. API authentication does not use browser cookies.

| Method         | Endpoint                         | Access                                    |
| -------------- | -------------------------------- | ----------------------------------------- |
| `POST`         | `/api/v1/auth/token`             | Credentials required                      |
| `DELETE`       | `/api/v1/auth/token`             | Authenticated; revokes the supplied token |
| `GET`          | `/api/v1/products`               | Public                                    |
| `GET`          | `/api/v1/products/{id}`          | Public                                    |
| `POST`         | `/api/v1/products`               | Admin                                     |
| `PUT`, `PATCH` | `/api/v1/products/{id}`          | Admin                                     |
| `DELETE`       | `/api/v1/products/{id}`          | Admin; archives the product               |
| `POST`         | `/api/v1/products/{id}/purchase` | Authenticated                             |
| `GET`          | `/api/v1/purchases`              | Authenticated; own history                |
| `GET`          | `/api/v1/purchases/{uuid}`       | Receipt owner                             |

Product listings accept `q`, `page`, `per_page` (1-48), `sort` (`name`, `price`, `quantity_available`, or `id`), and `direction` (`asc` or `desc`). Purchase history uses twenty records per page.

```http
POST /api/v1/products/2/purchase
Content-Type: application/json
Authorization: Bearer <token>
Idempotency-Key: purchase-request-0001

{"quantity": 2}
```

Use product IDs from the listing. Supply a new 16-64 character request key per purchase; reuse it for retries. Keys accept letters, digits, hyphens, and underscores. New purchases return `201`, replays `200`. JSON prices and totals are decimal strings.

Missing authentication returns `401`, insufficient permissions `403`, unavailable resources `404`, stock/key conflicts `409`, and invalid input `422`. Configure exact frontend origins through `API_ALLOWED_ORIGINS` for cross-origin clients; preflight requests are supported.

## Running the published source

1. Install 64-bit PHP 8.3+ with PDO MySQL and mbstring, Composer, and MySQL 8.4. Run `composer install` in the repository root.
2. Create an empty MySQL database using `utf8mb4` and import [`database/schema.sql`](database/schema.sql).
3. Copy [`.env.example`](.env.example) to `.env`. Set the database credentials and `APP_URL`. For local HTTP, set `SESSION_SECURE=false`; use `true` with HTTPS.
4. Serve `public/` as the document root. Apache requires `mod_rewrite` and permission to use the supplied `.htaccess`. Other servers must route non-file requests to `public/index.php`.
5. Allow PHP to write `storage/`; the application creates its runtime and session directories. Provision initial accounts through the [`UserRepository`](src/Repositories/UserRepository.php) `create` method, which hashes passwords. Add inventory through the Admin panel.

## Deployment

The preview runs on Ubuntu with Nginx, PHP 8.4 FPM, and MySQL 8.4. The [`GitHub Actions workflow`](.github/workflows/deploy.yml) checks PHP syntax, Composer requirements, schema import, the catalog response, and authentication before packaging a release. Pull requests run checks; pushes to `main` can deploy over SSH.

Deployment switches `/var/www/cabinet/current` to a new release directory. The [release script](deploy/release.sh) verifies its checksum and PHP requirements, checks the local HTTPS endpoint, and restores the previous release if that check fails. Shared configuration and session storage persist between releases. Schema changes require a separate database update.

Configure a GitHub environment named `production` with variables `DEPLOY_HOST` and `DEPLOY_USER`, and secrets `DEPLOY_SSH_KEY` and `DEPLOY_KNOWN_HOSTS`. The SSH account needs write access to `/var/www/cabinet` and its `releases/` and `incoming/` directories; deployment requires no sudo access. Set the repository variable `DEPLOY_ENABLED` to `true` after the SSH account and host key are configured.
