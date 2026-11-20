import { expect, test } from "@playwright/test";
import type { Locator, Page } from "@playwright/test";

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
  await page
    .getByLabel(/Email address/)
    .fill(process.env.ADMIN_DEMO_EMAIL ?? "");
  await page.getByLabel(/Password/).fill(process.env.ADMIN_DEMO_PASSWORD ?? "");
  await page.getByRole("button", { name: "Sign in" }).click();
  await expect(
    page.getByRole("heading", { name: "Overview" }),
  ).toBeVisible();
}

async function buyFirstProduct(page: Page): Promise<string> {
  await page.goto("/shop");
  const firstCard: Locator = page.locator("article").first();
  await expect(firstCard).toBeVisible();
  const name: string = (await firstCard.locator("h3").innerText()).trim();

  await firstCard.getByRole("button", { name: "Add to bag" }).click();
  await page.goto("/bag");
  await page.getByRole("link", { name: "Checkout" }).click();

  await page.getByLabel(/Customer name/).fill("E2E Customer");
  await page.getByLabel(/Email address/).fill("e2e.customer@example.com");
  await page.getByLabel(/Contact number/).fill("+63 917 555 0148");
  await page
    .getByLabel(/Delivery address/)
    .fill("1 Ayala Avenue, Makati, Metro Manila");
  await page.getByRole("button", { name: /Place order/ }).click();

  await expect(
    page.getByRole("heading", { name: "Order placed" }),
  ).toBeVisible();
  return name;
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

    await page.getByLabel(/Product name/).fill(productName);
    await page
      .getByLabel(/Category/)
      .selectOption({ index: 1 });
    await page.getByLabel(/Price/).fill("1290.00");
    await page.getByLabel(/Stock/).fill("5");
    await page
      .getByLabel(/Image reference/)
      .fill("src/assets/garments/garment-tee.svg");
    await page
      .getByLabel(/Description/)
      .fill("Created by the Playwright product flow.");
    await page.getByRole("button", { name: "Create product" }).click();

    await expect(page.getByText("Product created.")).toBeVisible();
    await expect(page.getByRole("heading", { name: "Products" })).toBeVisible();

    const search: Locator = page.getByLabel("Search products");
    await search.fill(productName);
    await search.press("Enter");
    await page.getByRole("link", { name: `Edit ${productName}` }).click();

    await expect(
      page.getByRole("heading", { name: "Edit product" }),
    ).toBeVisible();
    await page.getByLabel(/Product name/).fill(`${productName} edited`);
    await page.getByRole("button", { name: "Save product" }).click();

    await expect(page.getByText("Product saved.")).toBeVisible();
    await search.fill(`${productName} edited`);
    await search.press("Enter");
    await page
      .getByRole("link", { name: `Edit ${productName} edited` })
      .click();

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
    const productName: string = await buyFirstProduct(page);
    await signIn(page);

    await page.goto("/admin/products");
    const productSearch: Locator = page.getByLabel("Search products");
    await productSearch.fill(productName);
    await productSearch.press("Enter");
    await page
      .getByRole("link", { name: `Edit ${productName}` })
      .click();

    await page.getByRole("button", { name: "Delete product" }).click();
    await expect(
      page.getByRole("heading", { name: "Can't delete this product" }),
    ).toBeVisible();
    await page
      .getByRole("dialog")
      .getByRole("button", { name: "Cancel" })
      .click();

    await page.goto("/admin/orders");
    await page
      .getByRole("link", { name: /View order/ })
      .first()
      .click();

    await expect(page.getByRole("heading", { name: /^GS-/ })).toBeVisible();
    await page.getByRole("button", { name: "Advance to Confirmed" }).click();
    await expect(page.getByText("Order updated to Confirmed.")).toBeVisible();

    await page.getByRole("button", { name: "Cancel order" }).click();
    await expect(
      page.getByRole("heading", { name: "Cancel this order?" }),
    ).toBeVisible();
    await page
      .getByRole("dialog")
      .getByRole("button", { name: "Cancel order" })
      .click();
    await expect(page.getByText("Order cancelled.")).toBeVisible();
  });
});
