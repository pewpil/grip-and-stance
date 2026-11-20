/**
 * Order helpers — pure functions for numbering, snapshots, timelines, and the
 * derived customer list. No Prisma imports, so the rules stay unit-testable.
 */
import type {
  AdminCustomerView,
  OrderStatus,
  OrderTimelineStep,
} from '../../lib/shop/contract';
import { ORDER_TIMELINE } from '../../lib/shop/order-status';
import type { CartCookieLine, CartProduct } from './cart';

/** PostgreSQL `INTEGER` maximum; order money columns are int4. */
export const MAX_ORDER_TOTAL_CENTS: number = 2_147_483_647;

export class OrderAmountTooLargeError extends Error {
  constructor() {
    super('Order total exceeds the supported money range.');
    this.name = 'OrderAmountTooLargeError';
  }
}

export function formatOrderNumber(year: number, sequence: number): string {
  return `GS-${year}-${String(sequence).padStart(4, '0')}`;
}

export type OrderLineDraft = {
  productId: string;
  snapshotName: string;
  snapshotPriceCents: number;
  quantity: number;
  lineTotalCents: number;
};

export type OrderLinesDraft = {
  lines: OrderLineDraft[];
  subtotalCents: number;
  pieceCount: number;
};

/**
 * Snapshot each line from the product row read inside the checkout
 * transaction. The name and unit price are frozen here; later product edits
 * cannot change a saved order.
 */
export function buildOrderLines(
  cart: readonly CartCookieLine[],
  products: ReadonlyMap<string, CartProduct>,
): OrderLinesDraft {
  const lines: OrderLineDraft[] = [];
  let subtotalCents: number = 0;
  let pieceCount: number = 0;

  for (const line of cart) {
    const product: CartProduct | undefined = products.get(line.productId);
    if (!product) {
      throw new Error(`Cannot snapshot missing product ${line.productId}`);
    }

    const lineTotalCents: number = product.priceCents * line.quantity;
    if (lineTotalCents > MAX_ORDER_TOTAL_CENTS) {
      throw new OrderAmountTooLargeError();
    }
    lines.push({
      productId: product.id,
      snapshotName: product.name,
      snapshotPriceCents: product.priceCents,
      quantity: line.quantity,
      lineTotalCents,
    });
    subtotalCents += lineTotalCents;
    if (subtotalCents > MAX_ORDER_TOTAL_CENTS) {
      throw new OrderAmountTooLargeError();
    }
    pieceCount += line.quantity;
  }

  return { lines, subtotalCents, pieceCount };
}

/**
 * Pre-flight check for the same int4 limits `buildOrderLines` enforces at
 * insert time. Returns false when a line or the subtotal would overflow.
 */
export function isOrderAmountSupported(
  cart: readonly CartCookieLine[],
  products: ReadonlyMap<string, CartProduct>,
): boolean {
  let subtotalCents: number = 0;
  for (const line of cart) {
    const product: CartProduct | undefined = products.get(line.productId);
    if (!product) continue;
    const lineTotalCents: number = product.priceCents * line.quantity;
    if (
      lineTotalCents > MAX_ORDER_TOTAL_CENTS ||
      subtotalCents + lineTotalCents > MAX_ORDER_TOTAL_CENTS
    ) {
      return false;
    }
    subtotalCents += lineTotalCents;
  }
  return true;
}

export type OrderTimestamps = {
  status: OrderStatus;
  createdAt: Date | string;
  confirmedAt: Date | string | null;
  preparingAt: Date | string | null;
  shippedAt: Date | string | null;
  completedAt: Date | string | null;
  cancelledAt: Date | string | null;
};

function toIso(value: Date | string): string {
  return value instanceof Date ? value.toISOString() : new Date(value).toISOString();
}

function timestampFor(order: OrderTimestamps, status: OrderStatus): string | null {
  switch (status) {
    case 'Pending':
      return toIso(order.createdAt);
    case 'Confirmed':
      return order.confirmedAt ? toIso(order.confirmedAt) : null;
    case 'Preparing':
      return order.preparingAt ? toIso(order.preparingAt) : null;
    case 'Shipped':
      return order.shippedAt ? toIso(order.shippedAt) : null;
    case 'Completed':
      return order.completedAt ? toIso(order.completedAt) : null;
    case 'Cancelled':
      return order.cancelledAt ? toIso(order.cancelledAt) : null;
  }
}

/** The forward timeline; Cancelled is shown separately, not as a step. */
export function buildOrderTimeline(order: OrderTimestamps): OrderTimelineStep[] {
  return ORDER_TIMELINE.map((status) => {
    const at: string | null = timestampFor(order, status);
    return { status, at, reached: at !== null };
  });
}

export type CustomerOrderRow = {
  emailNormalized: string;
  customerName: string;
  email: string;
  contact: string;
  status: OrderStatus;
  totalCents: number;
  createdAt: Date | string;
};

/**
 * Customers are derived from orders by normalized email. The latest submitted
 * name/contact/email wins; order count includes every status; the completed
 * total counts Completed orders only. Newest customer first.
 */
export function deriveCustomers(rows: readonly CustomerOrderRow[]): AdminCustomerView[] {
  const byEmail: Map<string, AdminCustomerView> = new Map<string, AdminCustomerView>();
  const latestAt: Map<string, number> = new Map<string, number>();

  for (const row of rows) {
    const emailNormalized: string = row.emailNormalized.trim().toLowerCase();
    if (!emailNormalized) continue;

    const createdAt: string = toIso(row.createdAt);
    const createdAtMs: number = Date.parse(createdAt);
    const existing: AdminCustomerView | undefined = byEmail.get(emailNormalized);

    if (!existing) {
      byEmail.set(emailNormalized, {
        emailNormalized,
        name: row.customerName,
        email: row.email.trim(),
        contact: row.contact.trim(),
        orderCount: 1,
        completedTotalCents: row.status === 'Completed' ? row.totalCents : 0,
        latestOrderAt: createdAt,
      });
      latestAt.set(emailNormalized, createdAtMs);
      continue;
    }

    existing.orderCount += 1;
    if (row.status === 'Completed') existing.completedTotalCents += row.totalCents;

    if (createdAtMs >= (latestAt.get(emailNormalized) ?? 0)) {
      existing.name = row.customerName;
      existing.email = row.email.trim();
      existing.contact = row.contact.trim();
      existing.latestOrderAt = createdAt;
      latestAt.set(emailNormalized, createdAtMs);
    }
  }

  return [...byEmail.values()].sort(
    (a, b) => Date.parse(b.latestOrderAt) - Date.parse(a.latestOrderAt),
  );
}

/** ISO string for JSON-safe responses. */
export function serializeDate(value: Date | string): string {
  return toIso(value);
}
