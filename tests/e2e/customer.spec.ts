import { expect, test } from "@playwright/test";
import type { Locator } from "@playwright/test";

/**
 * Database-backed customer flow.
 *
 * Requires a migrated and seeded Postgres database (`npm run db:deploy` and
 * `npm run db:seed`) plus a running dev server. Run with:
 *
 *   RUN_DB_TESTS=1 npm run test:e2e
 *
 * Without `RUN_DB_TESTS` the spec is skipped so unit/build verification works
 * on machines where the database is unavailable.
 */
test.describe("customer purchase", () => {
  test.skip(
    process.env.RUN_DB_TESTS !== "1",
    "Requires the seeded shop database (RUN_DB_TESTS=1).",
  );

  test("listing to bag to checkout to confirmation", async ({ page }) => {
    await page.goto("/shop");
    await expect(
      page.getByRole("heading", { name: "Shop all" }),
    ).toBeVisible();

    const firstCard: Locator = page.locator("article").first();
    await expect(firstCard).toBeVisible();
    await firstCard.getByRole("button", { name: "Add to bag" }).click();

    await page.goto("/bag");
    await expect(
      page.getByRole("heading", { name: "Your bag" }),
    ).toBeVisible();
    await expect(page.getByRole("link", { name: "Checkout" })).toBeVisible();

    await page.getByRole("link", { name: "Checkout" }).click();
    await expect(
      page.getByRole("heading", { name: "Checkout" }),
    ).toBeVisible();

    await page.getByLabel(/Customer name/).fill("Ada Reyes");
    await page.getByLabel(/Email address/).fill("ada.reyes@example.com");
    await page.getByLabel(/Contact number/).fill("+63 917 555 0148");
    await page
      .getByLabel(/Delivery address/)
      .fill("1 Ayala Avenue, Makati, Metro Manila");

    await page.getByRole("button", { name: /Place order/ }).click();

    await expect(
      page.getByRole("heading", { name: "Order placed" }),
    ).toBeVisible();
    await expect(page.getByText(/^GS-\d{4}-\d{4,}$/)).toBeVisible();
  });
});
