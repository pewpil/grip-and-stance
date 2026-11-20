/**
 * Demo admin authentication.
 *
 * This is SIMULATED authentication for an assessment demo, not production
 * auth. One operator identity is configured through server-only env vars:
 *
 *   ADMIN_DEMO_EMAIL
 *   ADMIN_DEMO_PASSWORD            (plaintext, simplest)
 *   ADMIN_DEMO_PASSWORD_HASH       (scrypt:<saltHex>:<hashHex>, preferred)
 *
 * The signed session cookie carries `{ admin: { email, simulated: true } }`.
 * It is tamper-evident, so the client cannot mint an admin session; it is not
 * encrypted, so it never carries a password or secret.
 */
import 'server-only';

import type { BinaryLike } from 'node:crypto';
import { createHash, scrypt as scryptCallback, timingSafeEqual } from 'node:crypto';
import { promisify } from 'node:util';
import type { RequestEvent } from '@solidjs/web';
import { getRequestEvent } from '@solidjs/web';
import type { ZodSafeParseResult } from 'zod';
import { env } from 'virtual:solid-env/server';

import {
  adminLoginSchema,
  type AdminLoginInput,
  type AdminLoginResult,
  type AdminSession,
} from '../../lib/shop/contract';
import { getSession, setSession } from '../session';
import type { SessionAdmin, SessionData } from '../session';
import { normalizeEmail } from './normalize';

const scrypt: (arg1: BinaryLike, arg2: BinaryLike, arg3: number) => Promise<unknown> = promisify(scryptCallback);

/**
 * Small in-memory lockout for the demo login. One process only; a real
 * deployment would use a shared store. Eight failures in fifteen minutes
 * lock the caller out for five minutes.
 */
const RATE_WINDOW_MS: number = 15 * 60 * 1000;
const RATE_MAX_FAILURES: number = 8;
const RATE_LOCK_MS: number = 5 * 60 * 1000;
const RATE_PRUNE_MS: number = 30 * 60 * 1000;

type AttemptRecord = {
  failures: number;
  windowStart: number;
  lockedUntil: number;
};

const attempts: Map<string, AttemptRecord> = new Map<string, AttemptRecord>();
let lastPrune: number = 0;

function clientKey(): string {
  const event: RequestEvent | undefined = getRequestEvent();
  const request: Request | undefined = event?.request;
  if (!request) return 'local';
  const forwarded: string | null = request.headers.get('x-forwarded-for');
  return (
    forwarded?.split(',')[0]?.trim() ||
    request.headers.get('x-real-ip')?.trim() ||
    'unknown'
  );
}

function pruneAttempts(now: number): void {
  if (now - lastPrune < RATE_PRUNE_MS) return;
  lastPrune = now;
  for (const [key, record] of attempts) {
    if (record.lockedUntil <= now && now - record.windowStart > RATE_WINDOW_MS) {
      attempts.delete(key);
    }
  }
}

function rateLimitState(key: string): { limited: boolean; retryAfterSeconds: number } {
  const now: number = Date.now();
  pruneAttempts(now);
  const record: AttemptRecord | undefined = attempts.get(key);
  if (!record) return { limited: false, retryAfterSeconds: 0 };

  if (record.lockedUntil > now) {
    return {
      limited: true,
      retryAfterSeconds: Math.ceil((record.lockedUntil - now) / 1000),
    };
  }

  if (now - record.windowStart > RATE_WINDOW_MS) {
    attempts.delete(key);
    return { limited: false, retryAfterSeconds: 0 };
  }

  return { limited: false, retryAfterSeconds: 0 };
}

function recordFailure(key: string): void {
  const now: number = Date.now();
  const record: AttemptRecord | undefined = attempts.get(key);
  if (!record || now - record.windowStart > RATE_WINDOW_MS) {
    attempts.set(key, { failures: 1, windowStart: now, lockedUntil: 0 });
    return;
  }

  record.failures += 1;
  if (record.failures >= RATE_MAX_FAILURES) {
    record.lockedUntil = now + RATE_LOCK_MS;
  }
}

function clearFailures(key: string): void {
  attempts.delete(key);
}

export class AdminUnauthorizedError extends Error {
  readonly code: string = 'unauthorized';

  constructor(message: string = 'Admin session required.') {
    super(message);
    this.name = 'AdminUnauthorizedError';
  }
}

function configuredEmail(): string | null {
  const value: string | undefined = env.ADMIN_DEMO_EMAIL;
  return value && value.trim() ? normalizeEmail(value) : null;
}

