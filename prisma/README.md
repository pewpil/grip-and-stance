# Grip & Stance database

Postgres + Prisma 7 (`@prisma/adapter-pg`). All money columns are integer
centavos; there are no floating-point money columns. The client is created once
in `src/server/db.ts` and must stay server-only.

## Start Postgres

```bash
docker compose up -d postgres
```

`DATABASE_URL` comes from `.env`:

```bash
DATABASE_URL="postgresql://postgres:postgres@localhost:5432/grip_and_stance?schema=public"
```

## Apply the schema

Committed migration: `prisma/migrations/20261119231958_init/migration.sql`.

```bash
npm run db:deploy     # prisma migrate deploy — apply committed migrations
npm run db:seed       # node --experimental-strip-types prisma/seed.ts — idempotent demo data
```

During development, `npm run db:migrate` (`prisma migrate dev`) creates a new
migration from schema changes and applies it. Do not run `prisma db push`
against a database that uses migrations: it skips migration history. The
existing `npm run db:push` script is kept only for throwaway prototypes.

To apply the initial migration by hand:

```bash
psql "$DATABASE_URL" -f prisma/migrations/20261119231958_init/migration.sql
```

The initial migration is reversible by hand with the companion script (it drops
the tables and enums; it is destructive and never runs automatically):

```bash
psql "$DATABASE_URL" -f prisma/migrations/20261119231958_init/down.sql
```

`prisma migrate reset` is destructive and must not be run without explicit
approval. `npm run db:seed` is idempotent, so a reset is normally unnecessary.

Generate the client and inspect data:

```bash
npm run db:generate
npm run db:studio
```

## Demo seed

`prisma/seed.ts` upserts by natural keys (`Category.slug`, `Product.slug`,
`Order.orderNumber`) and replaces the demo order lines, so re-running it does not
duplicate rows. It seeds:

- 5 categories: Training, Running, Court, Recovery, Studio.
- 11 products: 8 active in stock, 1 active out of stock (`Court Low`), and
  2 inactive (`Studio Tee`, `Recovery Slide`). The split matches the admin
  design frames: Training 3, Running 3, Court 2, Recovery 2, Studio 1.
  - Training: `Stance Pro Tee`, `Kinetic Hoodie`, `Anchor Crew Sock`
  - Running: `Pace 7" Short`, `Tempo Tank`, `Grid Shell Jacket`
  - Court: `Court Low`, `Court Short`
  - Recovery: `Recovery Slide` (inactive), `Baseline Legging`
  - Studio: `Studio Tee` (inactive)
- 6 demo orders, one per status, from 5 unique normalized emails (Mara Reyes
  repeats). `GS-2026-0148` has 3 lines / 4 pieces and totals ₱4,660.00.

The seed asserts those counts, the per-category split, and the demo total, and
fails if they drift.
Assertions run inside the seed transaction and only over the seeded slugs/order
numbers, so unrelated demo edits do not fail a re-run and a failed assertion
rolls the whole seed back. `GS-2026-0148` is asserted as 3 lines / 4 pieces and
₱4,660.00. Customers are fictional (`@example.com` only). Order items snapshot
the product name and unit price at seed time.

`image` values point at the repository's garment SVGs
(`src/assets/garments/*.svg`), and the storefront resolves them through
`src/lib/shop/imagery.ts`.

## Model notes

- `Category.nameNormalized` is a unique lowercased name; a CHECK enforces
  `name_normalized = lower(btrim(name))`. `Category.slug` is also unique.
- `Product.slug` and `Product.sku` are unique. `stock >= 0` and
  `price_cents > 0` are enforced by CHECK constraints in the migration.
- `Order.orderNumber` is unique. `Order.idempotencyKey` is nullable and unique;
  checkout uses it to return the same order on a retry. Seed orders leave it
  null. `emailNormalized` (lowercased, trimmed; a CHECK enforces it) is indexed
  and used to derive the customer list, latest name/contact wins.
- `OrderItem.productId` is nullable and `onDelete: Restrict`, so order history
  survives and referenced products cannot be hard-deleted. Categories with
  products and orders with items are likewise protected by `Restrict`.
- Status timestamps (`confirmedAt`, `preparingAt`, `shippedAt`, `completedAt`,
  `cancelledAt`) support the admin timeline and cancellation audit.
- `OrderItem` has a CHECK that `line_total_cents = snapshot_price_cents * quantity`.

## Tests

Integration tests must not share mutable state: wrap each case in a transaction
that is rolled back, or truncate the seeded tables between cases. Never point
tests at production data.

## Backend and demo admin

The server functions, cart, checkout, and admin flows live under
`src/server/shop/`; its `README.md` is the contract and integration guide.
Demo admin credentials come from server-only env vars
(`ADMIN_DEMO_EMAIL` + `ADMIN_DEMO_PASSWORD` or `ADMIN_DEMO_PASSWORD_HASH`),
documented in `.env.example`. Login is simulated and must not be presented as
production authentication.

```bash
npm test -- src/server/shop
RUN_DB_TESTS=1 DATABASE_URL="postgresql://…/grip_and_stance_test" npm test
```
