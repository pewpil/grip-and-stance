# End-to-end tests

Playwright specs under this directory:

| Spec | Needs a database | What it covers |
| --- | --- | --- |
| `smoke.spec.ts` | No | The home page responds with the Grip & Stance title. |
| `reflow.spec.ts` | No | The mobile footer's expanded contact accordion keeps its 176 px content height and the sample note stays outside the rows. |
| `shop-loading.spec.ts` | No | `/shop` keeps its breadcrumb, heading and filter bar while loading; the skeleton keeps the shop grid columns, gaps and 604/377 card with 106/92 bar block. |
| `customer.spec.ts` | Yes | Listing → add to bag → bag → checkout → confirmation. |
| `admin.spec.ts` | Yes | Admin login, product create/edit/delete, delete-block, order advance/cancel. |

## Running the database-backed specs

The shop reads live data through the server functions, so the customer and
admin flows need a migrated and seeded Postgres database. Local Postgres is not
available in every environment; the specs skip themselves unless the opt-in
flag is set.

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
- Without the flag or credentials the specs report as skipped; they are not
  claimed as passing.

The unit suite (`npm test`) does not need a database. Its server-function
tests stub the database boundary, and the jsdom tests mock the server
functions.
