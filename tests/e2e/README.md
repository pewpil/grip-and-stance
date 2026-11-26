# End-to-end tests

Playwright specs under this directory:

| Spec | Needs a database | What it covers |
| --- | --- | --- |
| `smoke.spec.ts` | No | The home page responds with the Grip & Stance title. |
| `reflow.spec.ts` | No | The mobile footer's expanded contact accordion keeps its 176 px content height and the sample note stays outside the rows. |
| `shop-loading.spec.ts` | No | `/shop` keeps its breadcrumb, heading and filter bar while loading; the skeleton keeps the shop grid columns, gaps and 604/377 card with 106/92 bar block. |
| `customer.spec.ts` | Yes | Listing → add to bag → bag → checkout → confirmation. |
| `admin.spec.ts` | Yes | Admin login, product create/edit/delete, delete-block, order advance/cancel. |
| `acceptance.spec.ts` | Yes | Assessment §17 checks 01–10 (one test per check). Opt-in via `RUN_ACCEPTANCE=1` and `RUN_DB_TESTS=1`; mutates the demo database and requires reseeding. Reseeding alone does not remove non-seed orders — see the note below. |

## Running the database-backed specs

The shop reads live data through the server functions, so the customer and
admin flows need a migrated and seeded Postgres database. The DB-backed specs
skip unless the opt-in flags are set, so the DB-free suite still works without
Postgres.

```bash
npm run db:deploy
npm run db:seed

RUN_DB_TESTS=1 \
ADMIN_DEMO_EMAIL=… \
ADMIN_DEMO_PASSWORD=… \
npm run test:e2e
```

- `RUN_DB_TESTS=1` enables `customer.spec.ts` and `admin.spec.ts`.
- `ADMIN_DEMO_EMAIL` and `ADMIN_DEMO_PASSWORD` must be exported to the
  Playwright process. Use the plaintext demo password, not
  `ADMIN_DEMO_PASSWORD_HASH`, because the login form types the password.
- Without the required flags or credentials the DB-backed specs report as
  skipped; they are not claimed as passing.

The assessment §17 acceptance checks mutate products and orders. Reseed before
and after, run them serially, and export `DATABASE_URL` plus the plaintext demo
credentials:

```bash
npm run db:seed

RUN_ACCEPTANCE=1 RUN_DB_TESTS=1 \
  DATABASE_URL=… \
  ADMIN_DEMO_EMAIL=… \
  ADMIN_DEMO_PASSWORD=… \
  npx playwright test tests/e2e/acceptance.spec.ts --workers=1

npm run db:seed
```

Reseeding alone does **not** restore the seed baseline: `db:seed` upserts the seeded rows and resets the seeded catalogue/orders, but it does not delete non-seed orders (check 05 creates one per run). Delete non-seed orders and their items, or use a dedicated test database. See the cleanup notes under “Post-fix verification” in [`TEST-LOG.md`](../../TEST-LOG.md) for the exact final cleanup.

The unit suite (`npm test`) does not need a database. Its server-function
tests stub the database boundary, and the jsdom tests mock the server
functions.
