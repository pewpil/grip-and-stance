/**
 * Postgres integration tests — skipped unless a real test database is ready.
 *
 *   DATABASE_URL="postgresql://…/grip_and_stance_test" npm run db:deploy
 *   DATABASE_URL="postgresql://…/grip_and_stance_test" npm run db:seed
 *   RUN_DB_TESTS=1 DATABASE_URL="postgresql://…/grip_and_stance_test" npm test
 *
 * These cases mutate stock and orders. Never point them at production data.
 * CI/Postgres setup is a follow-up for devops; this suite has NOT been run in
 * an environment without Postgres (local Postgres was unavailable).
 */
import 'dotenv/config';

import { randomUUID } from 'node:crypto';
import { afterAll, beforeAll, describe, expect, it } from 'vitest';
import { commitEventResponse, createRequestEvent } from '@solidjs/web';
import type { RequestEventLocals, ResponseStub } from '@solidjs/web';
import { provideRequestEvent } from '@solidjs/web/storage';
import type {
  AdminCustomerView,
  AdminLoginResult,
  AdminOrderStatusResult,
  AdminOverview,
  CheckoutResult,
  OrderView,
  ProductDetailResult,
  ProductListResult,
  ProductView,
} from '../../lib/shop/contract';
import type { CartCookieLine } from './cart';

const enabled: boolean = process.env.RUN_DB_TESTS === '1' && Boolean(process.env.DATABASE_URL);

type ServiceModule = typeof import('./service');
type CartSessionModule = typeof import('./cart-session');
type DbModule = typeof import('../db');

type RequestResult<T> = { result: T; cookie: string | null };

type ProductRow = {
  id: string;
  name: string;
  priceCents: number;
  stock: number;
} | null;

type StoredOrderRow = {
  items: { snapshotName: string; snapshotPriceCents: number }[];
} | null;

const createdOrderIds: string[] = [];
let originalProduct: {
  id: string;
  name: string;
  priceCents: number;
  stock: number;
} | null = null;
let service: ServiceModule;
let cartSession: CartSessionModule;
let db: DbModule['db'];
let adminCookie: string | null = null;

async function run<T>(
  cookie: string | null,
  handler: () => Promise<T>,
): Promise<RequestResult<T>> {
  const event: { request: Request; locals: RequestEventLocals; response: ResponseStub } = createRequestEvent(
    new Request('http://localhost/test', {
      headers: cookie ? { cookie } : undefined,
    }),
  );
  return provideRequestEvent(event, async () => {
    const result: Awaited<T> = await handler();
    const response: Response = commitEventResponse(new Response('ok'), event);
    const pairs: string[] = response.headers
      .getSetCookie()
      .filter((value) => value.startsWith('session='));
    return {
      result,
      cookie: pairs.length > 0 ? pairs[pairs.length - 1].split(';')[0] : cookie,
    };
  });
}

const checkoutInput: (overrides?: Record<string, unknown>) => { name: string; email: string; contact: string; address: string; paymentMethod: 'ewallet'; notes: string; } = (overrides: Record<string, unknown> = {}) => ({
  name: 'Integration Shopper',
  email: 'Integration.Shopper@Example.com',
  contact: '+63 917 000 0000',
  address: '1 Test Street, Quezon City',
  paymentMethod: 'ewallet' as const,
  notes: 'Integration test order.',
  ...overrides,
});

async function seedCart(
  productId: string,
  priceCents: number,
  quantity: number,
): Promise<string | null> {
  const seeded: RequestResult<void> = await run<void>(null, () =>
    cartSession.writeCartSession([
      { productId, quantity, priceAtAddCents: priceCents },
    ]),
  );
  return seeded.cookie;
}

