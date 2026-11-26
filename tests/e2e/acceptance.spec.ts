import { expect, test } from "@playwright/test";
import type { Locator, Page } from "@playwright/test";
import { Client } from "pg";
import type { QueryResult, QueryResultRow } from "pg";

/**
 * Assessment §17 acceptance checks, one test per check.
 *
 * Opt-in: these tests mutate the seeded database and place real orders.
 *
 *   npm run db:seed
 *   set -a; . ./.env; set +a
 *   RUN_ACCEPTANCE=1 RUN_DB_TESTS=1 \
 *     npx playwright test tests/e2e/acceptance.spec.ts --workers=1
 *
 * Reseed before/after any check that mutates data. Without
 * RUN_ACCEPTANCE=1 the file is skipped so the normal suites are unaffected.
 */
const acceptanceReady: boolean =
  process.env.RUN_ACCEPTANCE === "1" && process.env.RUN_DB_TESTS === "1";

test.skip(
  !acceptanceReady,
  "Acceptance checks mutate the seeded database (RUN_ACCEPTANCE=1 RUN_DB_TESTS=1).",
);

/* -------------------------------------------------------------------------- */
/* Database helpers                                                           */
/* -------------------------------------------------------------------------- */

async function sql<T extends QueryResultRow>(
  text: string,
  values: (string | number | boolean | null)[] = [],
): Promise<T[]> {
  const client: Client = new Client({
    connectionString: process.env.DATABASE_URL,
  });
  await client.connect();
  try {
    const result: QueryResult<T> = await client.query<T>(text, values);
    return result.rows;
  } finally {
    await client.end();
  }
}

type StockRow = { stock: number };
type OrderTotalRow = {
  order_number: string;
  total_cents: number;
  line_total_cents: number;
};
type CountRow = { count: number };
type SnapshotRow = {
  order_number: string;
  snapshot_name: string;
  snapshot_price_cents: number;
  quantity: number;
};
type ProductStateRow = {
  name: string;
  price_cents: number;
  active: boolean;
  stock: number;
};

async function productStock(slug: string): Promise<number> {
  const rows: StockRow[] = await sql<StockRow>(
    "select stock from products where slug = $1",
    [slug],
  );
  if (rows.length !== 1) throw new Error(`Missing product ${slug}`);
  return rows[0].stock;
}

async function productState(slug: string): Promise<ProductStateRow> {
  const rows: ProductStateRow[] = await sql<ProductStateRow>(
    "select name, price_cents, active, stock from products where slug = $1",
    [slug],
  );
  if (rows.length !== 1) throw new Error(`Missing product ${slug}`);
  return rows[0];
}

/**
 * Acceptance check 06 fixtures use a timestamped suffix, but a crashed run can
 * still leave rows behind. Remove any fixture rows before creating new ones.
 */
async function cleanupAcceptanceFixtures(): Promise<void> {
  // Never fail on a fixture that a crashed run left referenced by an order;
  // deleting the unreferenced rows keeps the next run's unique names free of
  // collisions.
  await sql(
    "delete from products p where p.name like 'Acceptance Trial Tee%' and not exists (select 1 from order_items oi where oi.product_id = p.id)",
  );
  await sql(
    "delete from categories c where c.name like 'Acceptance Kit%' and not exists (select 1 from products p where p.category_id = c.id)",
  );
}

/* -------------------------------------------------------------------------- */
/* UI helpers                                                                 */
/* -------------------------------------------------------------------------- */

/**
 * Adds qty 1 of a named shop card. The click and its server-function response
 * are retried together so a click dropped before Solid hydration cannot hang
 * the whole test on an unfulfilled response promise.
 */
async function addOne(page: Page, productName: string): Promise<void> {
  const card: Locator = page
    .locator("article")
    .filter({ hasText: productName })
    .first();
  await expect(card).toBeVisible();
  const button: Locator = card.getByRole("button", {
    name: "Add to bag",
    exact: true,
  });
  await expect(button).toBeEnabled();

  await expect(async () => {
    const response = page.waitForResponse(
      (candidate) =>
        /\/_server\/data\/addToCart-/.test(
          new URL(candidate.url()).pathname,
        ),
      { timeout: 5_000 },
    );
    await button.click();
    const added = await response;
    expect(added.ok()).toBe(true);
  }).toPass({ timeout: 25_000 });

  await expect(page.getByText(/added to bag/)).toBeVisible();
}

async function cardPriceCents(card: Locator): Promise<number> {
  const value: string =
    (await card.locator("data").first().getAttribute("value")) ?? "";
  const amount: number = Number(value.replace(/[^\d.]/g, ""));
  return Math.round(amount * 100);
}

/** The login page hydrates after render; an early submit navigates natively. */
async function signIn(page: Page): Promise<void> {
  await page.goto("/admin/login");
  const signInButton: Locator = page.getByRole("button", {
    name: "Sign in",
    exact: true,
  });
  await expect(async () => {
    await signInButton.click();
    await expect(
      page.getByText("Enter the demo email address and password."),
    ).toBeVisible({ timeout: 1_000 });
  }).toPass({ timeout: 15_000 });

  await page
    .getByLabel(/Email address/)
    .fill(process.env.ADMIN_DEMO_EMAIL ?? "");
  await page.getByLabel(/Password/).fill(process.env.ADMIN_DEMO_PASSWORD ?? "");
  await signInButton.click();
  await expect(
    page.getByRole("heading", { name: "Overview" }),
  ).toBeVisible({ timeout: 15_000 });
}

