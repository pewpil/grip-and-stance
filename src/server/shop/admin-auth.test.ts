import { randomBytes, scryptSync } from 'node:crypto';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { commitEventResponse, createRequestEvent } from '@solidjs/web';
import type { RequestEventLocals, ResponseStub } from '@solidjs/web';
import { provideRequestEvent } from '@solidjs/web/storage';
import type { AdminLoginResult, AdminSession } from '../../lib/shop/contract';
import type { SessionData } from '../session';

type AdminAuthModule = typeof import('./admin-auth');
type SessionModule = typeof import('../session');

async function loadAdminAuth(): Promise<AdminAuthModule> {
  process.env.SESSION_SECRET = 'admin-auth-test-secret';
  vi.resetModules();
  return import('./admin-auth');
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
  delete process.env.ADMIN_DEMO_EMAIL;
  delete process.env.ADMIN_DEMO_PASSWORD;
  delete process.env.ADMIN_DEMO_PASSWORD_HASH;
  vi.resetModules();
});

describe('demo admin auth', () => {
  it('logs in with configured credentials and reads the session back', async () => {
    process.env.ADMIN_DEMO_EMAIL = 'Admin@GripAndStance.Demo';
    process.env.ADMIN_DEMO_PASSWORD = 'stance-demo-2026';
    const admin: AdminAuthModule = await loadAdminAuth();

    expect(admin.isAdminConfigured()).toBe(true);

    const login: { result: AdminLoginResult; response: Response; } = await runRequest<AdminLoginResult>(new Request('http://localhost/admin/login'), () =>
      admin.loginAdmin({ email: 'admin@gripandstance.demo', password: 'stance-demo-2026' }),
    );
    expect(login.result).toEqual({
      ok: true,
      admin: { email: 'admin@gripandstance.demo', simulated: true },
    });

    const read: { result: AdminSession | null; response: Response; } = await runRequest<AdminSession | null>(
      new Request('http://localhost/admin', {
        headers: { cookie: sessionPair(login.response) },
      }),
      () => admin.getAdminSession(),
    );
    expect(read.result).toEqual({
      email: 'admin@gripandstance.demo',
      simulated: true,
    });
  });

  it('rejects a wrong password or email with the same generic message', async () => {
    process.env.ADMIN_DEMO_EMAIL = 'admin@gripandstance.demo';
    process.env.ADMIN_DEMO_PASSWORD = 'stance-demo-2026';
    const admin: AdminAuthModule = await loadAdminAuth();

    for (const input of [
      { email: 'admin@gripandstance.demo', password: 'wrong-password' },
      { email: 'other@example.com', password: 'stance-demo-2026' },
      { email: 'not-an-email', password: 'stance-demo-2026' },
    ]) {
      const result: { result: AdminLoginResult; response: Response; } = await runRequest<AdminLoginResult>(new Request('http://localhost/admin/login'), () =>
        admin.loginAdmin(input),
      );
      expect(result.result).toEqual({
        ok: false,
        code: 'invalid-credentials',
        message: 'Invalid demo email or password.',
      });
      expect(result.response.headers.getSetCookie()).toHaveLength(0);
    }
  });

  it('supports a scrypt password hash instead of the plaintext password', async () => {
    const salt: NonSharedBuffer = randomBytes(16);
    const hash: NonSharedBuffer = scryptSync('hash-demo-password', salt, 64);
    process.env.ADMIN_DEMO_EMAIL = 'admin@gripandstance.demo';
    process.env.ADMIN_DEMO_PASSWORD_HASH = `scrypt:${salt.toString('hex')}:${hash.toString('hex')}`;
    const admin: AdminAuthModule = await loadAdminAuth();

    const ok: { result: AdminLoginResult; response: Response; } = await runRequest<AdminLoginResult>(new Request('http://localhost/admin/login'), () =>
      admin.loginAdmin({ email: 'admin@gripandstance.demo', password: 'hash-demo-password' }),
    );
    expect(ok.result.ok).toBe(true);

    const wrong: { result: AdminLoginResult; response: Response; } = await runRequest<AdminLoginResult>(new Request('http://localhost/admin/login'), () =>
      admin.loginAdmin({ email: 'admin@gripandstance.demo', password: 'nope' }),
    );
    expect(wrong.result.ok).toBe(false);
  });

  it('reports not-configured when no password form is set', async () => {
    process.env.ADMIN_DEMO_EMAIL = 'admin@gripandstance.demo';
    const admin: AdminAuthModule = await loadAdminAuth();

    expect(admin.isAdminConfigured()).toBe(false);
    const result: { result: AdminLoginResult; response: Response; } = await runRequest<AdminLoginResult>(new Request('http://localhost/admin/login'), () =>
      admin.loginAdmin({ email: 'admin@gripandstance.demo', password: 'anything' }),
    );
    expect(result.result).toMatchObject({ ok: false, code: 'not-configured' });
  });

  it('locks out repeated demo login failures', async () => {
    process.env.ADMIN_DEMO_EMAIL = 'admin@gripandstance.demo';
    process.env.ADMIN_DEMO_PASSWORD = 'stance-demo-2026';
    const admin: AdminAuthModule = await loadAdminAuth();

    for (let attempt: number = 0; attempt < 8; attempt += 1) {
      const result: { result: AdminLoginResult; response: Response; } = await runRequest<AdminLoginResult>(new Request('http://localhost/admin/login'), () =>
        admin.loginAdmin({ email: 'admin@gripandstance.demo', password: 'wrong-password' }),
      );
      expect(result.result.ok).toBe(false);
    }

    const blocked: { result: AdminLoginResult; response: Response; } = await runRequest<AdminLoginResult>(new Request('http://localhost/admin/login'), () =>
      admin.loginAdmin({ email: 'admin@gripandstance.demo', password: 'stance-demo-2026' }),
    );
    expect(blocked.result).toMatchObject({ ok: false, code: 'rate-limited' });
    if (blocked.result.ok || blocked.result.code !== 'rate-limited') return;
    expect(blocked.result.retryAfterSeconds).toBeGreaterThan(0);
  });

  it('logout removes only the admin identity', async () => {
    process.env.ADMIN_DEMO_EMAIL = 'admin@gripandstance.demo';
    process.env.ADMIN_DEMO_PASSWORD = 'stance-demo-2026';
    const admin: AdminAuthModule = await loadAdminAuth();
    const session: SessionModule = await import('../session');

    const login: { result: void; response: Response; } = await runRequest<void>(new Request('http://localhost/admin/login'), () =>
      session.setSession({
        admin: { email: 'admin@gripandstance.demo', simulated: true },
        cart: [{ productId: 'p1', quantity: 1 }],
      }),
    );

    const logout: { result: void; response: Response; } = await runRequest<void>(
      new Request('http://localhost/admin/logout', {
        headers: { cookie: sessionPair(login.response) },
      }),
      () => admin.logoutAdmin(),
    );

    const next: { result: SessionData | null; response: Response; } = await runRequest<SessionData | null>(
      new Request('http://localhost/bag', {
        headers: { cookie: sessionPair(logout.response) },
      }),
      () => session.getSession(),
    );

    expect(next.result).toEqual({ cart: [{ productId: 'p1', quantity: 1 }] });
  });

  it('requires a string admin email in the signed payload', async () => {
    process.env.ADMIN_DEMO_EMAIL = 'admin@gripandstance.demo';
    process.env.ADMIN_DEMO_PASSWORD = 'stance-demo-2026';
    const admin: AdminAuthModule = await loadAdminAuth();
    const session: SessionModule = await import('../session');

    const login: { result: void; response: Response; } = await runRequest<void>(new Request('http://localhost/admin/login'), () =>
      session.setSession({
        admin: { email: 123 as unknown as string, simulated: true },
      }),
    );

    const read: { result: AdminSession | null; response: Response; } = await runRequest<AdminSession | null>(
      new Request('http://localhost/admin', {
        headers: { cookie: sessionPair(login.response) },
      }),
      () => admin.getAdminSession(),
    );
    expect(read.result).toBeNull();
  });

  it('requireAdmin throws without a valid session', async () => {
    process.env.ADMIN_DEMO_EMAIL = 'admin@gripandstance.demo';
    process.env.ADMIN_DEMO_PASSWORD = 'stance-demo-2026';
    const admin: AdminAuthModule = await loadAdminAuth();

    await runRequest<void>(new Request('http://localhost/admin'), async () => {
      await expect(admin.requireAdmin()).rejects.toMatchObject({ code: 'unauthorized' });
    });
  });
});
