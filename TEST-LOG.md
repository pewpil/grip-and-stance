# TEST-LOG — Assessment §17 acceptance checks

Run date: 2026-11-27
App: Grip & Stance (Solid 2 start mode), dev server `http://localhost:3000`
Data: local Postgres, migrated and seeded with `npm run db:seed`
Test assets: `tests/e2e/acceptance.spec.ts` (one test per check, opt-in) plus the existing Vitest/Vitest-Postgres suites.

## Result summary

**10 Pass · 0 Fail · 0 Not tested**

| ID | Assessment check | Result | Evidence | Note |
| --- | --- | --- | --- | --- |
| 01 | Search, category filter, and both price sorts work together. No-match and invalid product states are handled. | **Pass** | `acceptance.spec.ts` → test `01 …`; browser at 1280 px; `/shop`, `/shop?category=running`, `/shop/not-a-real-product`, `/shop/studio-tee` | Search “tank” + category Running returns only Tempo Tank. Price ascending ₱1,190 / ₱1,490 / ₱3,690; descending is the reverse. “zzzz…” shows “No products match” + Clear filters restores the grid. Unknown and inactive slugs both show “Product unavailable”. |
| 02 | Cart merges duplicate products, persists after refresh, and calculates the PHP 325.50 example correctly. | **Pass** | `acceptance.spec.ts` → test `02 …`; unit `cart.test.ts:97`, `cart.test.ts:122`; `money.test.ts:28` | The exact assessment example was reproduced end-to-end by temporarily setting Stance Pro Tee to ₱120.00 and Anchor Crew Sock to ₱85.50: 2 tees + 1 sock → one merged tee line (qty 2), “2 items · 3 pieces”, total ₱325.50, line totals ₱240.00 and ₱85.50. Cart survived reload; prices restored in `finally`. |
| 03 | Empty checkout, invalid customer fields, and invalid/excessive quantities are blocked. | **Pass** | `acceptance.spec.ts` → test `03 …`; `checkout-form.test.ts:49-77`; `validation.test.ts:109,117`; `cart.test.ts:64` | Empty cart checkout shows “Your bag is empty”, no Place order. Empty submit shows all four field errors. The stock-6 Grid Shell Jacket stepper stops at 6 (increase disabled); a 7th unit is rejected with “Only 6 left in stock.” Quantity schema rejects 0/−1/1.5/NaN and caps at 999 (unit). |
| 04 | Inactive/out-of-stock items cannot be ordered. Checkout detects price or availability changes before saving. | **Pass** | `acceptance.spec.ts` → test `04 …`; `cart.test.ts:159,188` | `/shop/studio-tee` (inactive) → “Product unavailable”; `/shop/court-low` (stock 0) visible with disabled Add to bag. Price updated from ₱1,290→₱1,300 after checkout loaded: server returns cart-changed, banner “Price or availability changed”, 0 orders for that email. Same with `active=false`: “Stance Pro Tee is no longer available.” Price/active restored. |
| 05 | A successful order shows confirmation, appears in admin, reduces stock, and clears the cart. Failed saves preserve the cart. | **Pass** | `acceptance.spec.ts` → test `05 …`; `service.integration.test.ts` “creates an order, snapshots items, decrements stock, and clears the cart” | Order placed → “Order placed” + `GS-…`; Stance Pro Tee stock 24→23; bag shows empty; admin order search finds the order as Pending for “Acceptance Shopper”. Failed save simulated by fulfilling `**/_server/data/checkout-*` with HTTP 500: banner “Could not place order / The order service is unavailable…”, no order row, bag still holds the item. Deviation: the failure is fault-injected at the endpoint, not a database write failure. |
| 06 | Admin product/category changes appear on the customer site after refresh. Referenced records cannot be deleted. | **Pass** | `acceptance.spec.ts` → test `06 …` | Created timestamped fixtures `Acceptance Kit check-<timestamp>` and `Acceptance Trial Tee check-<timestamp>` (₱555.50) through the admin UI; crashed-run leftovers are removed first. After refresh `/shop` lists the suffixed category chip and product, and `/shop?category=<DB-derived slug>` shows it — the slug is read from `categories.slug`, not hardcoded. Deleting Stance Pro Tee (order-referenced) is blocked by “Can't delete this product”; deleting the new category with 1 assigned product is blocked by “Can't delete this category … has 1 product assigned.” Fixtures are cleaned up in `finally`. |
| 07 | Valid statuses save; invalid transitions fail. Eligible cancellation restores stock once, including after refresh. | **Pass** | `acceptance.spec.ts` → test `07 …`; `order-status.test.ts`; `service.integration.test.ts` “moves through the legal status chain…” and “cancels once and restores stock exactly once” | GS-2026-0153 advanced Pending→Confirmed, toast shown, status survives reload. Cancel restored Grid Shell Jacket +1 and Pace 7" Short +2; reload showed “This order is final.”, no Cancel button, stock unchanged (no second restore). Skipped/backward transitions return `invalid-transition` in the Postgres service test. |
| 08 | Completed-order totals and unique-email customer counts match the underlying orders. | **Pass** | `acceptance.spec.ts` → test `08 …`; SQL on `orders`/`order_items`; admin `/admin/customers`; `service.integration.test.ts` “derives overview figures and customers from saved orders” | SQL: every order’s `total_cents` equals its line sum; 1 Completed order totalling 508000; 5 distinct normalised emails; Diego 508000. Clean-seed admin page: meta “5 customers · derived from orders by normalised email”, Diego row “₱5,080.00”. In the all-checks run, check 05’s order added a 6th customer and the meta matched that count. |
| 09 | Existing order prices/names remain unchanged after product edits. Data persists. | **Pass** | `acceptance.spec.ts` → test `09 …`; `service.integration.test.ts` “keeps order snapshots after a product rename and price edit” | GS-2026-0148 snapshots: Pace 7" Short ₱1,490 ×2, Stance Pro Tee ₱1,290 ×1, Anchor Crew Sock ₱390 ×1. After renaming Stance Pro Tee to “Stance Pro Tee Renamed” / ₱1,999 via the admin, the admin order detail still shows the snapshot name and ₱1,290.00, and a fresh DB connection returns identical rows; the product row itself shows the new name/price. Restored. |
| 10 | Customer/admin screens work at ~375 and ~1280 px. No clipped controls, horizontal page scrolling, or major console errors. | **Pass** | `acceptance.spec.ts` → test `10 …`; 10 routes × 2 viewports | Routes: `/`, `/shop`, `/shop/stance-pro-tee`, `/bag`, `/checkout`, `/admin`, `/admin/products`, `/admin/categories`, `/admin/orders`, `/admin/customers`. At 375×812 and 1280×900: `documentElement/body.scrollWidth <= clientWidth`, no visible control outside the viewport (horizontal scrollers excluded), zero `console.error` and zero `pageerror`. See “Diagnostics fixed after the acceptance run”. |

