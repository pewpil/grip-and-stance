import { describe, expect, it } from 'vitest';

import type { CartView } from '../../lib/shop/contract';
import {
  buildCartView,
  cartIssues,
  diffCartForCheckout,
  emptyCartView,
  MAX_CART_LINES,
  MAX_CART_QUANTITY,
  pruneMissingCartLines,
  quantityInCart,
  removeCartLine,
  sanitizeCartLines,
  setCartLineQuantity,
  upsertCartLine,
  type CartCookieLine,
  type CartProduct,
} from './cart';

function product(overrides: Partial<CartProduct> & Pick<CartProduct, 'id'>): CartProduct {
  return {
    slug: overrides.id,
    name: 'Product',
    categoryName: 'Training',
    variant: 'size M',
    image: 'src/assets/garments/garment-tee.svg',
    priceCents: 1000,
    stock: 10,
    active: true,
    ...overrides,
  };
}

function productMap(...products: CartProduct[]): Map<string, CartProduct> {
  return new Map<string, CartProduct>(products.map((item) => [item.id, item]));
}

describe('cart cookie sanitizing', () => {
  it('drops malformed entries and merges duplicate product ids', () => {
    const lines: CartCookieLine[] = sanitizeCartLines([
      { productId: 'a', quantity: 2, priceAtAddCents: 1000 },
      { productId: 'a', quantity: 3 },
      { productId: '', quantity: 1 },
      { productId: 'b', quantity: 0 },
      { productId: 'c', quantity: 1.7 },
      { productId: 'd', quantity: 2, priceAtAddCents: -5 },
      null,
      'nope',
    ]);

    expect(lines).toEqual([
      { productId: 'a', quantity: 5, priceAtAddCents: 1000 },
      { productId: 'c', quantity: 1 },
      { productId: 'd', quantity: 2 },
    ]);
  });

  it('returns an empty list for non-arrays', () => {
    expect(sanitizeCartLines(undefined)).toEqual([]);
    expect(sanitizeCartLines({ productId: 'a' })).toEqual([]);
  });

  it('caps a merged quantity at the maximum', () => {
    expect(sanitizeCartLines([{ productId: 'a', quantity: MAX_CART_QUANTITY + 10 }])).toEqual([
      { productId: 'a', quantity: MAX_CART_QUANTITY },
    ]);
  });

  it('caps distinct lines so the signed cookie stays under the 4 KB limit', () => {
    const raw: { productId: string; quantity: number; }[] = Array.from<unknown, { productId: string; quantity: number; }>({ length: MAX_CART_LINES + 5 }, (_, index) => ({
      productId: `p${index}`,
      quantity: 1,
    }));
    const lines: CartCookieLine[] = sanitizeCartLines(raw);
    expect(lines).toHaveLength(MAX_CART_LINES);
    expect(lines.at(-1)?.productId).toBe(`p${MAX_CART_LINES - 1}`);
  });

  it('prunes lines whose product no longer exists', () => {
    const map: Map<string, CartProduct> = productMap(product({ id: 'kept' }));
    const result: { lines: CartCookieLine[]; removed: number; } = pruneMissingCartLines(
      [
        { productId: 'kept', quantity: 1 },
        { productId: 'gone', quantity: 2 },
      ],
      map,
    );
    expect(result).toEqual({
      lines: [{ productId: 'kept', quantity: 1 }],
      removed: 1,
    });
  });
});

describe('cart line mutations', () => {
  it('adds a new line and merges a repeated product instead of duplicating it', () => {
    const first: CartCookieLine[] = upsertCartLine([], 'tee', 2, 12000);
    expect(first).toEqual([{ productId: 'tee', quantity: 2, priceAtAddCents: 12000 }]);

    const merged: CartCookieLine[] = upsertCartLine(first, 'tee', 1, 12500);
    expect(merged).toEqual([{ productId: 'tee', quantity: 3, priceAtAddCents: 12500 }]);
    expect(quantityInCart(merged, 'tee')).toBe(3);
  });

  it('sets an absolute quantity and removes by product', () => {
    const lines: CartCookieLine[] = [
      { productId: 'a', quantity: 1 },
      { productId: 'b', quantity: 2 },
    ];

    expect(setCartLineQuantity(lines, 'a', 5)).toEqual([
      { productId: 'a', quantity: 5 },
      { productId: 'b', quantity: 2 },
    ]);
    expect(removeCartLine(lines, 'a')).toEqual([{ productId: 'b', quantity: 2 }]);
    expect(removeCartLine(lines, 'missing')).toHaveLength(2);
  });
});