/**
 * The product form hydrates after render. Toggle a state-driven control until
 * its aria-pressed flips before touching the controlled category select.
 */
async function waitForProductFormHydrated(page: Page): Promise<void> {
  const activeToggle: Locator = page.getByRole("button", {
    name: "Active",
    exact: true,
  });
  const inactiveToggle: Locator = page.getByRole("button", {
    name: "Inactive",
    exact: true,
  });
  await expect(async () => {
    await inactiveToggle.click();
    await expect(inactiveToggle).toHaveAttribute("aria-pressed", "true", {
      timeout: 1_000,
    });
  }).toPass({ timeout: 15_000 });
  await activeToggle.click();
  await expect(activeToggle).toHaveAttribute("aria-pressed", "true");
}

/**
 * The checkout form hydrates after render. An empty submit is the safe probe:
 * once Solid's handler is attached it renders the client validation banner
 * instead of navigating. Retry the click until that banner appears.
 */
async function waitForCheckoutHydrated(page: Page): Promise<void> {
  const placeOrder: Locator = page.getByRole("button", {
    name: /Place order/,
  });
  await expect(async () => {
    await placeOrder.click();
    await expect(
      page.getByText("Check your details", { exact: true }),
    ).toBeVisible({ timeout: 1_000 });
  }).toPass({ timeout: 15_000 });
}

async function fillCheckout(page: Page, email: string): Promise<void> {
  await waitForCheckoutHydrated(page);
  await page.getByLabel(/Customer name/).fill("Acceptance Shopper");
  await page.getByLabel(/Email address/).fill(email);
  await page.getByLabel(/Contact number/).fill("+63 917 555 0148");
  await page
    .getByLabel(/Delivery address/)
    .fill("1 Ayala Avenue, Makati, Metro Manila");
}

/** Retries the submit click with its server response so a lost click retries. */
async function submitCheckoutRequest(page: Page): Promise<void> {
  const placeOrder: Locator = page.getByRole("button", {
    name: /Place order/,
  });
  await expect(async () => {
    const response = page.waitForResponse(
      (candidate) =>
        /\/_server\/data\/checkout-/.test(new URL(candidate.url()).pathname),
      { timeout: 5_000 },
    );
    await placeOrder.click();
    await response;
  }).toPass({ timeout: 30_000 });
}

async function openAdminOrder(
  page: Page,
  orderNumber: string,
): Promise<void> {
  await page.goto("/admin/orders");
  const search: Locator = page.getByLabel("Search orders");
  const view: Locator = page.getByRole("link", {
    name: `View order ${orderNumber}`,
  });
  await expect(async () => {
    await search.fill(orderNumber);
    await search.press("Enter");
    await expect(view).toBeVisible({ timeout: 1_500 });
  }).toPass({ timeout: 15_000 });
  await view.click();
  await expect(
    page.getByRole("heading", { name: orderNumber }),
  ).toBeVisible();
}

/* -------------------------------------------------------------------------- */
/* 01                                                                         */
/* -------------------------------------------------------------------------- */

test("01 search, category filter, and both price sorts work together; no-match and invalid product states", async ({
  page,
}) => {
  await page.goto("/shop");
  await expect(page.getByRole("heading", { name: "Shop all" })).toBeVisible();
  await expect(page.locator("article").first()).toBeVisible();

  const categoryGroup: Locator = page.getByRole("group", {
    name: "Filter by category",
  });
  // First interaction after a full-page goto: retry until the click lands so a
  // pre-hydration click cannot leave the listing in its default state.
  await expect(async () => {
    await categoryGroup.getByRole("button", { name: "Running" }).click();
    await expect(
      categoryGroup.getByRole("button", { name: "Running" }),
    ).toHaveAttribute("aria-pressed", "true", { timeout: 1_000 });
  }).toPass({ timeout: 15_000 });
  await expect(page).toHaveURL(/category=running/);

  const sort: Locator = page.getByLabel("Sort");
  await expect(async () => {
    await sort.selectOption("price-asc");
    await expect(
      page.getByText(/sorted by Price low–high/),
    ).toBeVisible({ timeout: 1_000 });
  }).toPass({ timeout: 15_000 });
  await expect
    .poll(async () => {
      const cards: Locator = page.locator("article");
      const prices: number[] = [];
      for (let index = 0; index < (await cards.count()); index += 1) {
        prices.push(await cardPriceCents(cards.nth(index)));
      }
      return prices;
    })
    .toEqual([119000, 149000, 369000]);

  await expect(async () => {
    await sort.selectOption("price-desc");
    await expect(
      page.getByText(/sorted by Price high–low/),
    ).toBeVisible({ timeout: 1_000 });
  }).toPass({ timeout: 15_000 });
  await expect
    .poll(async () => {
      const cards: Locator = page.locator("article");
      const prices: number[] = [];
      for (let index = 0; index < (await cards.count()); index += 1) {
        prices.push(await cardPriceCents(cards.nth(index)));
      }
      return prices;
    })
    .toEqual([369000, 149000, 119000]);

  // Search combines with the active category and sort.
  await sort.selectOption("featured");
  const search: Locator = page.getByRole("searchbox", {
    name: "Search products",
  });
  await expect(async () => {
    await search.fill("tank");
    await expect(page.locator("article")).toHaveCount(1, { timeout: 1_000 });
  }).toPass({ timeout: 15_000 });
  await expect(page.locator("article").first()).toContainText("Tempo Tank");

  // No-match state, then the clear action restores the listing.
  await search.fill("zzzz-no-such-product");
  await expect(
    page.getByRole("heading", { name: "No products match" }),
  ).toBeVisible();
  await page.getByRole("button", { name: "Clear filters" }).click();
  await expect(page.locator("article").first()).toBeVisible();

  // Invalid and inactive product links show the unavailable state.
  await page.goto("/shop/not-a-real-product");
  await expect(
    page.getByRole("heading", { name: "Product unavailable" }),
  ).toBeVisible();
  await expect(page.getByRole("link", { name: "Shop all" })).toBeVisible();

  await page.goto("/shop/studio-tee");
  await expect(
    page.getByRole("heading", { name: "Product unavailable" }),
  ).toBeVisible();
});

