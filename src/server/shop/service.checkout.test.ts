/**
 * Mocked checkout branches. These exercise the order-number/idempotency-key
 * retry decisions and the `lastOrder` PII gate without a database.
 */
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import type { Mock } from 'vitest';
import { commitEventResponse, createRequestEvent } from '@solidjs/web';
import type { RequestEventLocals, ResponseStub } from '@solidjs/web';
import { provideRequestEvent } from '@solidjs/web/storage';
import type { CheckoutResult, OrderView } from '../../lib/shop/contract';

type MockCategory = {
  id: string;
  slug: string;
  name: string;
  nameNormalized: string;
  createdAt: Date;
  updatedAt: Date;
};

type MockProduct = {
  id: string;
  slug: string;
  sku: string;
  name: string;
  description: string;
  care: string;
  variant: string;
  image: string;
  priceCents: number;
  stock: number;
  active: boolean;
  categoryId: string;
  category: MockCategory;
  createdAt: Date;
  updatedAt: Date;
};

type MockOrder = {
  id: string;
  orderNumber: string;
  idempotencyKey: string;
  customerName: string;
  email: string;
  emailNormalized: string;
  contact: string;
  address: string;
  paymentMethod: string;
  notes: string | null;
  status: string;
  subtotalCents: number;
  totalCents: number;
  cancelledAt: Date | null;
  confirmedAt: Date | null;
  preparingAt: Date | null;
  shippedAt: Date | null;
  completedAt: Date | null;
  createdAt: Date;
  updatedAt: Date;
  items: {
    id: string;
    orderId: string;
    productId: string;
    snapshotName: string;
    snapshotPriceCents: number;
    quantity: number;
    lineTotalCents: number;
    createdAt: Date;
  }[];
};

type CheckoutMocks = {
  category: MockCategory;
  product: MockProduct;
  order: MockOrder;
  transaction: Mock;
  findOrder: Mock;
  readCart: Mock;
  writeCart: Mock;
  clearCart: Mock;
  completeSession: Mock;
};

const mocks: CheckoutMocks = vi.hoisted(() => {
  const now: Date = new Date('2026-11-20T00:00:00.000Z');
  const category: MockCategory = {
    id: 'cat_1',
    slug: 'training',
    name: 'Training',
    nameNormalized: 'training',
    createdAt: now,
    updatedAt: now,
  };
  const product: MockProduct = {
    id: 'product_1',
    slug: 'stance-pro-tee',
    sku: 'GS-TEE-01',
    name: 'Stance Pro Tee',
    description: 'A tee.',
    care: 'Cold wash.',
    variant: 'size M',
    image: 'src/assets/garments/garment-tee.svg',
    priceCents: 129000,
    stock: 10,
    active: true,
    categoryId: category.id,
    category,
    createdAt: now,
    updatedAt: now,
  };
  const order: MockOrder = {
    id: 'order_1',
    orderNumber: 'GS-2026-9999',
    idempotencyKey: '550e8400-e29b-41d4-a716-446655440000',
    customerName: 'Mock Shopper',
    email: 'Mock.Shopper@Example.com',
    emailNormalized: 'mock.shopper@example.com',
    contact: '+63 917 000 0000',
    address: '1 Test Street',
    paymentMethod: 'COD',
    notes: null,
    status: 'Pending',
    subtotalCents: 129000,
    totalCents: 129000,
    cancelledAt: null,
    confirmedAt: null,
    preparingAt: null,
    shippedAt: null,
    completedAt: null,
    createdAt: now,
    updatedAt: now,
    items: [
      {
        id: 'item_1',
        orderId: 'order_1',
        productId: product.id,
        snapshotName: product.name,
        snapshotPriceCents: product.priceCents,
        quantity: 1,
        lineTotalCents: product.priceCents,
        createdAt: now,
      },
    ],
  };

  return {
    category,
    product,
    order,
    transaction: vi.fn(),
    findOrder: vi.fn(),
    readCart: vi.fn(),
    writeCart: vi.fn(),
    clearCart: vi.fn(),
    completeSession: vi.fn(),
  };
});

vi.mock('../db', () => ({
  db: {
    product: { findMany: vi.fn(async () => [mocks.product]) },
    order: { findUnique: mocks.findOrder },
    $transaction: mocks.transaction,
  },
}));

vi.mock('./cart-session', () => ({
  readCartSession: mocks.readCart,
  writeCartSession: mocks.writeCart,
  clearCartSession: mocks.clearCart,
  completeCheckoutSession: mocks.completeSession,
}));

type ServiceModule = typeof import('./service');
type SessionModule = typeof import('../session');