describe('cart view', () => {
  it('computes the PHP 325.50 example from database prices', () => {
    const map: Map<string, CartProduct> = productMap(
      product({ id: 'a', priceCents: 12000, name: 'Two at 120' }),
      product({ id: 'b', priceCents: 8550, name: 'One at 85.50' }),
    );
    const view: CartView = buildCartView(
      [
        { productId: 'a', quantity: 2, priceAtAddCents: 12000 },
        { productId: 'b', quantity: 1, priceAtAddCents: 8550 },
      ],
      map,
    );

    expect(view.subtotalCents).toBe(32550);
    expect(view.totalCents).toBe(32550);
    expect(view.pieceCount).toBe(3);
    expect(view.itemCount).toBe(2);
    expect(view.checkoutReady).toBe(true);
    expect(view.issues).toEqual([]);
  });

  it('uses the current price even when the line captured an older price', () => {
    const map: Map<string, CartProduct> = productMap(product({ id: 'a', priceCents: 14000 }));
    const view: CartView = buildCartView([{ productId: 'a', quantity: 2, priceAtAddCents: 12000 }], map);

    expect(view.subtotalCents).toBe(28000);
    expect(view.issues).toHaveLength(1);
    expect(view.issues[0]).toMatchObject({
      kind: 'price-change',
      previousPriceCents: 12000,
      currentPriceCents: 14000,
    });
    expect(view.issues[0].message).toContain('₱120.00');
    expect(view.issues[0].message).toContain('₱140.00');
    expect(view.checkoutReady).toBe(false);
  });

  it('flags inactive, insufficient, and missing lines but keeps active lines visible', () => {
    const map: Map<string, CartProduct> = productMap(
      product({ id: 'tee', name: 'Tee', priceCents: 129000, stock: 10 }),
      product({ id: 'hoodie', name: 'Hoodie', priceCents: 289000, stock: 1 }),
      product({ id: 'slide', name: 'Slide', priceCents: 189000, stock: 5, active: false }),
    );

    const view: CartView = buildCartView(
      [
        { productId: 'tee', quantity: 2, priceAtAddCents: 129000 },
        { productId: 'hoodie', quantity: 2, priceAtAddCents: 289000 },
        { productId: 'slide', quantity: 1, priceAtAddCents: 189000 },
        { productId: 'gone', quantity: 1 },
      ],
      map,
    );

    expect(view.lines.map((line) => line.productId)).toEqual(['tee', 'hoodie', 'slide']);
    expect(view.issues.map((issue) => issue.kind)).toEqual([
      'insufficient-stock',
      'inactive',
      'missing',
    ]);
    expect(view.issues.find((issue) => issue.kind === 'insufficient-stock')?.message).toBe(
      'Only 1 left in stock.',
    );
    expect(view.checkoutReady).toBe(false);
  });

  it('diffCartForCheckout reports the same change list', () => {
    const map: Map<string, CartProduct> = productMap(product({ id: 'a', priceCents: 12000, stock: 0 }));
    expect(diffCartForCheckout([{ productId: 'a', quantity: 1 }], map).map((i) => i.kind)).toEqual([
      'out-of-stock',
    ]);
    expect(diffCartForCheckout([{ productId: 'a', quantity: 1 }], productMap())).toHaveLength(1);
  });

  it('a clean cart has no issues; an empty cart is never checkout-ready', () => {
    const map: Map<string, CartProduct> = productMap(product({ id: 'a', stock: 3 }));
    expect(cartIssues([{ productId: 'a', quantity: 3 }], map)).toEqual([]);
    expect(emptyCartView()).toMatchObject({
      lines: [],
      itemCount: 0,
      pieceCount: 0,
      subtotalCents: 0,
      totalCents: 0,
      checkoutReady: false,
    });
  });
});
