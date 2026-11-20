/**
 * Server-side normalization helpers. Pure: no database, no request scope.
 *
 * The database enforces `name_normalized = lower(btrim(name))` and
 * `email_normalized = lower(btrim(email))`; these helpers produce exactly
 * those values so validation and persistence agree.
 */

/** Lowercase + trim. The stored normalized email. */
export function normalizeEmail(email: string): string {
  return email.trim().toLowerCase();
}

/** Lowercase + trim; the category uniqueness key. */
export function normalizeCategoryName(name: string): string {
  return name.trim().toLowerCase();
}

/** A URL-safe slug, capped at 80 characters. */
export function slugify(value: string): string {
  const slug: string = value
    .normalize('NFKD')
    .replace(/[\u0300-\u036f]/g, '')
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/^-+|-+$/g, '')
    .slice(0, 80)
    .replace(/-+$/g, '');
  return slug || 'item';
}

/**
 * Picks the first free slug: `base`, `base-2`, `base-3`, … The caller supplies
 * the set of already-used slugs. Deterministic and testable.
 */
export function uniqueSlug(base: string, used: ReadonlySet<string>, fallback: string = 'item'): string {
  const root: string = slugify(base) || fallback;
  if (!used.has(root)) return root;
  for (let suffix: number = 2; suffix < 10_000; suffix += 1) {
    const candidate: string = `${root}-${suffix}`;
    if (!used.has(candidate)) return candidate;
  }
  return `${root}-${Date.now().toString(36)}`;
}

/** Uppercase SKU made from a slug, capped at 40 characters. */
export function deriveSku(slug: string): string {
  const compact: string = slug
    .toUpperCase()
    .replace(/[^A-Z0-9]+/g, '-')
    .replace(/^-+|-+$/g, '')
    .slice(0, 32)
    .replace(/-+$/g, '');
  return `GS-${compact || 'ITEM'}`;
}

/** Unique SKU candidate against the supplied used set. */
export function uniqueSku(base: string, used: ReadonlySet<string>): string {
  const root: string = base.slice(0, 32).replace(/-+$/g, '') || 'GS-ITEM';
  if (!used.has(root)) return root;
  for (let suffix: number = 2; suffix < 10_000; suffix += 1) {
    const candidate: string = `${root}-${suffix}`.slice(0, 40);
    if (!used.has(candidate)) return candidate;
  }
  return `${root}-${Date.now().toString(36)}`.slice(0, 40);
}

/** The digits of a phone number, used only to validate, never stored. */
export function digitsOnly(value: string): string {
  return value.replace(/\D/g, '');
}

/** First message per field from a Zod error. */
export function toFieldErrors(
  issues: readonly { path: readonly PropertyKey[]; message: string }[],
): Record<string, string> {
  const errors: Record<string, string> = {};
  for (const issue of issues) {
    const key: string = String(issue.path[0] ?? 'form');
    if (!(key in errors)) errors[key] = issue.message;
  }
  return errors;
}
