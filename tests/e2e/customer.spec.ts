import { expect, test } from "@playwright/test";
import type { Locator, Response as PlaywrightResponse } from "@playwright/test";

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

    // The first product in the grid may be out of stock ("Out of stock" badge,
    // disabled add button); pick the first card that can actually be added.
    const addableCard: Locator = page
      .locator('article:has(button:text-is("Add to bag"):enabled)')
      .first();
    await expect(addableCard).toBeVisible();

    const addButton: Locator = addableCard.getByRole("button", {
      name: "Add to bag",
      exact: true,
    });
    await expect(addButton).toBeEnabled();

    // Navigating away immediately cancels the in-flight server-function
    // request, leaving the bag empty. Retry the click with its response so a
    // pre-hydration click cannot hang the wait.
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
    await expect(
      page.getByRole("heading", { name: "Your bag", exact: true }),
    ).toBeVisible();
    await expect(page.getByRole("link", { name: "Checkout" })).toBeVisible();

    await page.getByRole("link", { name: "Checkout" }).click();
    await expect(
      page.getByRole("heading", { name: "Checkout" }),
    ).toBeVisible();

    // The checkout form hydrates after render; an empty submit is the safe
    // probe (the client validation banner instead of a native navigation).
    const placeOrder: Locator = page.getByRole("button", { name: /Place order/ });
    await expect(async () => {
      await placeOrder.click();
      await expect(
        page.getByText("Check your details", { exact: true }),
      ).toBeVisible({ timeout: 1_000 });
    }).toPass({ timeout: 15_000 });

    await page.getByLabel(/Customer name/).fill("Ada Reyes");
    await page.getByLabel(/Email address/).fill("ada.reyes@example.com");
    await page.getByLabel(/Contact number/).fill("+63 917 555 0148");
    await page
      .getByLabel(/Delivery address/)
      .fill("1 Ayala Avenue, Makati, Metro Manila");

    // The confirmation route resolves its order through a server function and
    // shows "Checking your order" until that answers; wait for the response so
    // a slow dev-server round trip is not mistaken for a broken flow.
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
    await expect(page.getByText(/^GS-\d{4}-\d{4,}$/)).toBeVisible();
  });
});