## Commands and observed output

Environment setup (run before every mutating group):

```bash
npm run db:seed
set -a; . ./.env; set +a
```

Because `db:seed` only upserts the seeded rows, the original clean baseline was produced by deleting non-seed orders/items (56 at the time) and leftover probe products, then reseeding. The acceptance spec itself does **not** call `db:seed`: it restores the checks 02/04/09 product values and deletes the check 06 fixtures, but check 05 leaves one order/customer per run and check 07 leaves GS-2026-0153 Cancelled (its stock is restored) until an external reseed. Counts in check 08 reflect the clean baseline.

### Acceptance suite (all ten)

```bash
RUN_ACCEPTANCE=1 RUN_DB_TESTS=1 \
  npx playwright test tests/e2e/acceptance.spec.ts --workers=1
```

Result: **10 passed (26.1s)** on the clean seeded DB. Each check was also run individually with a fresh seed where it mutates data (01–10 all passed). Without `RUN_ACCEPTANCE=1` the file reports 10 skipped, so normal suites are unaffected.

### Unit suite

```bash
npx vitest run
```

Result: **19 test files passed, 1 skipped; 104 tests passed, 7 skipped** (the skipped file is the opt-in Postgres suite). Key cases cited above: duplicate merge, PHP 325.50, current-price/diff issues, quantity schema, checkout field validation.

### Postgres service suite

```bash
RUN_DB_TESTS=1 npx vitest run src/server/shop/service.integration.test.ts
```

Result: **7/7 passed**. Covers order creation + stock decrement + cart clear, idempotent retry, legal/invalid status transitions, single stock restore on cancel, overview/customer derivation, and snapshot preservation. The suite deletes its orders and restores the product row.

### Check 08 SQL (clean seed)

```
order_number  | status    | total_cents | line_sum
GS-2026-0148  | Shipped   |      466000 |   466000
GS-2026-0149  | Completed |      508000 |   508000
GS-2026-0150  | Cancelled |      488000 |   488000
GS-2026-0151  | Preparing |      516000 |   516000
GS-2026-0152  | Confirmed |      258000 |   258000
GS-2026-0153  | Pending   |      667000 |   667000

count(distinct email_normalized) = 5
completed orders = 1, completed total = 508000
diego.villanueva@example.com completed total = 508000
```

### Check 09 snapshot rows (GS-2026-0148)

```
Pace 7" Short      | 149000 | qty 2 | 298000
Stance Pro Tee     | 129000 | qty 1 | 129000
Anchor Crew Sock   |  39000 | qty 1 |  39000
```

Identical before and after the product rename/price edit.

## Diagnostics fixed after the acceptance run

The four dev-only `[UNSTABLE_LIST_IDENTITY]` warnings recorded in the original run were fixed by `frontend` after that run, using stable custom keys:

