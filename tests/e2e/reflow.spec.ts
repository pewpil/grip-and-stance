import { expect, test } from '@playwright/test';
import type { Route } from '@playwright/test';

type FeaturedSkeletonMetrics = {
  columns: string;
  rowGap: string;
  columnGap: string;
  width: number;
  height: number;
  rows: Array<{ y: number; h: number; w: number }>;
};

type FeaturedCardMetrics = {
  width: number;
  height: number;
  rowGap: string;
  columnGap: string;
  cards: Array<{
    y: number;
    w: number;
    h: number;
    nameH: number;
    nameOverflows: boolean;
    ctaH: number;
  }>;
};

type LoadedFeaturedCardMetrics = {
  y: number;
  w: number;
  h: number;
  nameH: number;
};

type LoadedFeaturedMetrics = {
  width: number;
  height: number;
  rowGap: string;
  columnGap: string;
  cards: LoadedFeaturedCardMetrics[];
};

test('expanded footer contact details stay 176 high on mobile', async ({ page }) => {
  await page.setViewportSize({ width: 390, height: 844 });
  await page.goto('/');

  const contact = page
    .locator('footer details')
    .filter({ hasText: 'Contact' });
  const rows = contact.locator(':scope > ul > li');

  await expect(rows).toHaveCount(3);

  const summary = contact.locator('summary');
  let contentHeight = (await summary.boundingBox())?.height ?? 0;
  for (let index = 0; index < 3; index += 1) {
    contentHeight += (await rows.nth(index).boundingBox())?.height ?? 0;
  }
  expect(contentHeight).toBe(176);

  await expect(
    page.locator('footer p:visible', {
      hasText: 'Sample details are placeholders.',
    }),
  ).toHaveCount(1);
  await expect(
    contact.locator('ul').getByText('Sample details are placeholders.'),
  ).toHaveCount(0);
});

test('landing featured grid uses a 24 px row gap and 16 px column gap on mobile', async ({
  page,
}) => {
  await page.setViewportSize({ width: 390, height: 844 });
  await page.goto('/');

  const featured = page.locator('main section').filter({
    has: page.getByRole('heading', { name: 'New this week' }),
  });
  const grid = featured
    .locator('div')
    .filter({ has: page.locator('article') })
    .first();

  const gaps: { row: string; column: string } = await grid.evaluate(
    (element) => {
      const computed: CSSStyleDeclaration = getComputedStyle(element);
      return { row: computed.rowGap, column: computed.columnGap };
    },
  );
  expect(gaps).toEqual({ row: '24px', column: '16px' });
});

test('loaded mobile landing cards stay 163 × 377 with a 24 px name row', async ({
  page,
}) => {
  // 405 px gives the design's 342 px mobile content box in Chromium with
  // classic scrollbars (15 px reserved by scrollbar-gutter: stable).
  await page.setViewportSize({ width: 405, height: 900 });
  await page.goto('/');
  await expect(
    page.getByRole('heading', { name: 'New this week' }),
  ).toBeVisible();
  await page.waitForLoadState('networkidle');

  const cards = page
    .locator('main section')
    .filter({ has: page.getByRole('heading', { name: 'New this week' }) })
    .locator('article');
  await expect(cards).toHaveCount(4);

  const metrics: FeaturedCardMetrics = await cards
    .first()
    .locator('..')
    .evaluate((element) => {
      const gridBox: DOMRect = element.getBoundingClientRect();
      const computed: CSSStyleDeclaration = getComputedStyle(element);

      return {
        width: Math.round(gridBox.width),
        height: Math.round(gridBox.height),
        rowGap: computed.rowGap,
        columnGap: computed.columnGap,
        cards: [...element.children].map((card) => {
          const cardBox: DOMRect = card.getBoundingClientRect();
          const heading: HTMLElement | null = card.querySelector('h3');
          const headingBox: DOMRect | undefined =
            heading?.getBoundingClientRect();
          const cta: Element | undefined = [...card.children].find(
            (child: Element) =>
              (child.tagName === 'A' || child.tagName === 'BUTTON') &&
              child !== card.querySelector('h3 > a'),
          );
          const ctaBox: DOMRect | undefined = cta?.getBoundingClientRect();

          return {
            y: Math.round(cardBox.y - gridBox.y),
            w: Math.round(cardBox.width),
            h: Math.round(cardBox.height),
            nameH: headingBox ? Math.round(headingBox.height) : 0,
            nameOverflows: heading
              ? heading.scrollWidth > heading.clientWidth
              : false,
            ctaH: ctaBox ? Math.round(ctaBox.height) : 0,
          };
        }),
      };
    });

  expect(metrics.width).toBe(342);
  expect(metrics.height).toBe(778);
  expect(metrics.rowGap).toBe('24px');
  expect(metrics.columnGap).toBe('16px');
  expect(metrics.cards.map((card) => card.y)).toEqual([0, 0, 401, 401]);
  expect(metrics.cards.map((card) => card.w)).toEqual([163, 163, 163, 163]);
  expect(metrics.cards.map((card) => card.h)).toEqual([377, 377, 377, 377]);
  expect(metrics.cards.map((card) => card.nameH)).toEqual([24, 24, 24, 24]);
  expect(metrics.cards.some((card) => card.nameOverflows)).toBe(false);
  expect(metrics.cards.map((card) => card.ctaH)).toEqual([44, 44, 44, 44]);
});

