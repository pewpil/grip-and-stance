/**
 * Prisma unique-conflict inspection helpers.
 *
 * The checkout transaction must distinguish the order-number index from the
 * idempotency-key index: a repeated key returns the existing order, while an
 * order-number collision is retried. Inspecting `meta.target` keeps that
 * decision explicit and testable without a database.
 */

type PrismaLikeError = {
  code?: unknown;
  meta?: { target?: unknown };
};

function isPrismaLike(error: unknown): error is PrismaLikeError {
  return typeof error === 'object' && error !== null;
}

/** Raw target names from a P2002 error; empty for any other error. */
export function uniqueConflictTargets(error: unknown): string[] {
  if (!isPrismaLike(error) || error.code !== 'P2002') return [];

  const target: unknown = error.meta?.target;
  if (Array.isArray(target)) {
    return target.filter((value): value is string => typeof value === 'string');
  }
  if (typeof target === 'string') return [target];
  return [];
}

function normalize(value: string): string {
  return value.toLowerCase().replace(/[^a-z0-9]/g, '');
}

/** True when the unique violation is `Order.orderNumber`. */
export function isOrderNumberConflict(error: unknown): boolean {
  return uniqueConflictTargets(error).some((target) =>
    normalize(target).includes('ordernumber'),
  );
}

/** True when the unique violation is `Order.idempotencyKey`. */
export function isIdempotencyKeyConflict(error: unknown): boolean {
  return uniqueConflictTargets(error).some((target) =>
    normalize(target).includes('idempotencykey'),
  );
}

/** Any P2002, even when `meta.target` is missing. */
export function isUniqueConflict(error: unknown): boolean {
  return isPrismaLike(error) && error.code === 'P2002';
}

/** Prisma serialization failure; safe to retry the transaction. */
export function isSerializationFailure(error: unknown): boolean {
  return isPrismaLike(error) && error.code === 'P2034';
}
