/**
 * Order status rules — isomorphic and pure.
 *
 * The customer tracking page, the admin order detail, and the server service
 * all read the same transition table. A status may only advance one step, and
 * only Pending/Confirmed orders may be cancelled. Completed and Cancelled are
 * final.
 */
import type { OrderStatus } from './contract';

const NEXT_STATUS: Record<OrderStatus, OrderStatus | null> = {
  Pending: 'Confirmed',
  Confirmed: 'Preparing',
  Preparing: 'Shipped',
  Shipped: 'Completed',
  Completed: null,
  Cancelled: null,
};

const CANCELABLE: Record<OrderStatus, boolean> = {
  Pending: true,
  Confirmed: true,
  Preparing: false,
  Shipped: false,
  Completed: false,
  Cancelled: false,
};

/** The only forward status, or null when the order is final. */
export function nextOrderStatus(status: OrderStatus): OrderStatus | null {
  return NEXT_STATUS[status];
}

/** Cancellation is allowed from Pending or Confirmed only. */
export function canCancelOrder(status: OrderStatus): boolean {
  return CANCELABLE[status];
}

/** Final statuses accept no further transitions. */
export function isFinalOrderStatus(status: OrderStatus): boolean {
  return status === 'Completed' || status === 'Cancelled';
}

/**
 * True when `to` is the single allowed forward step or an allowed
 * cancellation. Same-status and backward moves are rejected.
 */
export function canTransitionOrder(from: OrderStatus, to: OrderStatus): boolean {
  if (from === to) return false;
  if (to === 'Cancelled') return canCancelOrder(from);
  return nextOrderStatus(from) === to;
}

/** Statuses in timeline order (Cancelled is not a step). */
export const ORDER_TIMELINE: readonly OrderStatus[] = [
  'Pending',
  'Confirmed',
  'Preparing',
  'Shipped',
  'Completed',
];

/**
 * The timestamp column written when a status is reached, matching the
 * Prisma model. `Pending` is the creation time and has no separate column.
 */
export function statusTimestampField(
  status: OrderStatus,
): 'confirmedAt' | 'preparingAt' | 'shippedAt' | 'completedAt' | 'cancelledAt' | null {
  switch (status) {
    case 'Confirmed':
      return 'confirmedAt';
    case 'Preparing':
      return 'preparingAt';
    case 'Shipped':
      return 'shippedAt';
    case 'Completed':
      return 'completedAt';
    case 'Cancelled':
      return 'cancelledAt';
    default:
      return null;
  }
}

/** Next operator action for a status, as shown on the admin detail screen. */
export function describeNextAction(status: OrderStatus): OrderStatus | null {
  return nextOrderStatus(status);
}
