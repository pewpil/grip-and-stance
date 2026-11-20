/**
 * Server-function wrapper tests. No database is touched: these exercise the
 * typed admin envelope (unauthorized and validation) before any query runs.
 */
import { afterEach, describe, expect, it, vi } from 'vitest';
import { commitEventResponse, createRequestEvent } from '@solidjs/web';
import { provideRequestEvent } from '@solidjs/web/storage';

type FunctionsModule = typeof import('./functions');

async function loadFunctions(): Promise<FunctionsModule> {
  process.env.SESSION_SECRET = 'functions-test-secret-value-32-chars';
  process.env.ADMIN_DEMO_EMAIL = 'admin@gripandstance.demo';
  process.env.ADMIN_DEMO_PASSWORD = 'stance-demo-2026';
  vi.resetModules();
  return import('./functions');
}

async function runRequest<T>(
  cookie: string | null,
  handler: () => Promise<T>,
): Promise<{ result: T; cookie: string | null }> {
  const event = createRequestEvent(
    new Request('http://localhost/test', {
      headers: cookie ? { cookie } : undefined,
    }),
  );
  return provideRequestEvent(event, async () => {
    const result = await handler();
    const response = commitEventResponse(new Response('ok'), event);
    const pairs = response.headers
      .getSetCookie()
      .filter((value) => value.startsWith('session='));
    return {
      result,
      cookie: pairs.length > 0 ? pairs[pairs.length - 1].split(';')[0] : cookie,
    };
  });
}

afterEach(() => {
  delete process.env.SESSION_SECRET;
  delete process.env.ADMIN_DEMO_EMAIL;
  delete process.env.ADMIN_DEMO_PASSWORD;
  vi.resetModules();
});

describe('typed admin envelope', () => {
  it('returns unauthorized for every guarded read and mutation without a session', async () => {
    const functions = await loadFunctions();

    const calls: Array<() => Promise<{ ok: boolean }>> = [
      () => functions.getAdminOverview(),
      () => functions.listAdminProducts(),
      () => functions.getAdminProduct('product_1'),
      () => functions.listAdminCategories(),
      () => functions.listAdminOrders(),
      () => functions.getAdminOrder('order_1'),
      () => functions.listAdminCustomers(),
      () => functions.createProduct({} as never),
      () => functions.updateProduct('product_1', {} as never),
      () => functions.setProductActive('product_1', true),
      () => functions.deleteProduct('product_1'),
      () => functions.createCategory({ name: 'Training' }),
      () => functions.updateCategory('category_1', { name: 'Training' }),
      () => functions.deleteCategory('category_1'),
      () => functions.updateOrderStatus({ orderId: 'order_1', status: 'Confirmed' }),
      () => functions.cancelOrder('order_1'),
    ];

    for (const call of calls) {
      const { result } = await runRequest(null, call);
      expect(result).toMatchObject({ ok: false, code: 'unauthorized' });
    }
  });

  it('returns typed validation for a malformed admin read or mutation', async () => {
    const functions = await loadFunctions();

    const login = await runRequest(null, () =>
      functions.adminLogin({
        email: 'admin@gripandstance.demo',
        password: 'stance-demo-2026',
      }),
    );
    expect(login.result.ok).toBe(true);

    const badProduct = await runRequest(login.cookie, () =>
      functions.getAdminProduct(''),
    );
    expect(badProduct.result).toMatchObject({ ok: false, code: 'validation' });

    const badList = await runRequest(login.cookie, () =>
      functions.listAdminProducts({ search: 'x'.repeat(101) }),
    );
    expect(badList.result).toMatchObject({ ok: false, code: 'validation' });

    const badDelete = await runRequest(login.cookie, () =>
      functions.deleteProduct(''),
    );
    expect(badDelete.result).toMatchObject({ ok: false, code: 'validation' });

    const badUpdate = await runRequest(login.cookie, () =>
      functions.updateProduct('', {} as never),
    );
    expect(badUpdate.result).toMatchObject({ ok: false, code: 'validation' });

    const badActive = await runRequest(login.cookie, () =>
      functions.setProductActive('', true),
    );
    expect(badActive.result).toMatchObject({ ok: false, code: 'validation' });

    const badCategoryName = await runRequest(login.cookie, () =>
      functions.createCategory({ name: '   ' }),
    );
    expect(badCategoryName.result).toMatchObject({ ok: false, code: 'validation' });

    const badCategoryUpdate = await runRequest(login.cookie, () =>
      functions.updateCategory('', { name: 'Training' }),
    );
    expect(badCategoryUpdate.result).toMatchObject({ ok: false, code: 'validation' });

    // cancelOrder authorizes before parsing, so this is validation only with
    // a valid admin session.
    const badCancel = await runRequest(login.cookie, () =>
      functions.cancelOrder(''),
    );
    expect(badCancel.result).toMatchObject({ ok: false, code: 'validation' });
  });
});