const checkoutInput: { name: string; email: string; contact: string; address: string; paymentMethod: 'cod'; notes: string; idempotencyKey: string; } = {
  name: 'Mock Shopper',
  email: 'Mock.Shopper@Example.com',
  contact: '+63 917 000 0000',
  address: '1 Test Street',
  paymentMethod: 'cod' as const,
  notes: '',
  idempotencyKey: '550e8400-e29b-41d4-a716-446655440000',
};

type PrismaUniqueError = Error & { code: string; meta: { target: string[] } };

function uniqueError(target: string[]): PrismaUniqueError {
  return Object.assign(new Error('Unique constraint failed'), {
    code: 'P2002',
    meta: { target },
  });
}

async function loadService(): Promise<ServiceModule> {
  process.env.SESSION_SECRET = 'checkout-mock-secret-value-32-chars';
  vi.resetModules();
  return import('./service');
}

async function runRequest<T>(
  cookie: string | null,
  handler: () => Promise<T>,
): Promise<{ result: T; cookie: string | null }> {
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

beforeEach(() => {
  mocks.transaction.mockReset();
  mocks.findOrder.mockReset();
  mocks.readCart.mockReset();
  mocks.writeCart.mockReset();
  mocks.clearCart.mockReset();
  mocks.completeSession.mockReset();

  mocks.readCart.mockResolvedValue([
    { productId: 'product_1', quantity: 1, priceAtAddCents: 129000 },
  ]);
  mocks.findOrder.mockResolvedValue(null);
  mocks.completeSession.mockResolvedValue(undefined);
});

afterEach(() => {
  delete process.env.SESSION_SECRET;
  vi.resetModules();
});

describe('checkout unique conflicts', () => {
  it('retries a keyed checkout when the order-number index collides', async () => {
    mocks.transaction
      .mockRejectedValueOnce(uniqueError(['order_number']))
      .mockResolvedValueOnce(mocks.order);

    const service: ServiceModule = await loadService();
    const result: CheckoutResult = await service.checkout(checkoutInput);

    expect(result).toMatchObject({
      ok: true,
      order: { orderNumber: 'GS-2026-9999' },
    });
    expect(mocks.transaction).toHaveBeenCalledTimes(2);
    expect(mocks.findOrder).toHaveBeenCalledWith({
      where: { idempotencyKey: checkoutInput.idempotencyKey },
      include: expect.anything(),
    });
    expect(mocks.completeSession).toHaveBeenCalledWith(
      'GS-2026-9999',
      'mock.shopper@example.com',
    );
  });

  it('returns the existing order when the idempotency-key index collides', async () => {
    // The early lookup misses; the transaction then hits the unique index and
    // the post-conflict lookup finds the committed order.
    mocks.findOrder.mockResolvedValueOnce(null).mockResolvedValueOnce(mocks.order);
    mocks.transaction.mockRejectedValueOnce(uniqueError(['idempotency_key']));

    const service: ServiceModule = await loadService();
    const result: CheckoutResult = await service.checkout(checkoutInput);

    expect(result).toMatchObject({
      ok: true,
      order: { orderNumber: 'GS-2026-9999' },
    });
    expect(mocks.transaction).toHaveBeenCalledTimes(1);
    expect(mocks.findOrder).toHaveBeenCalledTimes(2);
  });
});

describe('order confirmation PII gate', () => {
  it('returns null when the session lastOrder email does not match the order', async () => {
    mocks.findOrder.mockResolvedValue(mocks.order);
    const service: ServiceModule = await loadService();
    const session: SessionModule = await import('../session');

    const login: { result: void; cookie: string | null; } = await runRequest<void>(null, () =>
      session.setSession({
        lastOrder: {
          orderNumber: 'GS-2026-9999',
          emailNormalized: 'someone.else@example.com',
        },
      }),
    );

    const read: { result: OrderView | null; cookie: string | null; } = await runRequest<OrderView | null>(login.cookie, () =>
      service.getOrderByNumber('GS-2026-9999'),
    );
    expect(read.result).toBeNull();
  });

  it('returns the order when both lastOrder fields match', async () => {
    mocks.findOrder.mockResolvedValue(mocks.order);
    const service: ServiceModule = await loadService();
    const session: SessionModule = await import('../session');

    const login: { result: void; cookie: string | null; } = await runRequest<void>(null, () =>
      session.setSession({
        lastOrder: {
          orderNumber: 'GS-2026-9999',
          emailNormalized: 'mock.shopper@example.com',
        },
      }),
    );

    const read: { result: OrderView | null; cookie: string | null; } = await runRequest<OrderView | null>(login.cookie, () =>
      service.getOrderByNumber('GS-2026-9999'),
    );
    expect(read.result).toMatchObject({ orderNumber: 'GS-2026-9999' });
  });
});
