import { describe, expect, it } from 'vitest';

import {
  adminCategoryInputSchema,
  adminLoginSchema,
  adminProductInputSchema,
  cartAddInputSchema,
  cartQuantityInputSchema,
  checkoutInputSchema,
  orderNumberSchema,
  productListInputSchema,
  productSlugSchema,
} from '../../lib/shop/contract';
import { normalizeCategoryName, normalizeEmail, slugify, toFieldErrors, deriveSku } from './normalize';
import { fromDbPaymentMethod, toDbPaymentMethod } from './payment';

const validCheckout: { name: string; email: string; contact: string; address: string; paymentMethod: 'cod'; notes: string; } = {
  name: 'Mara Reyes',
  email: 'Mara.Reyes@Example.com',
  contact: '+63 917 555 0148',
  address: 'Unit 12B, Lumen Residences, Quezon City',
  paymentMethod: 'cod' as const,
  notes: 'Leave with the concierge.',
};

describe('checkout validation', () => {
  it('accepts and trims a valid checkout', () => {
    const parsed: ReturnType<typeof checkoutInputSchema.safeParse> = checkoutInputSchema.safeParse({
      ...validCheckout,
      name: '  Mara Reyes  ',
      email: '  Mara.Reyes@Example.com  ',
      contact: '  +63 917 555 0148  ',
      address: '  Unit 12B  ',
      notes: '  Leave with the concierge.  ',
    });

    expect(parsed.success).toBe(true);
    if (!parsed.success) return;
    expect(parsed.data).toMatchObject({
      name: 'Mara Reyes',
      email: 'Mara.Reyes@Example.com',
      contact: '+63 917 555 0148',
      address: 'Unit 12B',
      notes: 'Leave with the concierge.',
      paymentMethod: 'cod',
    });
  });

  it('rejects blank or whitespace-only names with the design copy', () => {
    for (const name of ['', '   ', '\t']) {
      const parsed: ReturnType<typeof checkoutInputSchema.safeParse> = checkoutInputSchema.safeParse({ ...validCheckout, name });
      expect(parsed.success).toBe(false);
      if (parsed.success) continue;
      expect(toFieldErrors(parsed.error.issues).name).toBe('Enter a full name.');
    }
  });

  it('rejects invalid emails', () => {
    const parsed: ReturnType<typeof checkoutInputSchema.safeParse> = checkoutInputSchema.safeParse({ ...validCheckout, email: 'not-an-email' });
    expect(parsed.success).toBe(false);
    if (parsed.success) return;
    expect(toFieldErrors(parsed.error.issues).email).toBe(
      'Enter an email like name@example.com.',
    );
  });

  it('allows common phone formatting but requires at least seven digits', () => {
    expect(
      checkoutInputSchema.safeParse({ ...validCheckout, contact: '(02) 8888 1234' }).success,
    ).toBe(true);
    expect(checkoutInputSchema.safeParse({ ...validCheckout, contact: '12345' }).success).toBe(
      false,
    );
    expect(checkoutInputSchema.safeParse({ ...validCheckout, contact: '   ' }).success).toBe(false);
  });

  it('requires a delivery address and a known payment method', () => {
    expect(checkoutInputSchema.safeParse({ ...validCheckout, address: '   ' }).success).toBe(false);
    expect(
      checkoutInputSchema.safeParse({ ...validCheckout, paymentMethod: 'card' }).success,
    ).toBe(false);
  });

  it('accepts omitted notes and rejects notes over 500 characters', () => {
    expect(checkoutInputSchema.safeParse({ ...validCheckout, notes: undefined }).success).toBe(true);
    const parsed: ReturnType<typeof checkoutInputSchema.safeParse> = checkoutInputSchema.safeParse({
      ...validCheckout,
      notes: 'x'.repeat(501),
    });
    expect(parsed.success).toBe(false);
  });

  it('accepts only a UUID idempotency key and lowercases it', () => {
    const parsed: ReturnType<typeof checkoutInputSchema.parse> = checkoutInputSchema.parse({
      ...validCheckout,
      idempotencyKey: '550E8400-E29B-41D4-A716-446655440000',
    });
    expect(parsed.idempotencyKey).toBe('550e8400-e29b-41d4-a716-446655440000');
    expect(
      checkoutInputSchema.safeParse({ ...validCheckout, idempotencyKey: 'not-a-uuid' }).success,
    ).toBe(false);
    expect(checkoutInputSchema.safeParse({ ...validCheckout, idempotencyKey: undefined }).success).toBe(
      true,
    );
  });
});

describe('cart validation', () => {
  it('accepts a positive whole quantity and defaults to one', () => {
    expect(cartAddInputSchema.parse({ productId: 'p1' })).toEqual({
      productId: 'p1',
      quantity: 1,
    });
    expect(cartAddInputSchema.safeParse({ productId: 'p1', quantity: 2 }).success).toBe(true);
  });

  it('rejects zero, negative, fractional, and non-numeric quantities', () => {
    for (const quantity of [0, -1, 1.5, Number.NaN, '2']) {
      expect(cartAddInputSchema.safeParse({ productId: 'p1', quantity }).success).toBe(false);
      expect(cartQuantityInputSchema.safeParse({ productId: 'p1', quantity }).success).toBe(false);
    }
  });
});

