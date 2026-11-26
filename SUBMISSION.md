# Assessment submission — Grip & Stance

Grip & Stance is a fictional performance-wear shop with a guest storefront and
a demo admin dashboard. This document is the short explanation requested by
assessment section 18: the system flow, the data model, known issues,
unfinished requirements, and the AI/tool disclosure. The run instructions,
environment variables, routes, and demo credentials are in
[README.md](./README.md).

## System flow

Both the storefront and the admin dashboard use the same typed server-function
surface and the same PostgreSQL database. The client imports functions marked
`"use server"`; the build replaces those imports with proxies that POST to a
generated endpoint. Prisma is only used on the server.

```text
Browser (Solid 2 page)
  │  import { listProducts, checkout, ... } from "src/server/shop/functions"
  │  generated POST /_server/data/<function-name>-<build-hash>
  ▼
src/server/shop/functions.ts
  │  typed boundary; serializable admin result arms
  ▼
src/server/shop/service.ts
  │  requireAdmin(), Zod parsing, business rules, transactions, stock/order logic
  ▼
Prisma 7 (@prisma/adapter-pg)  ──►  PostgreSQL 17
```

### Customer path

1. **Browse.** `/` shows the store introduction, categories, and featured
   products. `/shop` calls `listProducts({ search, category, sort })`.
   Validation uses the shared Zod schemas in `src/lib/shop/contract.ts`; Prisma
   queries only active products, with case-insensitive name search, category
   filtering, and price sorting combined in one query.
2. **Product detail.** `/shop/[slug]` calls `getProductBySlug`. Inactive,
   unknown, and malformed slugs return no product. Related items are active,
   in-stock products in the same category, excluding the current product; the
   UI shows up to two.
3. **Add to bag.** `addToCart` stores product IDs, quantities, and an add-time
   price hint in the signed session cookie. Duplicate products merge into one
   line, quantity must be a positive integer and cannot exceed current stock,
   and all displayed totals are recomputed from current database prices.
4. **Bag.** `/bag` uses `getCart`, `updateCartQuantity`, and `removeFromCart`.
   The returned cart view reports missing, inactive, out-of-stock,
   insufficient-stock, and price-change issues. `syncCartPrices` is the
   explicit review-and-accept action after a price change.
5. **Checkout.** `/checkout` validates the form for UX, then `checkout` parses
   the same rules again on the server. It pre-checks availability and prices,
   then runs a Serializable transaction that re-reads the products, decrements
   stock atomically with `stock >= quantity` in the update predicate, allocates
   a unique `GS-YYYY-NNNN` order number under a PostgreSQL advisory lock,
   snapshots the item name and unit price, and creates the order and its items
   together. The cart is cleared only after commit, so a failure keeps it.
   A client-generated idempotency key makes a retry return the existing order
   instead of decrementing stock twice.
6. **Confirmation.** `/order/[orderNumber]` calls `getOrderByNumber`. It returns
   an order only when the signed session's `lastOrder` number and normalized
   email both match, so a sequential order number cannot expose another
   customer's details. The confirmation shows the saved status (initially
   `Pending`), customer details, payment method, items, and total.

### Admin path

1. **Login.** `/admin/login` calls `adminLogin`. The server compares the
   submitted email and password with the configured demo credentials, using
   scrypt when `ADMIN_DEMO_PASSWORD_HASH` is set and a constant-time comparison
   for the plaintext demo password otherwise. Success writes a signed,
   `httpOnly`, `sameSite=Lax` cookie containing the demo identity. The login
   lockout is in-memory and per process. Unauthenticated admin routes redirect
   to `/admin/login`, and every admin data function independently calls
   `requireAdmin()`.
2. **Overview.** `/admin` calls `getAdminOverview`, which authorizes first and
   then reads total products (including inactive), total orders (including
   cancelled), pending and completed counts, unique normalized customer emails,
   completed-only sales, and recent orders.
3. **Products and categories.** Admin product functions provide search,
   category/status filters, pagination, create/edit, activate/deactivate, and
   delete. Hard deletion is blocked when order items reference the product; the
   result offers the set-inactive alternative. Category names are unique
   ignoring case, and a category with products cannot be deleted.
4. **Orders.** `listAdminOrders` and `getAdminOrder` read the saved order and
   item snapshots. `updateOrderStatus` and `cancelOrder` enforce the single
   forward chain `Pending → Confirmed → Preparing → Shipped → Completed`.
   Cancellation is allowed only from `Pending` or `Confirmed`. The current
   status is part of the update `WHERE`, so a concurrent operator cannot apply
   the same move twice, and cancellation restores stock exactly once.
5. **Customers.** `listAdminCustomers` derives the read-only customer summary
   from orders by normalized email. The latest submitted name/contact wins;
   order count includes every status; the completed total counts `Completed`
   orders only.