/* -------------------------------------------------------------------------- */
/* 02                                                                         */
/* -------------------------------------------------------------------------- */

test("02 cart merges duplicates, persists after refresh, and computes the PHP 325.50 example", async ({
  page,
}) => {
  test.setTimeout(90_000);

  const teeBefore: ProductStateRow = await productState("stance-pro-tee");
  const sockBefore: ProductStateRow = await productState("anchor-crew-sock");

  // The assessment example: two at PHP 120.00 plus one at PHP 85.50.
  // Seed prices are temporarily remapped, then restored from the before-read.
  try {
    await sql(
      "update products set price_cents = 12000 where slug = 'stance-pro-tee'",
    );
    await sql(
      "update products set price_cents = 8550 where slug = 'anchor-crew-sock'",
    );

    await page.goto("/shop?category=training");
    await expect(page.locator("article").first()).toBeVisible();

    await addOne(page, "Stance Pro Tee");
    await addOne(page, "Stance Pro Tee");
    await addOne(page, "Anchor Crew Sock");

    await page.goto("/bag");
    await expect(
      page.getByRole("heading", { name: "Your bag", exact: true }),
    ).toBeVisible();
    await expect(page.getByText("2 items · 3 pieces")).toHaveCount(2);
    await expect(page.locator("dl")).toContainText("₱325.50");

    const lines: Locator = page.getByRole("region", { name: "Bag items" }).locator(
      "article",
    );
    await expect(lines).toHaveCount(2);
    const teeLine: Locator = lines.filter({ hasText: "Stance Pro Tee" });
    const sockLine: Locator = lines.filter({ hasText: "Anchor Crew Sock" });
    await expect(
      teeLine.getByRole("group", { name: "Quantity for Stance Pro Tee" }),
    ).toContainText("2");
    await expect(teeLine).toContainText("₱240.00");
    await expect(sockLine).toContainText("₱85.50");

    // Duplicate adds merge into one line and the cart survives a refresh.
    await page.reload();
    await expect(
      page.getByRole("heading", { name: "Your bag", exact: true }),
    ).toBeVisible();
    await expect(lines).toHaveCount(2);
    await expect(
      teeLine.getByRole("group", { name: "Quantity for Stance Pro Tee" }),
    ).toContainText("2");
    await expect(page.locator("dl")).toContainText("₱325.50");

    // Clear the bag before restoring prices so the cookie matches seed prices.
    await expect(async () => {
      await page.getByRole("button", { name: "Clear bag" }).click();
      await expect(page.getByRole("dialog")).toBeVisible({ timeout: 1_000 });
    }).toPass({ timeout: 15_000 });
    await page
      .getByRole("dialog")
      .getByRole("button", { name: "Clear bag" })
      .click();
    await expect(page.getByText("Bag cleared.")).toBeVisible();
  } finally {
    await sql("update products set price_cents = $1 where slug = $2", [
      teeBefore.price_cents,
      "stance-pro-tee",
    ]);
    await sql("update products set price_cents = $1 where slug = $2", [
      sockBefore.price_cents,
      "anchor-crew-sock",
    ]);
  }
});

/* -------------------------------------------------------------------------- */
/* 03                                                                         */
/* -------------------------------------------------------------------------- */