- `src/components/shop/FilterBar.tsx:46` — `keyed={(category) => category.id}`
- `src/routes/(gui)/admin/categories.tsx:408` — `keyed={(category) => category.id}`
- `src/components/admin/AdminTimeline.tsx:18` — `keyed={(step) => step.status}`
- `src/routes/(gui)/admin/orders/[id].tsx:289` — `keyed={(item) => item.productId ?? \`${item.name}:${item.unitPriceCents}\`}`

Independent post-fix capture with a fresh Playwright console/pageerror listener (temporary spec, deleted after use):

| Page | Interactions driven | Console messages | Warnings | Errors | Bracketed diagnostics |
| --- | --- | --- | --- | --- | --- |
| `/shop` | search “tee” then clear; category Training → Running → All; sort low–high, high–low, Featured; combined Running + low–high + search “a” | 2 (Vite debug connect/connected) | 0 | 0 | 0 |
| `/admin/categories` | search “train”; create “Diag Check”; edit to “Diag Check Edited”; delete; all list updates awaited | 2 | 0 | 0 | 0 |
| `/admin/orders/GS-2026-0153` | opened through Orders → search → row link; advanced Pending → Confirmed → Preparing (timeline and item rows re-rendered) | 2 | 0 | 0 | 0 |

Result: **3/3 captures clean** — no `[UNSTABLE_LIST_IDENTITY]`, no `[STRICT_READ_UNTRACKED]`, and no other bracketed Solid diagnostic, no `console.error`, no `pageerror`. The category and order-status mutations were reseeded afterwards. Separately, the reviewer-flagged `ProductForm` diagnostic is also clear: the full `npx vitest run` output contains 0 bracketed diagnostic codes.

## Post-fix verification

Run after the diagnostic fix, with the DB reseeded before each run:

| Gate / suite | Command | Result |
| --- | --- | --- |
| Typecheck | `npm run typecheck` | clean |
| Lint | `npm run lint` | clean |
| Unit tests | `npx vitest run` | 19 files passed / 1 skipped; 104 tests passed / 7 skipped; **0 bracketed diagnostics** in the full output |
| Build | `npm run build` | succeeded (Vite server + client bundles) |
| DB-backed E2E run 1 | `set -a; . ./.env; set +a; RUN_DB_TESTS=1 npx playwright test --workers=2` | 10 passed, 10 skipped (11.7s) |
| DB-backed E2E run 2 | same, after reseed | 10 passed, 10 skipped (10.3s) |
| Acceptance suite run 1 | `RUN_ACCEPTANCE=1 RUN_DB_TESTS=1 npx playwright test tests/e2e/acceptance.spec.ts --workers=1` | 10 passed (22.9s) |
| Acceptance suite run 2 | same, after reseed | 10 passed (24.3s) |
| Acceptance suite run 3 | same, after reseed | 10 passed (24.0s) |

The 10 skipped tests in the DB suite are the opt-in `acceptance.spec.ts` checks.

Post-goto interactions in the DB specs are now retried with their expected state (`expect(...).toPass`): search/filter/sort on `/shop`, the checkout hydration probe and submit, `addOne` with its response inside the retry, admin product/category searches, pagination, and product-form/status actions after full-page loads. Admin order flows target the exact created order number, and check 06 uses a timestamped category/product fixture that removes crashed-run leftovers first.

After the two DB suite runs and three acceptance runs (without an interim order cleanup), the DB held **13 orders / 8 customers**, Stance Pro Tee stock 23, GS-2026-0153 Cancelled, and Grid Shell/Pace stock 7/34 — i.e. the acceptance spec's own cleanup does not restore the seed baseline. Seven non-seed orders and their items were then deleted and the DB reseeded. Verified final state: **11 products / 5 categories / 6 seeded orders / 5 customers**, Stance Pro Tee 24, Grid Shell 6, Pace 32, GS-2026-0153 Pending, no non-seed orders or fixtures. The dev server was stopped. Screenshot evidence is unchanged and indexed in `docs/screenshots/README.md`.

## Defects and deviations

### Deviations

- **05 failed-save half** uses a Playwright route that fulfils the checkout server-function request with HTTP 500 (fault injection). This proves the client keeps the cart and creates no order, but it is not a genuine database write failure. The server’s own `server-error` path is unit-covered.
- **02 PHP 325.50** is not producible from the seeded catalogue, so two seeded product prices were temporarily remapped (₱120.00 / ₱85.50) and restored in `finally`.
- Check 08 customer counts are data-derived. With the clean seed they are 5; during the full run check 05 adds a sixth customer and the admin meta still matched the DB.
- Check 10 assesses horizontal overflow, interactive-control clipping (excluding intentional horizontal scrollers), and console errors. Visual polish is assessed by the screenshots in `docs/screenshots/`.

No application code was modified by this verification. `npm run typecheck` and `npm run lint` pass; the four diagnostic fixes were made by `frontend` and independently re-verified above.
