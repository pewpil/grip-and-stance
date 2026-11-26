# Shop backend

Server-side customer and admin behaviour for Grip & Stance. The wired customer
storefront and admin dashboard both call these functions through the Solid
server-function transport. This backend is not a prototype adapter; the GUI
uses these functions directly. The local database is provisioned and the
committed migration and seed have been applied; a fresh environment still needs
`npm run db:deploy` and `npm run db:seed` before use.

## Modules

| File | Responsibility |
| --- | --- |
| `src/lib/shop/contract.ts` | Isomorphic types, Zod schemas, validation copy. Safe for client imports. |
| `src/lib/shop/order-status.ts` | Pure status table: next step, cancellation rules, final states. |
| `src/server/shop/functions.ts` | `"use server"` endpoint surface and typed admin wrappers. |
| `src/server/shop/service.ts` | Prisma reads/writes, transactions, authorization guards. |
| `src/server/shop/admin-auth.ts` | Demo login/logout, signed admin session, rate limit, `requireAdmin()`. |
| `src/server/shop/cart.ts` | Pure cart merge/sanitize/prune/view/diff rules. |
| `src/server/shop/cart-session.ts` | Cart and last-checkout order in the signed session cookie. |
| `src/server/shop/orders.ts` | Order numbers, snapshots, int4 guards, timeline, derived customers. |
| `src/server/shop/normalize.ts` | Email/category normalisation, slugs, SKUs, field errors. |
| `src/server/shop/payment.ts` | `cod` / `ewallet` / `bank-transfer` ↔ Prisma enum. |

`service.ts`, `admin-auth.ts`, and `functions.ts` must never be imported by
client code. Types come from `contract.ts`; the server functions are imported
as functions (the Solid compiler replaces the module with client proxies).

## Server-function contract

All functions are in `src/server/shop/functions.ts`, are async, and return
JSON-safe plain objects. Dates are ISO strings, money is integer centavos.

### Storefront

```ts
listProducts(input?: { search?: string; category?: string; sort?: 'featured' | 'price-asc' | 'price-desc' })
  : Promise<{ items: ProductView[]; total: number; categories: StorefrontCategory[] }>

getProductBySlug(slug: string): Promise<{ product: ProductView; related: ProductView[] } | null>

listStorefrontCategories(): Promise<StorefrontCategory[]>
```

- Active products only; an active out-of-stock product is returned with
  `stock: 0` and `available: false`.
- `search` is case-insensitive on the product name and combines with
  `category` (category slug) and `sort`.
- Related products: up to **2** available products (active and in stock) in the
  same category, current excluded.
- An inactive, unknown, or malformed slug returns `null`.

### Cart

```ts
getCart(): Promise<CartView>

addToCart(input: { productId: string; quantity?: number }): Promise<CartMutationResult>
updateCartQuantity(input: { productId: string; quantity: number }): Promise<CartMutationResult>
removeFromCart(input: { productId: string }): Promise<CartMutationResult>
clearCart(): Promise<CartMutationResult>
syncCartPrices(): Promise<CartView>
```

- The cart lives in the signed `session` cookie (`SESSION_SECRET`). It stores
  product ids, quantities, and the add-time price hint only. Totals always come
  from current database prices; see `CartView` for `subtotalCents`,
  `totalCents`, `itemCount`, `pieceCount`, `issues`, and `checkoutReady`.
- The cookie also carries the admin session and `lastOrder`; it never carries
  money totals, customer details, or secrets.
- Adding the same product merges quantities; there is never a duplicate line.
- Quantity is an integer in 1…999 and cannot exceed current stock.
- A cart is capped at **40 distinct lines**; a new line beyond that returns
  `code: 'cart-full'`. `getCart` prunes lines whose product no longer exists
  and writes the pruned cookie back.
- Failures return `{ ok: false, code, message, cart }` and leave the cart
  unchanged.
