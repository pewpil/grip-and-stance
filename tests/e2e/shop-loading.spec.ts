import { expect, test } from "@playwright/test";
import type { Locator, Route } from "@playwright/test";

test("shop loading keeps PL4 chrome and the host grid", async ({ page }) => {
  let releaseListProducts: (() => void) | undefined;
  const listProductsGate: Promise<void> = new Promise<void>((resolve) => {
    releaseListProducts = resolve;
  });

  await page.route("**/_server/data/listProducts-*", async (route: Route) => {
    await listProductsGate;
    await route.continue();
  });

  try {
    await page.setViewportSize({ width: 1280, height: 900 });
    await page.goto("/");
    // Let hydration attach the router so the click is a client navigation.
    await page.waitForLoadState("networkidle");
    await page.getByRole("link", { name: "New", exact: true }).first().click();

    const skeleton: Locator = page.locator("section[aria-busy='true']");
    await expect(skeleton).toBeVisible();

    await expect(
      page.getByRole("navigation", { name: "Breadcrumb" }),
    ).toBeVisible();
    await expect(
      page.getByRole("heading", { name: "Shop all" }),
    ).toBeVisible();

    const filterBar: Locator = page.locator(
      "section[aria-label='Filter products']",
    );
    await expect(filterBar).toBeVisible();
    await expect(
      filterBar.getByRole("button", { name: "All", exact: true }),
    ).toBeVisible();
    await expect(
      filterBar.getByRole("button", { name: "Training", exact: true }),
    ).toBeVisible();
    await expect(
      filterBar.getByRole("button", { name: "Running", exact: true }),
    ).toBeVisible();
    await expect(
      filterBar.getByRole("button", { name: "Court", exact: true }),
    ).toBeVisible();

    await expect(
      page.getByText(/^Showing \d+ of \d+ products/),
    ).toHaveCount(0);
    await expect(page.getByText(/^\d+ products$/)).toHaveCount(0);

    const loadingGridMargin: string = await skeleton
      .locator("..")
      .evaluate((element) => getComputedStyle(element).marginTop);
    expect(loadingGridMargin).toBe("56px");

    const grid: Locator = page.locator("section[aria-busy='true'] > div");
    const card: Locator = grid.locator(":scope > div").first();
    const bars: Locator = card.locator(":scope > span").nth(1);

    /** The rendered column count of the skeleton grid. */
    const columns = async (): Promise<number> =>
      grid.evaluate(
        (element) =>
          getComputedStyle(element).gridTemplateColumns.split(" ").length,
      );

    await expect.poll(columns).toBe(3);

    const desktopGap: { row: string; column: string } = await grid.evaluate(
      (element) => {
        const computed: CSSStyleDeclaration = getComputedStyle(element);
        return { row: computed.rowGap, column: computed.columnGap };
      },
    );
    expect(desktopGap).toEqual({ row: "24px", column: "24px" });
    await expect(card).toHaveCSS("height", "604px");
    await expect(bars).toHaveCSS("height", "106px");

    await page.setViewportSize({ width: 1440, height: 900 });
    await expect.poll(columns).toBe(4);

    await page.setViewportSize({ width: 390, height: 844 });
    await expect.poll(columns).toBe(2);

    const mobileGap: { row: string; column: string } = await grid.evaluate(
      (element) => {
        const computed: CSSStyleDeclaration = getComputedStyle(element);
        return { row: computed.rowGap, column: computed.columnGap };
      },
    );
    expect(mobileGap).toEqual({ row: "16px", column: "16px" });
    await expect(card).toHaveCSS("height", "377px");
    await expect(bars).toHaveCSS("height", "92px");

    await page.setViewportSize({ width: 320, height: 844 });
    await expect.poll(columns).toBe(1);
  } finally {
    releaseListProducts?.();
  }
});