test("03 empty checkout, invalid customer fields, and invalid or excessive quantities are blocked", async ({
  page,
}) => {
  test.setTimeout(90_000);

  // Empty cart: checkout does not render the form.
  await page.goto("/checkout");
  await expect(page.getByRole("heading", { name: "Checkout" })).toBeVisible();
  await expect(
    page.getByRole("heading", { name: "Your bag is empty" }),
  ).toBeVisible();
  await expect(page.getByRole("link", { name: "Shop all" })).toBeVisible();
  await expect(
    page.getByRole("button", { name: /Place order/ }),
  ).toHaveCount(0);

  // Invalid customer fields are rejected before any request.
  await page.goto("/shop?category=training");
  await addOne(page, "Stance Pro Tee");
  await page.goto("/checkout");
  await expect(
    page.getByRole("heading", { name: "Checkout" }),
  ).toBeVisible();
  await waitForCheckoutHydrated(page);
  await expect(page.getByText("Enter a full name.")).toBeVisible();
  await expect(
    page.getByText("Enter an email like name@example.com."),
  ).toBeVisible();
  await expect(page.getByText("Enter a contact number.")).toBeVisible();
  await expect(page.getByText("Enter the delivery address.")).toBeVisible();

  // The quantity stepper stops at available stock.
  await page.goto("/shop/grid-shell-jacket");
  const quantityGroup: Locator = page.getByRole("group", {
    name: "Quantity",
  });
  await expect(quantityGroup).toContainText("1");
  const increase: Locator = page.getByRole("button", {
    name: "Increase quantity",
  });
  await expect(async () => {
    await increase.click();
    await expect(quantityGroup).toContainText("2", { timeout: 1_000 });
  }).toPass({ timeout: 15_000 });
  for (let step = 2; step < 6; step += 1) {
    await increase.click();
  }
  await expect(quantityGroup).toContainText("6");
  await expect(increase).toBeDisabled();

  // Adding the maximum is allowed; one more unit is rejected by the server.
  await expect(async () => {
    const response = page.waitForResponse(
      (candidate) =>
        /\/_server\/data\/addToCart-/.test(
          new URL(candidate.url()).pathname,
        ),
      { timeout: 5_000 },
    );
    await page
      .getByRole("button", { name: "Add to bag", exact: true })
      .first()
      .click();
    await response;
  }).toPass({ timeout: 20_000 });
  await expect(page.getByText(/added to bag/)).toBeVisible();

  await page.goto("/shop?category=running");
  const card: Locator = page
    .locator("article")
    .filter({ hasText: "Grid Shell Jacket" })
    .first();
  await expect(card).toBeVisible();
  await expect(async () => {
    const response = page.waitForResponse(
      (candidate) =>
        /\/_server\/data\/addToCart-/.test(
          new URL(candidate.url()).pathname,
        ),
      { timeout: 5_000 },
    );
    await card.getByRole("button", { name: "Add to bag", exact: true }).click();
    await response;
  }).toPass({ timeout: 20_000 });
  await expect(page.getByText(/Only 6 left in stock\./)).toBeVisible();

  await page.goto("/bag");
  await expect(
    page.getByRole("group", { name: "Quantity for Grid Shell Jacket" }),
  ).toContainText("6");
});

/* -------------------------------------------------------------------------- */
/* 04                                                                         */
/* -------------------------------------------------------------------------- */

test("04 inactive and out-of-stock items cannot be ordered; checkout detects price and availability changes", async ({
  page,
}) => {
  test.setTimeout(120_000);
  const stanceBefore: ProductStateRow = await productState("stance-pro-tee");

  try {
    // Inactive product: hidden from the shop and blocked by direct link.
    await page.goto("/shop/studio-tee");
    await expect(
      page.getByRole("heading", { name: "Product unavailable" }),
    ).toBeVisible();

    // Active zero-stock product: visible, but not orderable.
    await page.goto("/shop/court-low");
    await expect(
      page.getByRole("heading", { name: "Court Low" }),
    ).toBeVisible();
    await expect(page.getByText(/Out of stock/).first()).toBeVisible();
    await expect(
      page.getByRole("button", { name: "Add to bag", exact: true }).first(),
    ).toBeDisabled();

    // A bag line re-reads current price: the bag and checkout both flag it.
    await page.goto("/shop?category=training");
    await addOne(page, "Stance Pro Tee");

    await sql(
      "update products set price_cents = 130000 where slug = 'stance-pro-tee'",
    );
    await page.goto("/bag");
    await expect(page.getByText("Review your bag")).toBeVisible();
    await expect(
      page
        .getByText(/The price changed from ₱1,290\.00 to ₱1,300\.00\./)
        .first(),
    ).toBeVisible();
    await expect(
      page.getByRole("button", { name: "Checkout" }),
    ).toBeDisabled();

    // Price change between checkout load and submit: the server rejects the
    // save and the order count does not move.
    await sql(
      "update products set price_cents = 129000 where slug = 'stance-pro-tee'",
    );
    await page.goto("/checkout");
    await fillCheckout(page, "acceptance.04.price@example.com");
    await sql(
      "update products set price_cents = 130000 where slug = 'stance-pro-tee'",
    );
    await submitCheckoutRequest(page);
    await expect(
      page.getByText("Price or availability changed", { exact: true }),
    ).toBeVisible();
    await expect(
      page
        .getByText(/The price changed from ₱1,290\.00 to ₱1,300\.00\./)
        .first(),
    ).toBeVisible();
    const priceOrders: CountRow[] = await sql<CountRow>(
      "select count(*)::int as count from orders where email_normalized = $1",
      ["acceptance.04.price@example.com"],
    );
    expect(priceOrders[0].count).toBe(0);

    // Availability change between checkout load and submit.
    await sql(
      "update products set price_cents = 129000 where slug = 'stance-pro-tee'",
    );
    await page.goto("/checkout");
    await fillCheckout(page, "acceptance.04.stock@example.com");
    await sql(
      "update products set active = false where slug = 'stance-pro-tee'",
    );
    await submitCheckoutRequest(page);
    await expect(
      page.getByText("Price or availability changed", { exact: true }),
    ).toBeVisible();
    await expect(
      page.getByText(/Stance Pro Tee is no longer available\./).first(),
    ).toBeVisible();
    const stockOrders: CountRow[] = await sql<CountRow>(
      "select count(*)::int as count from orders where email_normalized = $1",
      ["acceptance.04.stock@example.com"],
    );
    expect(stockOrders[0].count).toBe(0);
  } finally {
    await sql(
      "update products set price_cents = $1, active = $2 where slug = $3",
      [stanceBefore.price_cents, stanceBefore.active, "stance-pro-tee"],
    );
  }
});

