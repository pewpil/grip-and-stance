import { describe, expect, it } from 'vitest';

import {
  isIdempotencyKeyConflict,
  isOrderNumberConflict,
  isSerializationFailure,
  isUniqueConflict,
  uniqueConflictTargets,
} from './unique-conflict';

type PrismaUniqueError = Error & { code: string; meta: { target?: unknown } };

function p2002(target?: unknown): PrismaUniqueError {
  return Object.assign(new Error('Unique constraint failed'), {
    code: 'P2002',
    meta: target === undefined ? {} : { target },
  });
}

describe('Prisma unique-conflict targets', () => {
  it('recognizes the order-number index from meta.target', () => {
    expect(isOrderNumberConflict(p2002(['order_number']))).toBe(true);
    expect(isOrderNumberConflict(p2002('orders_order_number_key'))).toBe(true);
    expect(isIdempotencyKeyConflict(p2002(['order_number']))).toBe(false);
  });

  it('recognizes the idempotency-key index from meta.target', () => {
    expect(isIdempotencyKeyConflict(p2002(['idempotency_key']))).toBe(true);
    expect(isIdempotencyKeyConflict(p2002('orders_idempotency_key_key'))).toBe(true);
    expect(isOrderNumberConflict(p2002(['idempotency_key']))).toBe(false);
  });

  it('still identifies a P2002 when meta.target is missing', () => {
    expect(isUniqueConflict(p2002())).toBe(true);
    expect(uniqueConflictTargets(p2002())).toEqual([]);
    expect(isOrderNumberConflict(p2002())).toBe(false);
  });

  it('does not treat serialization failures or ordinary errors as unique conflicts', () => {
    const serialization: Error & { code: string; } = Object.assign(new Error('serialization'), { code: 'P2034' });
    expect(isUniqueConflict(serialization)).toBe(false);
    expect(isSerializationFailure(serialization)).toBe(true);
    expect(isSerializationFailure(p2002(['order_number']))).toBe(false);
    expect(isUniqueConflict(new Error('boom'))).toBe(false);
  });
});