- `CartView.issues` reports `missing`, `inactive`, `out-of-stock`,
  `insufficient-stock`, and `price-change` with the affected product and
  before/after values.
- `syncCartPrices()` is the explicit "review and accept" action after a
  price-change response. Checkout never accepts a changed price implicitly.

### Checkout and tracking

```ts
checkout(input: CheckoutInput): Promise<CheckoutResult>
getOrderByNumber(orderNumber: string): Promise<OrderView | null>
```

`CheckoutResult` is one of:

- `{ ok: true, order: OrderView }`
- `{ ok: false, code: 'validation', message, fieldErrors }`
- `{ ok: false, code: 'empty-cart', message }`
- `{ ok: false, code: 'cart-changed', message, changes: CartIssue[], cart: CartView }`
- `{ ok: false, code: 'server-error', message }`

The order and its items are created in one Serializable transaction. Inside
it the service re-reads product activity, price, and stock, decrements each
line with `stock >= quantity` in the `WHERE`, allocates `GS-YYYY-NNNN` under a
Postgres advisory lock, snapshots name/price, and commits. The cart is cleared
only after commit, so every failure path keeps it. `P2034` is retried.

**Idempotency.** `CheckoutInput` accepts an optional UUID
`idempotencyKey`. `Order.idempotencyKey` is nullable and unique; a retry with
the same key returns the existing order (same key + same normalized email) and
does not decrement stock again. Because the first request may already have
cleared the cart, the key is resolved before the empty-cart check. Seed orders
use `null` keys.

If the unique violation is the **order-number** index (the `MAX` snapshot can
collide before the advisory lock), the keyed path retries the transaction; it
returns the existing order only when that keyed order actually exists. A
duplicate idempotency key without a readable order is retried a bounded number
of times before a generic failure.

**Order numbers** use the UTC year (`GS-2026-…`), not a Manila business
timezone. That is deterministic across servers; document it if the demo needs a
different cutover.

**Confirmation privacy.** Checkout returns the full `OrderView` for immediate
confirmation. A later page load calls `getOrderByNumber`, which reads the
signed session's `lastOrder = { orderNumber, emailNormalized }` (written only
after a successful checkout) and returns an order only when both the number
and normalized email match. Arbitrary sequential order numbers therefore
cannot expose another customer's name, email, address, or notes. There is no
customer account.

**Money range.** Prices are capped at 2,000,000 centavos and line totals /
order subtotals must stay within PostgreSQL `int4` (2,147,483,647). Checkout
returns `validation` with "This order total is too large." before insert when
a cart would overflow.

### Admin

```ts
adminLogin({ email, password }): Promise<AdminLoginResult>
adminLogout(): Promise<void>
getAdminSession(): Promise<AdminSession | null>

getAdminOverview(): Promise<AdminReadResult<AdminOverview>>
listAdminProducts(input?: AdminProductListInput): Promise<AdminReadResult<AdminProductListResult>>
getAdminProduct(id: string): Promise<AdminReadResult<AdminProductView | null>>
createProduct(input: AdminProductInput): Promise<AdminProductMutationResult>
updateProduct(id: string, input: AdminProductInput): Promise<AdminProductMutationResult>
setProductActive(id: string, active: boolean): Promise<AdminProductMutationResult>
deleteProduct(id: string): Promise<AdminProductDeleteResult>

listAdminCategories(): Promise<AdminReadResult<AdminCategoryView[]>>
createCategory(input: { name: string }): Promise<AdminCategoryMutationResult>
updateCategory(id: string, input: { name: string }): Promise<AdminCategoryMutationResult>
deleteCategory(id: string): Promise<AdminCategoryDeleteResult>

listAdminOrders(input?: AdminOrderListInput): Promise<AdminReadResult<Paginated<AdminOrderSummary>>>
getAdminOrder(id: string): Promise<AdminReadResult<AdminOrderDetail | null>>
updateOrderStatus({ orderId, status }): Promise<AdminOrderStatusResult>
cancelOrder(orderId: string): Promise<AdminOrderStatusResult>

listAdminCustomers(): Promise<AdminReadResult<AdminCustomerView[]>>
```