/* -------------------------------------------------------------------------- */
/* 05                                                                         */
/* -------------------------------------------------------------------------- */

test("05 a successful order confirms, appears in admin, reduces stock, and clears the cart; a failed save keeps the cart", async ({
  page,
}) => {
  test.setTimeout(150_000);

  const email: string = "acceptance.05@example.com";
  const before: number = await productStock("stance-pro-tee");

  await page.goto("/shop?category=training");
  await addOne(page, "Stance Pro Tee");
  await page.goto("/checkout");
  await fillCheckout(page, email);

  const orderResponse = page.waitForResponse((candidate) =>
    /\/_server\/data\/getOrderByNumber-/.test(
      new URL(candidate.url()).pathname,
    ),
  );
  await submitCheckoutRequest(page);
  await orderResponse;

  await expect(
    page.getByRole("heading", { name: "Order placed" }),
  ).toBeVisible();
  const orderNumberText: string = await page
    .getByText(/^GS-\d{4}-\d{4,}$/)
    .innerText();
  const orderNumber: string = orderNumberText.trim();

  // Stock reduced exactly once.
  expect(await productStock("stance-pro-tee")).toBe(before - 1);

  // Cart cleared.
  await page.goto("/bag");
  await expect(
    page.getByRole("heading", { name: "Your bag is empty" }),
  ).toBeVisible();

  // Order appears in admin with the submitted customer.
  await signIn(page);
  await openAdminOrder(page, orderNumber);
  await expect(page.getByText("Acceptance Shopper")).toBeVisible();
  await expect(page.getByText("Pending").first()).toBeVisible();

  // Failed save (server fault injected at the checkout endpoint) keeps the bag.
  await page.goto("/shop?category=training");
  await addOne(page, "Stance Pro Tee");
  await page.goto("/checkout");
  await fillCheckout(page, "acceptance.05.failed@example.com");
  await page.route("**/_server/data/checkout-*", async (route) => {
    await route.fulfill({
      status: 500,
      contentType: "text/plain",
      body: "injected checkout failure",
    });
  });
  await submitCheckoutRequest(page);
  await expect(
    page.getByText("Could not place order", { exact: true }),
  ).toBeVisible();
  await expect(
    page.getByText("The order service is unavailable. Try again in a moment."),
  ).toBeVisible();
  await expect(
    page.getByRole("heading", { name: "Order placed" }),
  ).toHaveCount(0);
  const failedOrders: CountRow[] = await sql<CountRow>(
    "select count(*)::int as count from orders where email_normalized = $1",
    ["acceptance.05.failed@example.com"],
  );
  expect(failedOrders[0].count).toBe(0);

  await page.unroute("**/_server/data/checkout-*");
  await page.goto("/bag");
  await expect(
    page.getByRole("heading", { name: "Your bag", exact: true }),
  ).toBeVisible();
  await expect(
    page.getByRole("group", { name: "Quantity for Stance Pro Tee" }),
  ).toBeVisible();
});

/* -------------------------------------------------------------------------- */
/* 06                                                                         */
/* -------------------------------------------------------------------------- */

