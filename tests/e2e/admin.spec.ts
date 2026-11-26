import { expect, test } from "@playwright/test";
import type { Locator, Page, Response as PlaywrightResponse } from "@playwright/test";

/**
 * Database-backed admin flows.
 *
 * Requires a migrated and seeded Postgres database, a dev server, and the
 * demo credentials exported to the Playwright process:
 *
 *   RUN_DB_TESTS=1 \
 *   ADMIN_DEMO_EMAIL=admin@example.test \
 *   ADMIN_DEMO_PASSWORD=… \
 *   npm run test:e2e
 *
 * `ADMIN_DEMO_PASSWORD` must be the plaintext demo password; the hashed form
 * cannot be typed into the login form. Without `RUN_DB_TESTS` or the
 * credentials the spec is skipped.
 */
const adminReady: boolean =
  process.env.RUN_DB_TESTS === "1" &&
  Boolean(process.env.ADMIN_DEMO_EMAIL) &&
  Boolean(process.env.ADMIN_DEMO_PASSWORD);

async function signIn(page: Page): Promise<void> {
  await page.goto("/admin/login");
  const signInButton: Locator = page.getByRole("button", {
    name: "Sign in",
    exact: true,
  });

  // The login page is server-rendered then hydrated. A submit click inside that
  // window runs the browser's native form submission, reloading the page and
  // discarding the typed credentials. Submitting empty fields is the safe
  // probe: once Solid's handler is attached it renders the client validation
  // banner instead of navigating. Retry until that banner appears.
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
 * Adds one in-stock product and places an order. Clicks after full-page gotos
 * are retried with their expected state so a pre-hydration click cannot hang.
 * Returns the product name and the created order number.
 */
async function buyFirstProduct(
  page: Page,
): Promise<{ productName: string; orderNumber: string }> {
  await page.goto("/shop");
  // The first card may be out of stock; pick one whose add button is enabled.
  const addableCard: Locator = page
    .locator('article:has(button:text-is("Add to bag"):enabled)')
    .first();
  await expect(addableCard).toBeVisible();
  const productName: string = (
    await addableCard.locator("h3").innerText()
  ).trim();

  const addButton: Locator = addableCard.getByRole("button", {
    name: "Add to bag",
    exact: true,
  });
  await expect(addButton).toBeEnabled();

  // Navigating away cancels the in-flight add, leaving the bag empty.
  await expect(async () => {
    const response: Promise<PlaywrightResponse> = page.waitForResponse(
      (candidate) =>
        /\/_server\/data\/addToCart-/.test(
          new URL(candidate.url()).pathname,
        ),
      { timeout: 5_000 },
    );
    await addButton.click();
    const added: PlaywrightResponse = await response;
    expect(added.ok()).toBe(true);
  }).toPass({ timeout: 25_000 });
  await expect(page.getByText(/added to bag/)).toBeVisible();

  await page.goto("/bag");
  await page.getByRole("link", { name: "Checkout" }).click();
  await expect(
    page.getByRole("heading", { name: "Checkout" }),
  ).toBeVisible();

  // The checkout form hydrates after render; an empty submit is the safe probe.
  const placeOrder: Locator = page.getByRole("button", { name: /Place order/ });
  await expect(async () => {
    await placeOrder.click();
    await expect(
      page.getByText("Check your details", { exact: true }),
    ).toBeVisible({ timeout: 1_000 });
  }).toPass({ timeout: 15_000 });

  await page.getByLabel(/Customer name/).fill("E2E Customer");
  await page.getByLabel(/Email address/).fill("e2e.customer@example.com");
  await page.getByLabel(/Contact number/).fill("+63 917 555 0148");
  await page
    .getByLabel(/Delivery address/)
    .fill("1 Ayala Avenue, Makati, Metro Manila");

  // The confirmation route loads the order through a server function.
  const orderResponse: Promise<PlaywrightResponse> = page.waitForResponse(
    (response) =>
      /\/_server\/data\/getOrderByNumber-/.test(
        new URL(response.url()).pathname,
      ),
  );
  await expect(async () => {
    const submitted: Promise<PlaywrightResponse> = page.waitForResponse(
      (candidate) =>
        /\/_server\/data\/checkout-/.test(
          new URL(candidate.url()).pathname,
        ),
      { timeout: 5_000 },
    );
    await placeOrder.click();
    await submitted;
  }).toPass({ timeout: 30_000 });
  await orderResponse;

  await expect(
    page.getByRole("heading", { name: "Order placed" }),
  ).toBeVisible();
  const orderNumber: string = (
    await page.getByText(/GS-\d{4}-\d{4,}/).first().innerText()
  ).trim();
  return { productName, orderNumber };
}

/**
 * Searches the admin products table and waits for the matching Edit link. The
 * search field is hydrated after a full-page goto; retry the fill + Enter until
 * the result row appears.
 */
async function searchAdminProducts(
  page: Page,
  term: string,
  productName: string,
): Promise<void> {
  const search: Locator = page.getByLabel("Search products");
  const edit: Locator = page.getByRole("link", {
    name: `Edit ${productName}`,
  });
  await expect(async () => {
    await search.fill(term);
    await search.press("Enter");
    await expect(edit).toBeVisible({ timeout: 1_500 });
  }).toPass({ timeout: 15_000 });
}

/** Opens a specific admin order by searching its exact number. */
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

/**
 * The product form is server-rendered and then hydrated. A `<select>` changed
 * inside that window dispatches `change` before Solid has attached the handler,
 * so `categoryId()` never updates and submit reports "Choose a category." even
 * though the DOM showed the choice.
 *
 * Toggle a state-driven control until its `aria-pressed` flips: that proves the
 * form's handlers are live (the visibility chips sit below the select, so
 * hydration has reached it by then). No fixed sleeps.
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

test.describe("admin flows", () => {
  test.describe.configure({ mode: "serial" });

  test.skip(
    !adminReady,
    "Requires the seeded database and ADMIN_DEMO_EMAIL / ADMIN_DEMO_PASSWORD (RUN_DB_TESTS=1).",
  );

  test("login, create, edit, and delete a product", async ({ page }) => {
    await signIn(page);

    const stamp: string = Date.now().toString().slice(-6);
    const productName: string = `E2E Tee ${stamp}`;

    await page.goto("/admin/products/new");
    await expect(
      page.getByRole("heading", { name: "New product" }),
    ).toBeVisible();

    // Fill the text fields first and choose the controlled category select
    // last, after a real state change proves the form is interactive.
    await waitForProductFormHydrated(page);

    await page.getByLabel(/Product name/).fill(productName);
    await page.getByLabel(/Price/).fill("1290.00");
    await page.getByLabel(/Stock/).fill("5");
    await page
      .getByLabel(/Image reference/)
      .fill("src/assets/garments/garment-tee.svg");
    await page
      .getByLabel(/Description/)
      .fill("Created by the Playwright product flow.");

    const category: Locator = page.getByLabel(/Category/);
    await category.selectOption({ label: "Training" });
    const categoryValue: string = await category.inputValue();
    expect(categoryValue).not.toBe("");
    await expect(category.locator("option:checked")).toHaveText("Training");

    // A re-render writes `categoryId()` back into the select. If the change
    // event was lost before hydration, the placeholder returns here instead of
    // only surfacing as a validation error after submit.
    const activeToggle: Locator = page.getByRole("button", {
      name: "Active",
      exact: true,
    });
    const inactiveToggle: Locator = page.getByRole("button", {
      name: "Inactive",
      exact: true,
    });
    await inactiveToggle.click();
    await expect(inactiveToggle).toHaveAttribute("aria-pressed", "true");
    await expect(category).toHaveValue(categoryValue);
    await activeToggle.click();
    await expect(activeToggle).toHaveAttribute("aria-pressed", "true");
    await expect(category).toHaveValue(categoryValue);

    await expect(
      page.getByRole("alert").filter({ hasText: "Choose a category." }),
    ).toHaveCount(0);

    await page.getByRole("button", { name: "Create product" }).click();

    await expect(page.getByText("Product created.")).toBeVisible({
      timeout: 15_000,
    });
    await expect(page.getByRole("heading", { name: "Products" })).toBeVisible();

    await searchAdminProducts(page, productName, productName);
    await page.getByRole("link", { name: `Edit ${productName}` }).click();

    await expect(
      page.getByRole("heading", { name: "Edit product" }),
    ).toBeVisible();
    await waitForProductFormHydrated(page);
    await page.getByLabel(/Product name/).fill(`${productName} edited`);
    await page.getByRole("button", { name: "Save product" }).click();

    await expect(page.getByText("Product saved.")).toBeVisible();
    await searchAdminProducts(
      page,
      `${productName} edited`,
      `${productName} edited`,
    );
    await page
      .getByRole("link", { name: `Edit ${productName} edited` })
      .click();
    await expect(
      page.getByRole("heading", { name: "Edit product" }),
    ).toBeVisible();
    await waitForProductFormHydrated(page);

    await page.getByRole("button", { name: "Delete product" }).click();
    await expect(
      page.getByRole("heading", { name: "Delete product?" }),
    ).toBeVisible();
    await page
      .getByRole("dialog")
      .getByRole("button", { name: "Delete product" })
      .click();

    await expect(page.getByText("Product deleted.")).toBeVisible();
  });

  test("advance and cancel an order, and block deleting its product", async ({
    page,
  }) => {
    const { productName, orderNumber }: {
      productName: string;
      orderNumber: string;
    } = await buyFirstProduct(page);
    await signIn(page);

    await page.goto("/admin/products");
    await searchAdminProducts(page, productName, productName);
    await page
      .getByRole("link", { name: `Edit ${productName}` })
      .click();
    await expect(
      page.getByRole("heading", { name: "Edit product" }),
    ).toBeVisible();
    await waitForProductFormHydrated(page);

    await page.getByRole("button", { name: "Delete product" }).click();
    await expect(
      page.getByRole("heading", { name: "Can't delete this product" }),
    ).toBeVisible();
    await page
      .getByRole("dialog")
      .getByRole("button", { name: "Cancel" })
      .click();

    await openAdminOrder(page, orderNumber);
    await expect(async () => {
      await page.getByRole("button", { name: "Advance to Confirmed" }).click();
      await expect(
        page.getByText("Order updated to Confirmed."),
      ).toBeVisible({ timeout: 1_000 });
    }).toPass({ timeout: 15_000 });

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
  });
});