**Every admin read and mutation authorizes first.** The shared wrapper in
`functions.ts` catches `AdminUnauthorizedError` and input validation errors and
returns a serializable arm instead of throwing:

```ts
type AdminAccessFailure =
  | { ok: false; code: 'unauthorized'; message: string }
  | { ok: false; code: 'validation'; message: string; fieldErrors: FieldErrors };

type AdminReadResult<T> = { ok: true; data: T } | AdminAccessFailure;
```

Admin reads return `{ ok: true, data }` (with `data: null` for a missing
product/order) or the failure above. Mutations include the same
`unauthorized`/`validation` arms alongside their business failures. The admin
shell should still preload `getAdminSession()` and redirect to `/admin/login`
when it is null. `cancelOrder` authorizes before parsing its id.

- Overview: Total Products (all), Total Orders (all), Pending/Completed counts,
  Total Customers (unique normalized emails), Total Sales (Completed only).
- Products: search by name/SKU/slug, category, status (`all`, `active`,
  `inactive`, `out-of-stock`), pagination. The result also carries global
  `totals` (total/active/inactive/out-of-stock) for the page header. SKU is
  optional on create and is derived when omitted. The slug stays stable across
  renames. Hard delete is blocked when order items reference the product; the
  result carries `alternative: 'set-inactive'`.
- Categories: unique case-insensitively (`nameNormalized`); blank names are
  rejected. Hard delete is blocked while products are assigned, with the
  product count in the result.
- Orders: newest first; search by number/name/email; status filter. Only
  Pending → Confirmed → Preparing → Shipped → Completed and Cancelled from
  Pending/Confirmed are accepted. The status is part of the update `WHERE`, so
  concurrent operators cannot double-apply; cancellation restocks once. Order
  items are returned `createdAt asc, id asc` throughout.
- Customers are derived from orders by normalized email. The latest submitted
  name/contact wins, order count includes every status, and
  `completedTotalCents` counts Completed orders only. The demo implementation
  reads up to 10,000 recent orders; a `DISTINCT ON` query is the follow-up if
  the table grows.

## Validation

Schemas live in `src/lib/shop/contract.ts` and are applied again in the service
before every mutation:

- Checkout: trimmed name/address, email format, contact with at least 7 digits,
  one of the three payment methods, notes ≤ 500, optional UUID idempotency key.
- Product: required name/category/description; integer centavos `> 0` and
  `≤ 2,000,000`; stock whole ≥ 0; image is `https://`, a single-leading-slash
  path (not `//`), or `src/assets/…`; SKU uppercase letters/numbers/hyphens.
- Category: trimmed, non-blank, ≤ 60 characters.
- Cart: positive integer quantity; numeric filters and known sort values.
- Admin login: email format + non-empty password.
- Every admin id and order number is validated before a query; admin reads
  surface a malformed id as `validation`, not a thrown transport error.

## Images and payments

Seed `Product.image` values are repository references such as
`src/assets/garments/garment-tee.svg`. The wired customer and admin UI map
those references to imported asset URLs. Admin-created products may store an
`https://` URL or a single-leading-slash public path instead. The database
stores the reference string only.

Payment methods use the wire values `cod`, `ewallet`, and `bank-transfer`,
mapped to the Prisma enum `COD`, `Ewallet`, `BankTransfer` in
`src/server/shop/payment.ts`. The Prisma enum names are the database's
historical spelling; the mapping is the contract.

## Demo admin login (simulated)

Set these server-only variables in `.env` (see `.env.example`):