test("06 admin product and category changes reach the customer after refresh; referenced records cannot be deleted", async ({
  page,
}) => {
  test.setTimeout(150_000);
  const suffix: string = Date.now().toString(36);
  const categoryName: string = `Acceptance Kit check-${suffix}`;
  const productName: string = `Acceptance Trial Tee check-${suffix}`;

  // A crashed earlier run must not block this one: drop any leftovers first.
  await cleanupAcceptanceFixtures();

  try {
    await signIn(page);

    // A product referenced by an order cannot be deleted.
    await page.goto("/admin/products");
    const productSearch: Locator = page.getByLabel("Search products");
    const editStance: Locator = page.getByRole("link", {
      name: "Edit Stance Pro Tee",
    });
    await expect(async () => {
      await productSearch.fill("Stance Pro Tee");
      await productSearch.press("Enter");
      await expect(editStance).toBeVisible({ timeout: 1_500 });
    }).toPass({ timeout: 15_000 });
    await editStance.click();
    await expect(
      page.getByRole("heading", { name: "Edit product" }),
    ).toBeVisible();
    await waitForProductFormHydrated(page);
    await page.getByRole("button", { name: "Delete product" }).click();
    await expect(
      page.getByRole("heading", { name: "Can't delete this product" }),
    ).toBeVisible();
    await expect(
      page.getByText(/reference this product/).first(),
    ).toBeVisible();
    await expect(
      page.getByRole("dialog").getByRole("button", { name: "Mark inactive" }),
    ).toBeVisible();
    await page
      .getByRole("dialog")
      .getByRole("button", { name: "Cancel" })
      .click();

    // Create a category, then a product in it.
    await page.goto("/admin/categories");
    await expect(async () => {
      await page.getByRole("button", { name: "New category" }).click();
      await expect(page.getByRole("dialog")).toBeVisible({ timeout: 1_000 });
    }).toPass({ timeout: 15_000 });
    await page.getByLabel(/Category name/).fill(categoryName);
    await page.getByRole("button", { name: "Save category" }).click();
    await expect(page.getByText("Category saved.")).toBeVisible();

    const slugRows: { slug: string }[] = await sql<{ slug: string }>(
      "select slug from categories where name = $1",
      [categoryName],
    );
    expect(slugRows).toHaveLength(1);
    const categorySlug: string = slugRows[0].slug;

    await page.goto("/admin/products/new");
    await expect(
      page.getByRole("heading", { name: "New product" }),
    ).toBeVisible();
    await waitForProductFormHydrated(page);
    await page.getByLabel(/Product name/).fill(productName);
    await page.getByLabel(/Price/).fill("555.50");
    await page.getByLabel(/Stock/).fill("3");
    await page
      .getByLabel(/Image reference/)
      .fill("src/assets/garments/garment-tee.svg");
    await page
      .getByLabel(/Description/)
      .fill("Created by the acceptance check.");
    const category: Locator = page.getByLabel(/Category/);
    await category.selectOption({ label: categoryName });
    await expect(category.locator("option:checked")).toHaveText(categoryName);
    await page.getByRole("button", { name: "Create product" }).click();
    await expect(page.getByText("Product created.")).toBeVisible({
      timeout: 15_000,
    });

    // Customer refresh sees the new category and product at the new price.
    await page.goto("/shop");
    await expect(
      page.getByRole("group", { name: "Filter by category" }),
    ).toContainText(categoryName);
    await expect(async () => {
      await page
        .getByRole("searchbox", { name: "Search products" })
        .fill(productName);
      await expect(page.locator("article")).toHaveCount(1, {
        timeout: 1_500,
      });
    }).toPass({ timeout: 15_000 });
    await expect(page.locator("article").first()).toContainText("₱555.50");
    await page.goto(`/shop?category=${categorySlug}`);
    await expect(page.locator("article").first()).toContainText(productName);
    await page.reload();
    await expect(page.locator("article").first()).toContainText(productName);

    // A category with products assigned cannot be deleted.
    await page.goto("/admin/categories");
    const categorySearch: Locator = page.getByLabel("Search categories");
    const deleteCategory: Locator = page.getByRole("button", {
      name: `Delete ${categoryName}`,
    });
    await expect(async () => {
      await categorySearch.fill(categoryName);
      await categorySearch.press("Enter");
      await expect(deleteCategory).toBeVisible({ timeout: 1_500 });
    }).toPass({ timeout: 15_000 });
    await deleteCategory.click();
    await page
      .getByRole("dialog")
      .getByRole("button", { name: "Delete category" })
      .click();
    await expect(
      page.getByRole("heading", { name: "Can't delete this category" }),
    ).toBeVisible();
    await expect(
      page.getByText(
        `${categoryName} has 1 product assigned. Move or delete those products before deleting the category.`,
      ),
    ).toBeVisible();
    await page
      .getByRole("dialog")
      .getByRole("button", { name: "Cancel" })
      .click();
  } finally {
    // Remove this check's records, including any crashed-run leftovers.
    await cleanupAcceptanceFixtures();
  }
});

/* -------------------------------------------------------------------------- */
/* 07                                                                         */
/* -------------------------------------------------------------------------- */

test("07 valid statuses save, invalid transitions fail, and cancel restores stock exactly once", async ({
  page,
}) => {
  test.setTimeout(150_000);
  const orderNumber: string = "GS-2026-0153";

  await signIn(page);
  const gridBefore: number = await productStock("grid-shell-jacket");
  const paceBefore: number = await productStock("pace-7-short");

  await openAdminOrder(page, orderNumber);
  await expect(page.getByText("Pending").first()).toBeVisible();

  // Valid one-step transition saves and survives a refresh.
  await expect(async () => {
    await page.getByRole("button", { name: "Advance to Confirmed" }).click();
    await expect(
      page.getByText("Order updated to Confirmed."),
    ).toBeVisible({ timeout: 1_000 });
  }).toPass({ timeout: 15_000 });
  await page.reload();
  await expect(page.getByText("Confirmed").first()).toBeVisible();
  await expect(
    page.getByRole("button", { name: "Advance to Preparing" }),
  ).toBeVisible();

  // Cancel restores each line exactly once.
  await expect(async () => {
    await page.getByRole("button", { name: "Cancel order" }).click();
    await expect(
      page.getByRole("heading", { name: "Cancel this order?" }),
    ).toBeVisible({ timeout: 1_000 });
  }).toPass({ timeout: 15_000 });
  await page
    .getByRole("dialog")
    .getByRole("button", { name: "Cancel order" })
    .click();
  await expect(page.getByText("Order cancelled.")).toBeVisible();
  expect(await productStock("grid-shell-jacket")).toBe(gridBefore + 1);
  expect(await productStock("pace-7-short")).toBe(paceBefore + 2);

  // Refresh must not restock a second time.
  await page.reload();
  await expect(page.getByText("This order is final.")).toBeVisible();
  await expect(
    page.getByRole("button", { name: "Cancel order" }),
  ).toHaveCount(0);
  expect(await productStock("grid-shell-jacket")).toBe(gridBefore + 1);
  expect(await productStock("pace-7-short")).toBe(paceBefore + 2);

  // Invalid transitions (skip/backward) are covered by the service suite:
  // src/server/shop/service.integration.test.ts · "moves through the legal
  // status chain and rejects backward or skipped moves".
});