describe.skipIf(!enabled)('shop service against Postgres', () => {
  beforeAll(async () => {
    process.env.SESSION_SECRET =
      process.env.SESSION_SECRET ?? 'integration-test-secret-value-32-chars';
    process.env.ADMIN_DEMO_EMAIL = 'integration-admin@gripandstance.demo';
    process.env.ADMIN_DEMO_PASSWORD = 'integration-demo-password';

    service = await import('./service');
    cartSession = await import('./cart-session');
    ({ db } = await import('../db'));

    const product: ProductRow = await db.product.findFirst({
      where: { active: true, stock: { gte: 10 } },
      orderBy: { createdAt: 'asc' },
    });
    if (!product) throw new Error('Seed the test database before running this suite.');
    originalProduct = {
      id: product.id,
      name: product.name,
      priceCents: product.priceCents,
      stock: product.stock,
    };

    const login: RequestResult<AdminLoginResult> = await run<AdminLoginResult>(null, () =>
      service.adminLogin({
        email: 'integration-admin@gripandstance.demo',
        password: 'integration-demo-password',
      }),
    );
    expect(login.result.ok).toBe(true);
    adminCookie = login.cookie;
  }, 30_000);

  afterAll(async () => {
    if (!db) return;
    if (createdOrderIds.length > 0) {
      await db.orderItem.deleteMany({ where: { orderId: { in: createdOrderIds } } });
      await db.order.deleteMany({ where: { id: { in: createdOrderIds } } });
    }
    if (originalProduct) {
      await db.product.update({
        where: { id: originalProduct.id },
        data: {
          name: originalProduct.name,
          priceCents: originalProduct.priceCents,
          stock: originalProduct.stock,
        },
      });
    }
    await db.$disconnect();
  }, 30_000);

  it('lists only active products with related products', async () => {
    const listing: ProductListResult = await service.listProducts({ sort: 'price-asc' });
    expect(listing.items.length).toBeGreaterThan(0);
    expect(listing.items.every((item) => item.active)).toBe(true);
    expect(listing.categories.every((category) => category.productCount > 0)).toBe(true);

    const first: ProductView = listing.items[0];
    const detail: ProductDetailResult | null = await service.getProductBySlug(first.slug);
    expect(detail?.product.slug).toBe(first.slug);
    expect(detail?.related.every((item) => item.id !== first.id)).toBe(true);
    expect(detail?.related.every((item) => item.active)).toBe(true);
    expect((detail?.related.length ?? 0) <= 3).toBe(true);
  });

  it('creates an order, snapshots items, decrements stock, and clears the cart', async () => {
    if (!originalProduct) throw new Error('No product prepared.');
    const cartCookie: string | null = await seedCart(
      originalProduct.id,
      originalProduct.priceCents,
      2,
    );

    const placed: RequestResult<CheckoutResult> = await run<CheckoutResult>(cartCookie, () =>
      service.checkout(checkoutInput()),
    );
    expect(placed.result.ok).toBe(true);
    if (!placed.result.ok) throw new Error('checkout failed');

    const order: OrderView = placed.result.order;
    createdOrderIds.push(order.id);

    expect(order.status).toBe('Pending');
    expect(order.totalCents).toBe(originalProduct.priceCents * 2);
    expect(order.items[0]).toMatchObject({
      productId: originalProduct.id,
      name: originalProduct.name,
      quantity: 2,
      unitPriceCents: originalProduct.priceCents,
    });

    const afterOrder: ProductRow = await db.product.findUnique({ where: { id: originalProduct.id } });
    expect(afterOrder?.stock).toBe(originalProduct.stock - 2);

    const cleared: RequestResult<CartCookieLine[]> = await run<CartCookieLine[]>(placed.cookie, () => cartSession.readCartSession());
    expect(cleared.result).toEqual([]);

    // Confirmation is readable only with the signed checkout session.
    const ownRead: RequestResult<OrderView | null> = await run<OrderView | null>(placed.cookie, () =>
      service.getOrderByNumber(order.orderNumber),
    );
    expect(ownRead.result?.id).toBe(order.id);
    const anonymousRead: RequestResult<OrderView | null> = await run<OrderView | null>(null, () =>
      service.getOrderByNumber(order.orderNumber),
    );
    expect(anonymousRead.result).toBeNull();
  }, 30_000);

  it('returns the same order for a repeated idempotency key', async () => {
    if (!originalProduct) throw new Error('No product prepared.');
    const key: `${string}-${string}-${string}-${string}-${string}` = randomUUID();
    const cartCookie: string | null = await seedCart(
      originalProduct.id,
      originalProduct.priceCents,
      1,
    );

    const first: RequestResult<CheckoutResult> = await run<CheckoutResult>(cartCookie, () =>
      service.checkout(checkoutInput({ idempotencyKey: key })),
    );
    expect(first.result.ok).toBe(true);
    if (!first.result.ok) throw new Error('first checkout failed');
    createdOrderIds.push(first.result.order.id);

    const stockAfterFirst: number | undefined = (
      await db.product.findUnique({ where: { id: originalProduct.id } })
    )?.stock;

    // The retry carries no cart; the idempotency key must still resolve.
    const second: RequestResult<CheckoutResult> = await run<CheckoutResult>(null, () =>
      service.checkout(checkoutInput({ idempotencyKey: key })),
    );
    expect(second.result.ok).toBe(true);
    if (!second.result.ok) throw new Error('idempotent retry failed');
    expect(second.result.order.id).toBe(first.result.order.id);
    expect(
      (await db.product.findUnique({ where: { id: originalProduct.id } }))?.stock,
    ).toBe(stockAfterFirst);
  }, 30_000);

  it('moves through the legal status chain and rejects backward or skipped moves', async () => {
    const orderId: string = createdOrderIds[0];
    if (!orderId) throw new Error('Checkout case must run first.');

    for (const status of ['Confirmed', 'Preparing', 'Shipped', 'Completed'] as const) {
      const moved: RequestResult<AdminOrderStatusResult> = await run<AdminOrderStatusResult>(adminCookie, () =>
        service.updateOrderStatus({ orderId, status }),
      );
      expect(moved.result).toMatchObject({ ok: true });
    }

    const skip: RequestResult<AdminOrderStatusResult> = await run<AdminOrderStatusResult>(adminCookie, () =>
      service.updateOrderStatus({ orderId, status: 'Confirmed' }),
    );
    expect(skip.result).toMatchObject({ ok: false, code: 'invalid-transition' });

    const backward: RequestResult<AdminOrderStatusResult> = await run<AdminOrderStatusResult>(adminCookie, () =>
      service.updateOrderStatus({ orderId, status: 'Pending' }),
    );
    expect(backward.result).toMatchObject({ ok: false, code: 'invalid-transition' });
  }, 30_000);

  it('cancels once and restores stock exactly once', async () => {
    if (!originalProduct) throw new Error('No product prepared.');
    const cartCookie: string | null = await seedCart(
      originalProduct.id,
      originalProduct.priceCents,
      1,
    );

    const placed: RequestResult<CheckoutResult> = await run<CheckoutResult>(cartCookie, () => service.checkout(checkoutInput()));
    expect(placed.result.ok).toBe(true);
    if (!placed.result.ok) throw new Error('checkout failed');
    const orderId: string = placed.result.order.id;
    createdOrderIds.push(orderId);

    const stockBeforeCancel: number | undefined = (
      await db.product.findUnique({ where: { id: originalProduct.id } })
    )?.stock;

    const cancelled: RequestResult<AdminOrderStatusResult> = await run<AdminOrderStatusResult>(adminCookie, () => service.cancelOrder(orderId));
    expect(cancelled.result).toMatchObject({ ok: true });
    expect(
      (await db.product.findUnique({ where: { id: originalProduct.id } }))?.stock,
    ).toBe((stockBeforeCancel ?? 0) + 1);

    const cancelledAgain: RequestResult<AdminOrderStatusResult> = await run<AdminOrderStatusResult>(adminCookie, () => service.cancelOrder(orderId));
    expect(cancelledAgain.result).toMatchObject({ ok: false });
    expect(
      (await db.product.findUnique({ where: { id: originalProduct.id } }))?.stock,
    ).toBe((stockBeforeCancel ?? 0) + 1);
  }, 30_000);

  it('derives overview figures and customers from saved orders', async () => {
    const overviewResult: RequestResult<AdminOverview> = await run<AdminOverview>(adminCookie, () => service.getAdminOverview());
    const overview: AdminOverview = overviewResult.result;
    expect(overview.totalOrders).toBeGreaterThanOrEqual(createdOrderIds.length);
    expect(overview.completedOrders).toBeGreaterThanOrEqual(1);
    expect(overview.totalSalesCents).toBeGreaterThan(0);

    const customersResult: RequestResult<AdminCustomerView[]> = await run<AdminCustomerView[]>(adminCookie, () => service.listAdminCustomers());
    const customers: AdminCustomerView[] = customersResult.result;
    const shopper: AdminCustomerView | undefined = customers.find(
      (customer) => customer.emailNormalized === 'integration.shopper@example.com',
    );
    expect(shopper).toBeDefined();
    expect(shopper?.orderCount).toBeGreaterThanOrEqual(2);
    expect(shopper?.completedTotalCents).toBeGreaterThan(0);
  }, 30_000);

  it('keeps order snapshots after a product rename and price edit', async () => {
    if (!originalProduct) throw new Error('No product prepared.');
    const orderId: string = createdOrderIds[0];
    if (!orderId) throw new Error('Checkout case must run first.');

    await db.product.update({
      where: { id: originalProduct.id },
      data: { name: 'Renamed Integration Product', priceCents: originalProduct.priceCents + 1000 },
    });

    const stored: StoredOrderRow = await db.order.findUnique({
      where: { id: orderId },
      include: {
        items: { orderBy: [{ createdAt: 'asc' }, { id: 'asc' }] },
      },
    });
    expect(stored?.items[0].snapshotName).toBe(originalProduct.name);
    expect(stored?.items[0].snapshotPriceCents).toBe(originalProduct.priceCents);

    await db.product.update({
      where: { id: originalProduct.id },
      data: { name: originalProduct.name, priceCents: originalProduct.priceCents },
    });
  }, 30_000);
});
