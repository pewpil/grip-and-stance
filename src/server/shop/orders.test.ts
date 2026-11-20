import { describe, expect, it } from 'vitest';

import type { AdminCustomerView, OrderTimelineStep } from '../../lib/shop/contract';
import type { CartProduct } from './cart';
import {
  buildOrderLines,
  buildOrderTimeline,
  deriveCustomers,
  formatOrderNumber,
  isOrderAmountSupported,
  MAX_ORDER_TOTAL_CENTS,
  type OrderLinesDraft,
} from './orders';

function product(overrides: Partial<CartProduct> & Pick<CartProduct, 'id'>): CartProduct {
  return {
    slug: overrides.id,
    name: 'Product',
    categoryName: 'Training',
    variant: 'size M',
    image: 'src/assets/garments/garment-tee.svg',
    priceCents: 1000,
    stock: 10,
    active: true,
    ...overrides,
  };
}

describe('order numbers', () => {
  it('formats the production GS-YYYY-NNNN shape', () => {
    expect(formatOrderNumber(2026, 154)).toBe('GS-2026-0154');
    expect(formatOrderNumber(2026, 1)).toBe('GS-2026-0001');
    expect(formatOrderNumber(2027, 10_000)).toBe('GS-2027-10000');
  });
});

describe('order snapshots', () => {
  it('freezes the product name and unit price and computes line totals', () => {
    const map: Map<string, CartProduct> = new Map<string, CartProduct>([
      ['tee', product({ id: 'tee', name: 'Stance Pro Tee', priceCents: 129000 })],
      ['sock', product({ id: 'sock', name: 'Anchor Crew Sock', priceCents: 39000 })],
    ]);

    const draft: OrderLinesDraft = buildOrderLines(
      [
        { productId: 'tee', quantity: 2 },
        { productId: 'sock', quantity: 1 },
      ],
      map,
    );

    // 2 × ₱1,290.00 + 1 × ₱390.00
    expect(draft.subtotalCents).toBe(297000);
    expect(draft.pieceCount).toBe(3);
    expect(draft.lines).toEqual([
      {
        productId: 'tee',
        snapshotName: 'Stance Pro Tee',
        snapshotPriceCents: 129000,
        quantity: 2,
        lineTotalCents: 258000,
      },
      {
        productId: 'sock',
        snapshotName: 'Anchor Crew Sock',
        snapshotPriceCents: 39000,
        quantity: 1,
        lineTotalCents: 39000,
      },
    ]);
  });

  it('cannot snapshot a product missing from the transaction read', () => {
    expect(() => buildOrderLines([{ productId: 'gone', quantity: 1 }], new Map<string, CartProduct>())).toThrow(
      /missing product/,
    );
  });

  it('keeps line totals and subtotals inside the PostgreSQL int4 range', () => {
    const map: Map<string, CartProduct> = new Map<string, CartProduct>([
      ['a', product({ id: 'a', priceCents: 2_000_000, stock: 999 })],
      ['b', product({ id: 'b', priceCents: 2_000_000, stock: 999 })],
    ]);

    // One maximal line fits; two maximal lines would overflow the subtotal.
    expect(isOrderAmountSupported([{ productId: 'a', quantity: 999 }], map)).toBe(true);
    expect(
      isOrderAmountSupported(
        [
          { productId: 'a', quantity: 999 },
          { productId: 'b', quantity: 999 },
        ],
        map,
      ),
    ).toBe(false);
    expect(() =>
      buildOrderLines(
        [
          { productId: 'a', quantity: 999 },
          { productId: 'b', quantity: 999 },
        ],
        map,
      ),
    ).toThrow(/money range/);

    expect(MAX_ORDER_TOTAL_CENTS).toBe(2_147_483_647);
  });
});

