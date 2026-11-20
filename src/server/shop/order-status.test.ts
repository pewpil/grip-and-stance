import { describe, expect, it } from 'vitest';

import type { OrderStatus } from '../../lib/shop/contract';
import {
  canCancelOrder,
  canTransitionOrder,
  isFinalOrderStatus,
  nextOrderStatus,
  ORDER_TIMELINE,
  statusTimestampField,
} from '../../lib/shop/order-status';

describe('order status transitions', () => {
  it('advances one step at a time in order', () => {
    expect(nextOrderStatus('Pending')).toBe('Confirmed');
    expect(nextOrderStatus('Confirmed')).toBe('Preparing');
    expect(nextOrderStatus('Preparing')).toBe('Shipped');
    expect(nextOrderStatus('Shipped')).toBe('Completed');
    expect(nextOrderStatus('Completed')).toBeNull();
    expect(nextOrderStatus('Cancelled')).toBeNull();
  });

  it('accepts only the forward step', () => {
    expect(canTransitionOrder('Pending', 'Confirmed')).toBe(true);
    expect(canTransitionOrder('Confirmed', 'Preparing')).toBe(true);
    expect(canTransitionOrder('Preparing', 'Shipped')).toBe(true);
    expect(canTransitionOrder('Shipped', 'Completed')).toBe(true);

    expect(canTransitionOrder('Pending', 'Preparing')).toBe(false);
    expect(canTransitionOrder('Confirmed', 'Pending')).toBe(false);
    expect(canTransitionOrder('Shipped', 'Confirmed')).toBe(false);
    expect(canTransitionOrder('Pending', 'Pending')).toBe(false);
  });

  it('cancels from Pending or Confirmed only', () => {
    expect(canCancelOrder('Pending')).toBe(true);
    expect(canCancelOrder('Confirmed')).toBe(true);
    expect(canCancelOrder('Preparing')).toBe(false);
    expect(canCancelOrder('Shipped')).toBe(false);
    expect(canCancelOrder('Completed')).toBe(false);
    expect(canCancelOrder('Cancelled')).toBe(false);

    expect(canTransitionOrder('Pending', 'Cancelled')).toBe(true);
    expect(canTransitionOrder('Confirmed', 'Cancelled')).toBe(true);
    expect(canTransitionOrder('Preparing', 'Cancelled')).toBe(false);
  });

  it('treats Completed and Cancelled as final', () => {
    for (const status of ['Pending', 'Confirmed', 'Preparing', 'Shipped'] as OrderStatus[]) {
      expect(isFinalOrderStatus(status)).toBe(false);
    }
    expect(isFinalOrderStatus('Completed')).toBe(true);
    expect(isFinalOrderStatus('Cancelled')).toBe(true);
    expect(canTransitionOrder('Completed', 'Cancelled')).toBe(false);
    expect(canTransitionOrder('Cancelled', 'Pending')).toBe(false);
  });

  it('maps statuses to their timestamp columns', () => {
    expect(statusTimestampField('Pending')).toBeNull();
    expect(statusTimestampField('Confirmed')).toBe('confirmedAt');
    expect(statusTimestampField('Preparing')).toBe('preparingAt');
    expect(statusTimestampField('Shipped')).toBe('shippedAt');
    expect(statusTimestampField('Completed')).toBe('completedAt');
    expect(statusTimestampField('Cancelled')).toBe('cancelledAt');
  });

  it('keeps the timeline in forward order without Cancelled', () => {
    expect(ORDER_TIMELINE).toEqual([
      'Pending',
      'Confirmed',
      'Preparing',
      'Shipped',
      'Completed',
    ]);
  });
});