```bash
ADMIN_DEMO_EMAIL="admin@gripandstance.demo"
ADMIN_DEMO_PASSWORD="stance-demo-2026"
# or, preferred:
# ADMIN_DEMO_PASSWORD_HASH="scrypt:<saltHex>:<hashHex>"
```

Generate a hash with:

```bash
node -e "const {randomBytes,scryptSync}=require('node:crypto');const s=randomBytes(16);console.log('scrypt:'+s.toString('hex')+':'+scryptSync(process.argv[1],s,64).toString('hex'))" "your-password"
```

Login sets a signed, `httpOnly`, `sameSite=Lax` cookie containing only
`{ admin: { email, simulated: true } }` (plus the guest cart/last order when
present). `Secure` is set only when `NODE_ENV=production`; plain-HTTP LAN/device
testing therefore still carries the cookie. The cookie is tamper-evident, not
encrypted, and never contains the password. Changing `ADMIN_DEMO_EMAIL`
invalidates existing admin sessions. Eight failed attempts in fifteen minutes
lock the caller (per forwarded IP) out for five minutes; this is a per-process
demo guard, not a production auth system. The UI must label it as simulated.

## Database

```bash
npm run db:deploy   # apply the committed migration
npm run db:seed     # idempotent demo catalogue and six orders
npm run db:generate # regenerate the Prisma client
```

`postinstall` also runs `prisma generate`, so a fresh clone can typecheck and
test before the first dev/build. `prisma/README.md` has the full connection,
reset, and model notes. Never run `prisma migrate reset` without explicit
approval.

The initial migration includes `orders.idempotency_key` and its unique index;
it has been applied to the local database.

## Tests

```bash
npm test -- src/server/shop   # pure unit tests (no database)
```

Covered without a database: money formatting/parsing, checkout/product/
category/cart/login validation, email and slug normalization, payment mapping,
cart sanitize/merge/quantity/prune/40-line cap/view/total/change rules,
signed-cookie cart round-trip and admin preservation, order formatting,
snapshots and int4 guards, timeline, derived customers, status transitions, and
the demo-login rate limit.

`src/server/shop/service.integration.test.ts` is split into focused cases and
skipped unless a real test database is ready:

```bash
DATABASE_URL="postgresql://…/grip_and_stance_test" npm run db:deploy
DATABASE_URL="postgresql://…/grip_and_stance_test" npm run db:seed
RUN_DB_TESTS=1 DATABASE_URL="postgresql://…/grip_and_stance_test" npm test
```

It covers listing, checkout/stock/cart/snapshots, idempotent retry,
confirmation privacy, the transition chain, cancellation restock exactly once,
overview/customers, and snapshot survival after a product edit, and cleans up
after itself. It is gated by `RUN_DB_TESTS=1` and a set `DATABASE_URL` (the
file loads `.env` via `dotenv/config`), and it has been run successfully
against local Postgres. It does not check the database name, so point it at a
separate test database and never run it against the demo or any shared
database. Do not point it at production.

## Integration notes

- Import functions from `src/server/shop/functions.ts`; import types and
  schemas from `src/lib/shop/contract.ts`.
- Admin reads are `AdminReadResult<T>`: use `result.data` on success, and
  redirect on `code: 'unauthorized'`. Mutations return `unauthorized` /
  `validation` arms rather than throwing.
- After a successful cart mutation use the returned `cart` instead of a
  separate `getCart()` call. After `syncCartPrices()` or a price-change
  `checkout` response, refresh the summary from its `cart` field.
- Every checkout attempt should send a fresh UUID `idempotencyKey`; reuse that
  exact key only when retrying the same attempt. Omitting it remains supported
  but forgoes duplicate protection.
- `checkout` success already indicates the cart was cleared and records
  `lastOrder`; a confirmation page refresh should call `getOrderByNumber` with
  the same browser session.
- `updateOrderStatus` returns the refreshed `AdminOrderDetail`; use
  `nextStatus` and `canCancel` from that object for the controls.