/* -------------------------------------------------------------------------- */
/* 08                                                                         */
/* -------------------------------------------------------------------------- */

test("08 completed-order totals and unique-email customer counts match the underlying orders", async ({
  page,
}) => {
  const completedRows: OrderTotalRow[] = await sql<OrderTotalRow>(
    `select o.order_number,
            o.total_cents,
            coalesce(sum(oi.line_total_cents), 0)::int as line_total_cents
       from orders o
       left join order_items oi on oi.order_id = o.id
      where o.status = 'Completed'
      group by o.id
      order by o.order_number`,
  );
  expect(completedRows.length).toBeGreaterThan(0);
  for (const row of completedRows) {
    expect(row.total_cents).toBe(row.line_total_cents);
  }

  const uniqueRows: CountRow[] = await sql<CountRow>(
    "select count(distinct email_normalized)::int as count from orders",
  );
  const uniqueCustomers: number = uniqueRows[0].count;

  const diegoRows: CountRow[] = await sql<CountRow>(
    "select coalesce(sum(total_cents), 0)::int as count from orders where email_normalized = $1 and status = 'Completed'",
    ["diego.villanueva@example.com"],
  );
  const diegoCompleted: number = diegoRows[0].count;

  await signIn(page);
  await page.goto("/admin/customers");
  await expect(
    page.getByRole("heading", { name: "Customers" }),
  ).toBeVisible();
  await expect(
    page.getByText(`${uniqueCustomers} customers · derived from orders by normalised email`),
  ).toBeVisible();
  const diegoRow: Locator = page
    .locator("tr")
    .filter({ hasText: "diego.villanueva@example.com" });
  const nextPage: Locator = page.getByRole("button", { name: "Next" });
  const pageLabel: Locator = page.getByText(/^Page \d+ of \d+$/);
  let attempts: number = 0;
  while (
    (await diegoRow.count()) === 0 &&
    (await nextPage.isEnabled()) &&
    attempts < 10
  ) {
    const beforeLabel: string = await pageLabel.innerText();
    await expect(async () => {
      await nextPage.click();
      await expect(pageLabel).not.toHaveText(beforeLabel, {
        timeout: 1_000,
      });
    }).toPass({ timeout: 10_000 });
    attempts += 1;
  }
  await expect(diegoRow).toContainText("₱5,080.00");
  expect(diegoCompleted).toBe(508000);
});

/* -------------------------------------------------------------------------- */
/* 09                                                                         */
/* -------------------------------------------------------------------------- */

test("09 existing order prices and names survive product edits and persist", async ({
  page,
}) => {
  test.setTimeout(150_000);

  const before: SnapshotRow[] = await sql<SnapshotRow>(
    `select o.order_number, oi.snapshot_name, oi.snapshot_price_cents, oi.quantity
       from order_items oi
       join orders o on o.id = oi.order_id
      where o.order_number = $1
      order by oi.created_at, oi.id`,
    ["GS-2026-0148"],
  );
  expect(before.length).toBe(3);
  const productBefore: ProductStateRow = await productState("stance-pro-tee");

  try {
    await signIn(page);
    await page.goto("/admin/products");
    const search: Locator = page.getByLabel("Search products");
    const editStance: Locator = page.getByRole("link", {
      name: "Edit Stance Pro Tee",
    });
    await expect(async () => {
      await search.fill("Stance Pro Tee");
      await search.press("Enter");
      await expect(editStance).toBeVisible({ timeout: 1_500 });
    }).toPass({ timeout: 15_000 });
    await editStance.click();
    await expect(
      page.getByRole("heading", { name: "Edit product" }),
    ).toBeVisible();
    await waitForProductFormHydrated(page);
    await page.getByLabel(/Product name/).fill("Stance Pro Tee Renamed");
    await page.getByLabel(/Price/).fill("1999.00");
    await page.getByRole("button", { name: "Save product" }).click();
    await expect(page.getByText("Product saved.")).toBeVisible({
      timeout: 15_000,
    });

    // The admin order detail still renders the frozen snapshot.
    await openAdminOrder(page, "GS-2026-0148");
    await expect(
      page.getByText("Stance Pro Tee", { exact: true }).first(),
    ).toBeVisible();
    await expect(
      page.getByText("Stance Pro Tee Renamed"),
    ).toHaveCount(0);
    await expect(page.getByText("₱1,290.00").first()).toBeVisible();

    // A new DB connection (new client) sees the same snapshots.
    const after: SnapshotRow[] = await sql<SnapshotRow>(
      `select o.order_number, oi.snapshot_name, oi.snapshot_price_cents, oi.quantity
         from order_items oi
         join orders o on o.id = oi.order_id
        where o.order_number = $1
        order by oi.created_at, oi.id`,
      ["GS-2026-0148"],
    );
    expect(after).toEqual(before);

    // The product itself did change.
    const renamed: { name: string; price_cents: number }[] = await sql<{
      name: string;
      price_cents: number;
    }>("select name, price_cents from products where slug = $1", [
      "stance-pro-tee",
    ]);
    expect(renamed[0]).toEqual({
      name: "Stance Pro Tee Renamed",
      price_cents: 199900,
    });
  } finally {
    await sql("update products set name = $1, price_cents = $2 where slug = $3", [
      productBefore.name,
      productBefore.price_cents,
      "stance-pro-tee",
    ]);
  }
});