test('featured skeleton keeps the 778 px mobile band and 401 px second row', async ({
  page,
}) => {
  let releaseListProducts: (() => void) | undefined;
  const listProductsGate: Promise<void> = new Promise<void>((resolve) => {
    releaseListProducts = resolve;
  });

  await page.route('**/_server/data/listProducts-*', async (route: Route) => {
    await listProductsGate;
    await route.continue();
  });

  try {
    // Chromium with classic scrollbars keeps 342 px of content at 405 px,
    // which is the design's 390 px mobile frame minus its 24 px page padding.
    await page.setViewportSize({ width: 405, height: 844 });
    await page.goto('/shop');
    // Let hydration attach the router so the click is a client navigation.
    await page.waitForLoadState('networkidle');
    await page
      .getByRole('link', { name: /Grip & Stance/i })
      .first()
      .click();
    await expect(
      page.getByRole('heading', { name: 'New this week' }),
    ).toBeVisible();

    const skeleton = page.locator("section[aria-busy='true']");
    await expect(skeleton).toBeVisible();

    const metrics: FeaturedSkeletonMetrics = await skeleton
      .locator(':scope > div')
      .evaluate((element) => {
        const computed: CSSStyleDeclaration = getComputedStyle(element);
        const box: DOMRect = element.getBoundingClientRect();
        return {
          columns: computed.gridTemplateColumns,
          rowGap: computed.rowGap,
          columnGap: computed.columnGap,
          width: Math.round(box.width),
          height: Math.round(box.height),
          rows: [...element.children].map((child) => {
            const childBox: DOMRect = child.getBoundingClientRect();
            return {
              y: Math.round(childBox.y - box.y),
              h: Math.round(childBox.height),
              w: Math.round(childBox.width),
            };
          }),
        };
      });

    expect(metrics.width).toBe(342);
    expect(metrics.columns.split(' ').length).toBe(2);
    expect(metrics.rowGap).toBe('24px');
    expect(metrics.columnGap).toBe('16px');
    expect(metrics.height).toBe(778);
    expect(metrics.rows.map((row) => row.y)).toEqual([0, 0, 401, 401]);
    expect(metrics.rows.map((row) => row.h)).toEqual([377, 377, 377, 377]);
    expect(metrics.rows.map((row) => row.w)).toEqual([163, 163, 163, 163]);
  } finally {
    releaseListProducts?.();
  }
});

test('loaded featured cards keep the 377 px card and 778 px band on mobile', async ({
  page,
}) => {
  // Same scrollbar compensation as the skeleton test: 405 px viewport leaves
  // 342 px of content, the design's 2 × 163 px cards plus the 16 px gutter.
  await page.setViewportSize({ width: 405, height: 844 });
  await page.goto('/');
  await expect(
    page.getByRole('heading', { name: 'New this week' }),
  ).toBeVisible();

  const featured = page.locator('main section').filter({
    has: page.getByRole('heading', { name: 'New this week' }),
  });
  const grid = featured
    .locator('div')
    .filter({ has: page.locator('article') })
    .first();

  await expect(grid.locator('article')).toHaveCount(4);

  const metrics: LoadedFeaturedMetrics = await grid.evaluate((element) => {
    const box: DOMRect = element.getBoundingClientRect();
    const computed: CSSStyleDeclaration = getComputedStyle(element);
    return {
      width: Math.round(box.width),
      height: Math.round(box.height),
      rowGap: computed.rowGap,
      columnGap: computed.columnGap,
      cards: [...element.children].map((child) => {
        const cardBox: DOMRect = child.getBoundingClientRect();
        const name: Element | null = child.querySelector('h3');
        return {
          y: Math.round(cardBox.y - box.y),
          w: Math.round(cardBox.width),
          h: Math.round(cardBox.height),
          nameH: Math.round(name?.getBoundingClientRect().height ?? 0),
        };
      }),
    };
  });

  expect(metrics.width).toBe(342);
  expect(metrics.height).toBe(778);
  expect(metrics.rowGap).toBe('24px');
  expect(metrics.columnGap).toBe('16px');
  expect(metrics.cards.map((card) => card.y)).toEqual([0, 0, 401, 401]);
  expect(metrics.cards.map((card) => card.w)).toEqual([163, 163, 163, 163]);
  expect(metrics.cards.map((card) => card.h)).toEqual([377, 377, 377, 377]);
  expect(metrics.cards.map((card) => card.nameH)).toEqual([24, 24, 24, 24]);
});
