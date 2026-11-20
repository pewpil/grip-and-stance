/**
 * Cart persistence through the real signed-cookie request/response cycle.
 * A write lands on the outgoing response's Set-Cookie; the next request
 * carrying that cookie reads the cart back. No mocked event bag.
 */
import { afterEach, describe, expect, it, vi } from 'vitest';
import { commitEventResponse, createRequestEvent } from '@solidjs/web';
import type { RequestEventLocals, ResponseStub } from '@solidjs/web';
import { provideRequestEvent } from '@solidjs/web/storage';
import type { CartCookieLine } from './cart';
import type { SessionData } from '../session';

type CartSessionModule = typeof import('./cart-session');
type SessionModule = typeof import('../session');
type LoadedModules = { cartSession: CartSessionModule; session: SessionModule };

async function load(secret: string = 'cart-session-test-secret'): Promise<LoadedModules> {
  process.env.SESSION_SECRET = secret;
  vi.resetModules();
  const cartSession: CartSessionModule = await import('./cart-session');
  const session: SessionModule = await import('../session');
  return { cartSession, session };
}

async function runRequest<T>(
  request: Request,
  handler: () => Promise<T>,
): Promise<{ result: T; response: Response }> {
  const event: { request: Request; locals: RequestEventLocals; response: ResponseStub } = createRequestEvent(request);
  return provideRequestEvent(event, async () => {
    const result: Awaited<T> = await handler();
    const response: Response = commitEventResponse(new Response('ok'), event);
    return { result, response };
  });
}

function sessionPair(response: Response): string {
  const entries: string[] = response.headers.getSetCookie().filter((c) => c.startsWith('session='));
  expect(entries.length).toBeGreaterThan(0);
  return entries[entries.length - 1].split(';')[0];
}

afterEach(() => {
  delete process.env.SESSION_SECRET;
  vi.resetModules();
});

describe('cart session cookie', () => {
  it('writes a signed cookie and reads lines back on the next request', async () => {
    const { cartSession }: LoadedModules = await load();

    const write: { result: void; response: Response; } = await runRequest<void>(new Request('http://localhost/bag'), () =>
      cartSession.writeCartSession([
        { productId: 'product_1', quantity: 2, priceAtAddCents: 129000 },
        { productId: 'product_2', quantity: 1, priceAtAddCents: 39000 },
      ]),
    );

    const pair: string = sessionPair(write.response);
    expect(pair).toMatch(/^session=[^;]+\.[^;.]+$/);
    // Signed, not encrypted: no total or secret is stored, only ids/quantities.
    expect(pair).not.toContain('subtotal');

    const read: { result: CartCookieLine[]; response: Response; } = await runRequest<CartCookieLine[]>(
      new Request('http://localhost/bag', { headers: { cookie: pair } }),
      () => cartSession.readCartSession(),
    );

    expect(read.result).toEqual([
      { productId: 'product_1', quantity: 2, priceAtAddCents: 129000 },
      { productId: 'product_2', quantity: 1, priceAtAddCents: 39000 },
    ]);
  });

  it('preserves an admin session while writing and clearing the cart', async () => {
    const { cartSession, session }: LoadedModules = await load();

    const login: { result: void; response: Response; } = await runRequest<void>(new Request('http://localhost/admin/login'), () =>
      session.setSession({ admin: { email: 'admin@gripandstance.demo', simulated: true } }),
    );

    const withCart: { result: void; response: Response; } = await runRequest<void>(
      new Request('http://localhost/bag', { headers: { cookie: sessionPair(login.response) } }),
      () => cartSession.writeCartSession([{ productId: 'product_1', quantity: 1 }]),
    );

    const afterClear: { result: void; response: Response; } = await runRequest<void>(
      new Request('http://localhost/bag', {
        headers: { cookie: sessionPair(withCart.response) },
      }),
      () => cartSession.clearCartSession(),
    );

    const final: { result: SessionData | null; response: Response; } = await runRequest<SessionData | null>(
      new Request('http://localhost/me', {
        headers: { cookie: sessionPair(afterClear.response) },
      }),
      () => session.getSession(),
    );

    expect(final.result).toEqual({
      admin: { email: 'admin@gripandstance.demo', simulated: true },
      cart: [],
    });
  });

  it('repairs invalid lines instead of failing the request', async () => {
    const { cartSession, session }: LoadedModules = await load();

    const write: { result: void; response: Response; } = await runRequest<void>(new Request('http://localhost/bag'), () =>
      session.setSession({
        cart: [
          { productId: 'ok', quantity: 2 },
          { productId: 'bad', quantity: 0 },
          { productId: 'ok', quantity: 1 },
        ],
      }),
    );

    const read: { result: CartCookieLine[]; response: Response; } = await runRequest<CartCookieLine[]>(
      new Request('http://localhost/bag', { headers: { cookie: sessionPair(write.response) } }),
      () => cartSession.readCartSession(),
    );

    expect(read.result).toEqual([{ productId: 'ok', quantity: 3 }]);
  });
});