### Where each responsibility sits

| Responsibility | Location |
| --- | --- |
| Page state and user interaction | `src/routes/(gui)/`, `src/components/` |
| Shared types, Zod schemas, validation copy | `src/lib/shop/contract.ts` |
| Server-function boundary and admin result arms | `src/server/shop/functions.ts` |
| Authorization, demo login, signed cookie | `src/server/shop/admin-auth.ts`, `src/server/session.ts` |
| Prisma queries, transactions, stock/order rules | `src/server/shop/service.ts` |
| Cart merge/quantity/price-change rules | `src/server/shop/cart.ts`, `cart-session.ts` |
| Database integrity | `prisma/schema.prisma`, the committed migration's unique indexes, foreign keys, and CHECK constraints |

## Data model

The schema is deliberately small: categories, products, orders, and order
items. There is no `Customer` table; the admin customer list is derived from
orders.

| Model | Key fields | Constraints and behaviour |
| --- | --- | --- |
| `Category` | `id`, `name`, `nameNormalized`, `slug`, timestamps | `nameNormalized` is a unique lowercased/trimmed name and is checked against `lower(btrim(name))`; `slug` is unique. Products reference the category with `onDelete: Restrict`. |
| `Product` | `id`, `name`, `slug`, `sku`, `description`, `care`, `variant`, `image`, `priceCents`, `stock`, `active`, `categoryId`, timestamps | `slug` and `sku` are unique. CHECKs enforce `priceCents > 0` and `stock >= 0`. Availability is derived from `active && stock > 0`, never stored. |
| `Order` | `id`, `orderNumber`, `idempotencyKey`, customer name/email/`emailNormalized`/contact/address, `paymentMethod`, `notes`, `status`, `subtotalCents`, `totalCents`, status timestamps, timestamps | `orderNumber` is unique; `idempotencyKey` is nullable and unique. `status` defaults to `Pending`. `emailNormalized` is checked against the lowercased email; `totalCents >= subtotalCents`. |
| `OrderItem` | `id`, `orderId`, `productId`, `snapshotName`, `snapshotPriceCents`, `quantity`, `lineTotalCents`, `createdAt` | `orderId` and `productId` use `onDelete: Restrict`; `productId` is nullable. CHECKs enforce `quantity > 0`, `snapshotPriceCents > 0`, and `lineTotalCents = snapshotPriceCents * quantity`. |

Key points:

- **Money.** All money is integer centavos in PostgreSQL and in the wire types.
  Subtotal equals total: there is no shipping fee, tax, voucher, or service
  charge.
- **Snapshots.** `OrderItem.snapshotName` and `snapshotPriceCents` are written
  at checkout. Editing a product later does not change an existing order.
- **Order numbers.** `GS-YYYY-NNNN`, allocated inside the checkout transaction
  under a PostgreSQL advisory lock. The year is the UTC year.
- **Statuses.** The `OrderStatus` enum is `Pending`, `Confirmed`, `Preparing`,
  `Shipped`, `Completed`, `Cancelled`. Only one forward step is allowed;
  `Cancelled` is allowed from `Pending` or `Confirmed`; `Completed` and
  `Cancelled` are final.
- **Cancellation stock restore.** The status update is conditional on the
  current status. If it wins, the order's item quantities are added back to
  product stock in the same transaction. A repeat cancellation fails the
  transition, so stock is restored at most once.
- **Payments.** The `PaymentMethod` enum is `COD`, `Ewallet`, `BankTransfer`;
  the wire values are `cod`, `ewallet`, and `bank-transfer`.
- **Deletion.** Foreign keys use `onDelete: Restrict`, so categories with
  products and products referenced by order items cannot be hard-deleted. Order
  history is preserved.

## Known issues

Only limitations confirmed in the repository are listed. Test outcomes are
tracked in [TEST-LOG.md](./TEST-LOG.md); this document does not assert them.

- **Simulated admin authentication.** One operator is configured from
  environment variables. There is no user table, roles, account recovery, MFA,
  or production session hardening. The cookie is signed (tamper-evident) but
  not encrypted, and the login lockout is in-memory and per process. It
  provides no production security.
- **No real payment processing.** Cash on delivery, E-wallet, and bank transfer
  are recorded choices only. There is no gateway, QR payment, capture, refund,
  or settlement integration.
- **No email or SMS delivery.** Confirmation is on screen; the application does
  not send messages.
- **No image uploads.** Product images are URL/path strings. Seed products point
  at repository garment SVGs; admin-created products can use an `https://` URL
  or a single-leading-slash public path. There is no file storage.
- **Cookie-based cart.** The bag lives in a signed browser cookie, not in the
  database. It is per browser, lost if cookies are cleared, capped at 40
  distinct lines, and not shared across devices.