describe('order timeline', () => {
  it('marks reached steps and leaves future steps null', () => {
    const timeline: OrderTimelineStep[] = buildOrderTimeline({
      status: 'Shipped',
      createdAt: '2026-11-11T05:02:00.000Z',
      confirmedAt: '2026-11-11T05:40:00.000Z',
      preparingAt: '2026-11-11T06:12:00.000Z',
      shippedAt: '2026-11-11T07:20:00.000Z',
      completedAt: null,
      cancelledAt: null,
    });

    expect(timeline.map((step) => [step.status, step.reached])).toEqual([
      ['Pending', true],
      ['Confirmed', true],
      ['Preparing', true],
      ['Shipped', true],
      ['Completed', false],
    ]);
    expect(timeline[4].at).toBeNull();
  });

  it('shows only the reached part of a cancelled order', () => {
    const timeline: OrderTimelineStep[] = buildOrderTimeline({
      status: 'Cancelled',
      createdAt: '2026-11-09T08:45:00.000Z',
      confirmedAt: '2026-11-09T09:02:00.000Z',
      preparingAt: null,
      shippedAt: null,
      completedAt: null,
      cancelledAt: '2026-11-09T09:30:00.000Z',
    });

    expect(timeline.filter((step) => step.reached).map((step) => step.status)).toEqual([
      'Pending',
      'Confirmed',
    ]);
  });
});

describe('derived customers', () => {
  it('dedupes by normalized email and keeps the latest name and contact', () => {
    const customers: AdminCustomerView[] = deriveCustomers([
      {
        emailNormalized: 'mara.reyes@example.com',
        customerName: 'Mara Reyes',
        email: 'MARA.REYES@example.com',
        contact: '+63 917 555 0148',
        status: 'Shipped',
        totalCents: 466000,
        createdAt: '2026-11-11T05:02:00.000Z',
      },
      {
        emailNormalized: 'mara.reyes@example.com',
        customerName: 'Mara R. Reyes',
        email: 'mara.reyes@example.com',
        contact: '+63 917 000 0000',
        status: 'Confirmed',
        totalCents: 248000,
        createdAt: '2026-11-12T00:05:00.000Z',
      },
      {
        emailNormalized: 'diego.villanueva@example.com',
        customerName: 'Diego Villanueva',
        email: 'diego.villanueva@example.com',
        contact: '+63 918 555 0192',
        status: 'Completed',
        totalCents: 508000,
        createdAt: '2026-10-28T02:24:00.000Z',
      },
    ]);

    expect(customers).toHaveLength(2);

    const mara: AdminCustomerView | undefined = customers.find((c) => c.emailNormalized === 'mara.reyes@example.com');
    expect(mara).toMatchObject({
      name: 'Mara R. Reyes',
      email: 'mara.reyes@example.com',
      contact: '+63 917 000 0000',
      orderCount: 2,
      // Only Completed orders count toward the value.
      completedTotalCents: 0,
    });

    const diego: AdminCustomerView | undefined = customers.find((c) => c.emailNormalized === 'diego.villanueva@example.com');
    expect(diego).toMatchObject({ orderCount: 1, completedTotalCents: 508000 });

    // Newest customer first.
    expect(customers[0].emailNormalized).toBe('mara.reyes@example.com');
  });

  it('counts only Completed totals while counting every order', () => {
    const [customer]: AdminCustomerView[] = deriveCustomers([
      {
        emailNormalized: 'a@example.com',
        customerName: 'A',
        email: 'a@example.com',
        contact: '1234567',
        status: 'Completed',
        totalCents: 10000,
        createdAt: '2026-01-01T00:00:00.000Z',
      },
      {
        emailNormalized: 'a@example.com',
        customerName: 'A',
        email: 'a@example.com',
        contact: '1234567',
        status: 'Cancelled',
        totalCents: 50000,
        createdAt: '2026-01-02T00:00:00.000Z',
      },
    ]);

    expect(customer.orderCount).toBe(2);
    expect(customer.completedTotalCents).toBe(10000);
  });
});
