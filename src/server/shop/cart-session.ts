/**
 * Cart persistence in the signed session cookie.
 *
 * The cookie is tamper-evident but client-readable: it holds product ids,
 * quantities, and the add-time price hint only. Every amount is recomputed
 * from the database by the cart service.
 */
import { getSession, setSession } from '../session';
import type { SessionData } from '../session';
import { sanitizeCartLines } from './cart';
import type { CartCookieLine } from './cart';

/** Current cart lines, repaired from whatever the cookie carries. */
export async function readCartSession(): Promise<CartCookieLine[]> {
  const session: SessionData | null = await getSession();
  return sanitizeCartLines(session?.cart);
}

/** Writes the cart while preserving any admin session already in the cookie. */
export async function writeCartSession(lines: readonly CartCookieLine[]): Promise<void> {
  const session: SessionData = (await getSession()) ?? {};
  await setSession({ ...session, cart: sanitizeCartLines(lines) });
}

/** Empties the cart, preserving the admin session. */
export async function clearCartSession(): Promise<void> {
  await writeCartSession([]);
}

/**
 * Post-commit checkout write: clears the cart and records the one order this
 * browser may read back by number. Both fields are signed, so the client
 * cannot promote an arbitrary order number into a confirmation.
 */
export async function completeCheckoutSession(
  orderNumber: string,
  emailNormalized: string,
): Promise<void> {
  const session: SessionData = (await getSession()) ?? {};
  await setSession({
    ...session,
    cart: [],
    lastOrder: { orderNumber, emailNormalized },
  });
}