describe('product admin validation', () => {
  const valid: { name: string; categoryId: string; priceCents: number; stock: number; active: boolean; image: string; description: string; } = {
    name: 'Grid Shell Jacket',
    categoryId: 'cat_training',
    priceCents: 369000,
    stock: 6,
    active: true,
    image: 'src/assets/garments/garment-shell.svg',
    description: 'A lightweight ripstop shell.',
  };

  it('accepts a valid product and uppercases a supplied SKU', () => {
    const parsed: ReturnType<typeof adminProductInputSchema.parse> = adminProductInputSchema.parse({ ...valid, sku: 'gs-shl-02' });
    expect(parsed.sku).toBe('GS-SHL-02');
    expect(parsed.care).toBeUndefined();
  });

  it('requires price above zero and a whole non-negative stock', () => {
    for (const priceCents of [0, -1, 1.5]) {
      expect(adminProductInputSchema.safeParse({ ...valid, priceCents }).success).toBe(false);
    }
    for (const stock of [-1, 1.5]) {
      expect(adminProductInputSchema.safeParse({ ...valid, stock }).success).toBe(false);
    }
    expect(adminProductInputSchema.safeParse({ ...valid, stock: 0 }).success).toBe(true);
  });

  it('requires a name, category, description, and a safe image reference', () => {
    expect(adminProductInputSchema.safeParse({ ...valid, name: '   ' }).success).toBe(false);
    expect(adminProductInputSchema.safeParse({ ...valid, categoryId: '' }).success).toBe(false);
    expect(adminProductInputSchema.safeParse({ ...valid, description: '' }).success).toBe(false);
    expect(
      adminProductInputSchema.safeParse({ ...valid, image: 'http://insecure.example/x.png' })
        .success,
    ).toBe(false);
    expect(
      adminProductInputSchema.safeParse({ ...valid, image: 'https://cdn.example/x.png' }).success,
    ).toBe(true);
    expect(
      adminProductInputSchema.safeParse({ ...valid, image: '/images/x.png' }).success,
    ).toBe(true);
    expect(
      adminProductInputSchema.safeParse({ ...valid, image: '//cdn.example/x.png' }).success,
    ).toBe(false);
  });

  it('keeps prices inside the int4-safe cap', () => {
    expect(adminProductInputSchema.safeParse({ ...valid, priceCents: 2_000_000 }).success).toBe(
      true,
    );
    expect(adminProductInputSchema.safeParse({ ...valid, priceCents: 2_000_001 }).success).toBe(
      false,
    );
  });

  it('keeps SKU characters limited to letters, numbers, and hyphens', () => {
    expect(adminProductInputSchema.safeParse({ ...valid, sku: 'GS SHL 01' }).success).toBe(false);
    expect(adminProductInputSchema.safeParse({ ...valid, sku: 'GS-SHL-01' }).success).toBe(true);
  });
});

describe('category and login validation', () => {
  it('rejects blank category names', () => {
    expect(adminCategoryInputSchema.safeParse({ name: '   ' }).success).toBe(false);
    expect(adminCategoryInputSchema.parse({ name: '  Training  ' }).name).toBe('Training');
  });

  it('requires a valid admin email and a password', () => {
    expect(
      adminLoginSchema.safeParse({ email: 'admin@gripandstance.demo', password: 'secret' })
        .success,
    ).toBe(true);
    expect(adminLoginSchema.safeParse({ email: 'nope', password: 'secret' }).success).toBe(false);
    expect(
      adminLoginSchema.safeParse({ email: 'admin@gripandstance.demo', password: '' }).success,
    ).toBe(false);
  });
});

describe('read input validation', () => {
  it('accepts known sorts and product slugs', () => {
    expect(productListInputSchema.safeParse({ sort: 'price-asc', search: 'tee' }).success).toBe(
      true,
    );
    expect(productListInputSchema.safeParse({ sort: 'newest' }).success).toBe(false);
    expect(productSlugSchema.safeParse('stance-pro-tee').success).toBe(true);
    expect(productSlugSchema.safeParse('Stance Pro Tee').success).toBe(false);
  });

  it('accepts GS order numbers only', () => {
    expect(orderNumberSchema.safeParse('GS-2026-0148').success).toBe(true);
    expect(orderNumberSchema.safeParse('gs-2026-0148').success).toBe(true);
    expect(orderNumberSchema.safeParse('2026-0148').success).toBe(false);
  });
});

describe('normalization', () => {
  it('normalizes emails and category keys to lower(trim())', () => {
    expect(normalizeEmail('  MARA.Reyes@Example.COM  ')).toBe('mara.reyes@example.com');
    expect(normalizeCategoryName('  Training  ')).toBe('training');
  });

  it('builds URL-safe slugs and SKUs', () => {
    expect(slugify('Pace 7" Short')).toBe('pace-7-short');
    expect(slugify('  *  ')).toBe('item');
    expect(deriveSku('pace-7-short')).toBe('GS-PACE-7-SHORT');
  });
});

describe('payment mapping', () => {
  it('round-trips every method', () => {
    for (const method of ['cod', 'ewallet', 'bank-transfer'] as const) {
      expect(fromDbPaymentMethod(toDbPaymentMethod(method))).toBe(method);
    }
    expect(toDbPaymentMethod('bank-transfer')).toBe('BankTransfer');
  });
});