function configuredHash(): string | null {
  const value: string | undefined = env.ADMIN_DEMO_PASSWORD_HASH;
  return value && value.trim() ? value.trim() : null;
}

function configuredPassword(): string | null {
  const value: string | undefined = env.ADMIN_DEMO_PASSWORD;
  return value && value.length > 0 ? value : null;
}

/** True when the server has both an email and one password form. */
export function isAdminConfigured(): boolean {
  return configuredEmail() !== null && (configuredHash() !== null || configuredPassword() !== null);
}

function sha256(value: string): Buffer {
  return createHash('sha256').update(value, 'utf8').digest();
}

/** Constant-time compare of two strings of any length. */
function safeEqual(a: string, b: string): boolean {
  return timingSafeEqual(sha256(a), sha256(b));
}

type ScryptHash = { salt: Buffer; hash: Buffer };

function parseScryptHash(value: string): ScryptHash | null {
  const parts: string[] = value.split(':');
  if (parts.length !== 3 || parts[0] !== 'scrypt') return null;
  try {
    const salt: Buffer<ArrayBuffer> = Buffer.from(parts[1], 'hex');
    const hash: Buffer<ArrayBuffer> = Buffer.from(parts[2], 'hex');
    if (salt.length < 8 || hash.length < 16) return null;
    return { salt, hash };
  } catch {
    return null;
  }
}

async function verifyPassword(candidate: string): Promise<boolean> {
  const hash: string | null = configuredHash();
  if (hash) {
    const parsed: ScryptHash | null = parseScryptHash(hash);
    if (!parsed) return false;
    const derived: Buffer<ArrayBufferLike> = (await scrypt(candidate, parsed.salt, parsed.hash.length)) as Buffer;
    return timingSafeEqual(derived, parsed.hash);
  }

  const password: string | null = configuredPassword();
  return password !== null && safeEqual(candidate, password);
}

/**
 * Verifies the configured demo credentials and writes the admin session.
 * Failure is deliberately generic: it never says whether the email or the
 * password was wrong.
 */
export async function loginAdmin(input: AdminLoginInput): Promise<AdminLoginResult> {
  const key: string = clientKey();
  const limit: { limited: boolean; retryAfterSeconds: number; } = rateLimitState(key);
  if (limit.limited) {
    return {
      ok: false,
      code: 'rate-limited',
      message: 'Too many demo login attempts. Try again later.',
      retryAfterSeconds: limit.retryAfterSeconds,
    };
  }

  const parsed: ZodSafeParseResult<AdminLoginInput> = adminLoginSchema.safeParse(input);
  if (!parsed.success) {
    recordFailure(key);
    return {
      ok: false,
      code: 'invalid-credentials',
      message: 'Invalid demo email or password.',
    };
  }

  const email: string | null = configuredEmail();
  if (!email || (configuredHash() === null && configuredPassword() === null)) {
    return {
      ok: false,
      code: 'not-configured',
      message: 'Admin demo login is not configured on this server.',
    };
  }

  const emailMatches: boolean = safeEqual(normalizeEmail(parsed.data.email), email);
  // Always run the password check so a wrong email and a wrong password take
  // the same path; `emailMatches` is folded in afterwards.
  const passwordMatches: boolean = await verifyPassword(parsed.data.password);

  if (!emailMatches || !passwordMatches) {
    recordFailure(key);
    return {
      ok: false,
      code: 'invalid-credentials',
      message: 'Invalid demo email or password.',
    };
  }

  clearFailures(key);

  const session: SessionData = (await getSession()) ?? {};
  await setSession({
    ...session,
    admin: { email, simulated: true },
  });

  return { ok: true, admin: { email, simulated: true } };
}

/** Removes the admin identity, keeping the guest cart intact. */
export async function logoutAdmin(): Promise<void> {
  const session: SessionData | null = await getSession();
  if (!session) return;
  const { admin: _admin, ...rest }: SessionData = session;
  await setSession(rest);
}

/** The current admin session, or null when absent, tampered, or stale. */
export async function getAdminSession(): Promise<AdminSession | null> {
  const session: SessionData | null = await getSession();
  const admin: SessionAdmin | undefined = session?.admin;
  if (!admin || admin.simulated !== true) return null;
  if (typeof admin.email !== 'string') return null;

  const email: string | null = configuredEmail();
  if (!email) return null;
  if (normalizeEmail(admin.email) !== email) return null;

  return { email, simulated: true };
}

/** Every admin read and mutation calls this first. */
export async function requireAdmin(): Promise<AdminSession> {
  const admin: AdminSession | null = await getAdminSession();
  if (!admin) throw new AdminUnauthorizedError();
  return admin;
}