- **Session-scoped order confirmation.** The confirmation URL works only in the
  browser that placed the order. Sharing it elsewhere shows the
  "Order not available" state by design.
- **Derived customer list at demo scale.** `listAdminCustomers` reads up to
  10,000 recent orders and groups them in application code. There is no
  dedicated customer table or indexed customer query.
- **Database-backed tests are opt-in.** The PostgreSQL integration test and the
  customer/admin E2E specs skip unless `RUN_DB_TESTS=1` is set. The integration
  suite also needs `DATABASE_URL` set; it does not check the database name, so
  use a separate test database and never run it against the demo or any shared
  database. Admin E2E also needs exported `ADMIN_DEMO_EMAIL` and
  `ADMIN_DEMO_PASSWORD`. The section 17 acceptance spec additionally needs
  `RUN_ACCEPTANCE=1`, `DATABASE_URL`, and the demo credentials, and it mutates
  the seeded database. A default unit-test run does not exercise PostgreSQL.
- **No hosted deployment.** No live customer or admin URL is claimed here. The
  Netlify config exists, but its current build command does not run database
  migrations, so a deployment would need an explicit `db:deploy` step. See the
  README deployment notes.

## Unfinished requirements

No required customer or admin flow is listed as unfinished. The remaining
items are evidence or hosting deliverables:

- **Demo video is intentionally omitted.** The author chose not to record the
  3–5 minute video requested by assessment section 18. It is an evidence gap,
  not an unimplemented application feature, and the submission does not claim a
  video.
- **Screenshots and test log are separate deliverables.** Screenshots belong
  under `docs/screenshots/`; the test log is [TEST-LOG.md](./TEST-LOG.md). This
  document does not embed or replace either one.
- **Hosting is not provided.** Assessment section 18 allows a local demo when
  hosting is unavailable. No live customer/admin link is included, and the demo
  admin is not safe to expose publicly with simulated authentication.

**Scope note:** related products are capped at two. The brief says "up to
three"; two is within that maximum, so this is recorded as a deliberate
narrower presentation rather than an unfinished required flow. The
related-products section is omitted when none exist.

### Not required by the assessment

The following are intentionally out of scope or optional, not unfinished:

- customer accounts (checkout is guest-based);
- wishlist, loyalty, or recommendation features;
- image uploads (the brief allows an image URL or bundled reference);
- real payment processing, refunds, shipping integrations, or tax rules;
- a separate native mobile app;
- charts, CSV export, dark mode, or other optional extras.

## AI tools and templates

This project was built with AI assistance. Coding work was done with **OpenCode**
coding agents, and visual design work was done in **FigCraft**. The author
reviewed the result and is responsible for the submitted code and explanation.
The current agent model is **DeepSeek V4.1 Flash**. Earlier sessions may have
used other models; the repository does not record a per-file model history.

No third-party application template or tutorial project was used as the starting
point. The project uses the open-source libraries listed in `package.json`; the
Grip & Stance design tokens and components are the project's own design assets,
not a purchased UI template.

### Confirm before sending

- **Repository URL and access.** The Git remote in this checkout is
  <https://github.com/pewpil/grip-and-stance>. Confirm that this is the intended
  submission repository and that the reviewer account can access it (a private
  repository needs explicit reviewer access).
- **AI attribution.** Only the current agent model is confirmed. The repository
  does not contain a complete model/session history, so do not attribute earlier
  work to a specific model without checking your records.
- **Evidence files.** `TEST-LOG.md` and `docs/screenshots/` are produced
  separately. Confirm they are present and final before sending. This document
  makes no claim about their contents or results.
- **Template/tutorial provenance.** The repository can show its dependencies and
  history, but it cannot prove a negative. The statement that no third-party
  application template or tutorial project was used is the author's
  attestation; confirm it before sending.
- **Live links and video.** No hosted URL and no video URL are included. Add
  them only if they actually exist.

## Submission checklist

| Item | Status | Reference |
| --- | --- | --- |
| Repository | GitHub remote configured; confirm reviewer access | <https://github.com/pewpil/grip-and-stance> |
| README | Included | [README.md](./README.md) |
| Test log | Separate deliverable; confirm it is final | [TEST-LOG.md](./TEST-LOG.md) |
| Screenshots | Separate deliverable; desktop and mobile | `docs/screenshots/` |
| Explanation | This file | [SUBMISSION.md](./SUBMISSION.md) |
| Demo video | Intentionally omitted by the author | none |
| Live customer/admin links | Not provided; no hosted URL is claimed | none |
| Setup, seed, reset, and credentials | Documented | [README.md](./README.md) |
| AI/tool disclosure | Included above | this file |

Send the repository, evidence links, and access instructions with the
submission, following the deadline and subject line in the assessment email.