/* -------------------------------------------------------------------------- */
/* 10                                                                         */
/* -------------------------------------------------------------------------- */

type LayoutReport = {
  docScroll: number;
  docClient: number;
  bodyScroll: number;
  bodyClient: number;
  offenders: string[];
};

async function layoutReport(page: Page): Promise<LayoutReport> {
  return page.evaluate((): LayoutReport => {
    const doc: HTMLElement = document.documentElement;
    const body: HTMLElement = document.body;
    const viewport: number = doc.clientWidth;
    const offenders: string[] = [];
    const controls: HTMLElement[] = Array.from(
      document.querySelectorAll<HTMLElement>(
        "a[href], button, input, select, textarea",
      ),
    );

    for (const element of controls) {
      const style: CSSStyleDeclaration = getComputedStyle(element);
      if (
        style.display === "none" ||
        style.visibility === "hidden" ||
        Number(style.opacity) === 0
      ) {
        continue;
      }
      if (element.closest('[aria-hidden="true"]') !== null) continue;
      const rect: DOMRect = element.getBoundingClientRect();
      if (rect.width < 1 || rect.height < 1) continue;

      let ancestor: HTMLElement | null = element.parentElement;
      let inScroller: boolean = false;
      while (ancestor !== null) {
        const overflowX: string = getComputedStyle(ancestor).overflowX;
        if (overflowX === "auto" || overflowX === "scroll") {
          inScroller = true;
          break;
        }
        ancestor = ancestor.parentElement;
      }
      if (inScroller) continue;

      if (rect.left < -1 || rect.right > viewport + 1) {
        offenders.push(
          `${element.tagName.toLowerCase()} "${(element.textContent ?? "")
            .trim()
            .slice(0, 30)}" left=${Math.round(rect.left)} right=${Math.round(
            rect.right,
          )} viewport=${viewport}`,
        );
      }
    }

    return {
      docScroll: doc.scrollWidth,
      docClient: doc.clientWidth,
      bodyScroll: body.scrollWidth,
      bodyClient: body.clientWidth,
      offenders,
    };
  });
}

test("10 customer and admin screens work at 375 and 1280 with no horizontal scroll or console errors", async ({
  page,
}) => {
  test.setTimeout(180_000);

  const errors: string[] = [];
  page.on("pageerror", (error) => {
    errors.push(`pageerror: ${error.message}`);
  });
  page.on("console", (message) => {
    if (message.type() === "error") {
      errors.push(`console.error: ${message.text()}`);
    }
  });

  // A filled bag/checkout for the customer viewport sweep.
  await page.goto("/shop?category=training");
  await addOne(page, "Stance Pro Tee");

  await signIn(page);

  const customerRoutes: string[] = [
    "/",
    "/shop",
    "/shop/stance-pro-tee",
    "/bag",
    "/checkout",
  ];
  const adminRoutes: string[] = [
    "/admin",
    "/admin/products",
    "/admin/categories",
    "/admin/orders",
    "/admin/customers",
  ];

  for (const viewport of [
    { width: 375, height: 812 },
    { width: 1280, height: 900 },
  ]) {
    await page.setViewportSize(viewport);
    for (const route of customerRoutes) {
      await page.goto(route);
      await expect(page.locator("h1").first()).toBeVisible();
      await expect(page.locator("main").first()).toBeVisible();
      const report: LayoutReport = await layoutReport(page);
      expect.soft(report.docScroll, `${route} doc scroll @${viewport.width}`).toBeLessThanOrEqual(
        report.docClient + 1,
      );
      expect.soft(report.bodyScroll, `${route} body scroll @${viewport.width}`).toBeLessThanOrEqual(
        report.bodyClient + 1,
      );
      expect.soft(report.offenders, `${route} clipped controls @${viewport.width}`).toEqual([]);
    }
    for (const route of adminRoutes) {
      await page.goto(route);
      await expect(page.locator("h1").first()).toBeVisible();
      await expect(page.locator("main").first()).toBeVisible();
      const report: LayoutReport = await layoutReport(page);
      expect.soft(report.docScroll, `${route} doc scroll @${viewport.width}`).toBeLessThanOrEqual(
        report.docClient + 1,
      );
      expect.soft(report.bodyScroll, `${route} body scroll @${viewport.width}`).toBeLessThanOrEqual(
        report.bodyClient + 1,
      );
      expect.soft(report.offenders, `${route} clipped controls @${viewport.width}`).toEqual([]);
    }
  }

  expect(errors, `Console/page errors:\n${errors.join("\n")}`).toEqual([]);
});
