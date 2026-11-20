/**
 * Cart rules — pure functions over the signed-cookie line list.
 *
 * The cookie stores identifiers, quantities, and the price captured when a
 * line was added. It never stores a total: every amount the UI sees is
 * recomputed from the current database product row. The captured price exists
 * only so checkout can tell the shopper that a price moved.
 */
import type {
  CartIssue,
  CartLineView,
  CartView,
} from '../../lib/shop/contract';
import { formatPeso } from '../../lib/shop/format';

export type CartCookieLine = {
  productId: string;
  quantity: number;
  /** Captured when the line was added; used for change detection only. */
  priceAtAddCents?: number;
};

export type CartProduct = {
  id: string;
  slug: string;
  name: string;
  categoryName: string;
  variant: string;
  image: string;
  priceCents: number;
  stock: number;
  active: boolean;
};

export const MAX_CART_QUANTITY: number = 999;
export const MAX_CART_LINES: number = 40;

const UNAVAILABLE: string = 'This product is no longer available.';

function isRecord(value: unknown): value is Record<string, unknown> {
  return typeof value === 'object' && value !== null;
}

function positiveInteger(value: unknown): number | null {
  if (typeof value !== 'number' || !Number.isFinite(value)) return null;
  const number: number = Math.floor(value);
  if (!Number.isInteger(number) || number < 1) return null;
  return number;
}

function quantityInteger(value: unknown): number | null {
  const number: number | null = positiveInteger(value);
  return number === null ? null : Math.min(number, MAX_CART_QUANTITY);
}

/**
 * Repairs whatever the signed cookie carries: unknown entries dropped,
 * duplicate product ids merged, quantities rounded into 1…999.
 */
export function sanitizeCartLines(raw: unknown): CartCookieLine[] {
  if (!Array.isArray(raw)) return [];

  const merged: Map<string, CartCookieLine> = new Map<string, CartCookieLine>();

  for (const entry of raw) {
    if (!isRecord(entry)) continue;
    if (typeof entry.productId !== 'string') continue;

    const productId: string = entry.productId.trim();
    if (!productId || productId.length > 64) continue;

    const quantity: number | null = quantityInteger(entry.quantity);
    if (quantity === null) continue;

    const previous: CartCookieLine | undefined = merged.get(productId);
    const nextQuantity: number = Math.min(
      MAX_CART_QUANTITY,
      (previous?.quantity ?? 0) + quantity,
    );

    const incomingPrice: number | null = positiveInteger(entry.priceAtAddCents);
    const priceAtAddCents: number | undefined = incomingPrice ?? previous?.priceAtAddCents;
    merged.set(productId, {
      productId,
      quantity: nextQuantity,
      ...(priceAtAddCents === undefined ? {} : { priceAtAddCents }),
    });
  }

  return [...merged.values()].slice(0, MAX_CART_LINES);
}

/**
 * Drops cookie lines whose product no longer exists. Callers write the pruned
 * list back so the 4 KB cookie does not keep dead ids forever.
 */
export function pruneMissingCartLines(
  lines: readonly CartCookieLine[],
  products: ReadonlyMap<string, CartProduct>,
): { lines: CartCookieLine[]; removed: number } {
  const pruned: CartCookieLine[] = lines.filter((line) => products.has(line.productId));
  return { lines: pruned, removed: lines.length - pruned.length };
}

export function findCartLine(
  lines: readonly CartCookieLine[],
  productId: string,
): CartCookieLine | undefined {
  return lines.find((line) => line.productId === productId);
}

/** Quantity already in the bag for a product, before a new add. */
export function quantityInCart(
  lines: readonly CartCookieLine[],
  productId: string,
): number {
  return findCartLine(lines, productId)?.quantity ?? 0;
}

/** Adds to an existing line instead of creating a duplicate. */
export function upsertCartLine(
  lines: readonly CartCookieLine[],
  productId: string,
  quantity: number,
  priceAtAddCents: number,
): CartCookieLine[] {
  const safeQuantity: number = positiveInteger(quantity) ?? 1;
  const existing: CartCookieLine | undefined = findCartLine(lines, productId);
  const next: CartCookieLine = {
    productId,
    quantity: Math.min(
      MAX_CART_QUANTITY,
      (existing?.quantity ?? 0) + safeQuantity,
    ),
    priceAtAddCents,
  };
  return existing
    ? lines.map((line) => (line.productId === productId ? next : line))
    : [...lines, next];
}

/** Sets an absolute quantity; the service validates it against stock. */
export function setCartLineQuantity(
  lines: readonly CartCookieLine[],
  productId: string,
  quantity: number,
): CartCookieLine[] {
  return lines.map((line) =>
    line.productId === productId
      ? { ...line, quantity: Math.min(MAX_CART_QUANTITY, Math.max(1, quantity)) }
      : line,
  );
}

export function removeCartLine(
  lines: readonly CartCookieLine[],
  productId: string,
): CartCookieLine[] {
  return lines.filter((line) => line.productId !== productId);
}

/**
 * Every reason a line cannot go to checkout. Covers missing, inactive,
 * out-of-stock, quantity above stock, and a price that moved since the add.
 */
export function cartIssues(
  lines: readonly CartCookieLine[],
  products: ReadonlyMap<string, CartProduct>,
): CartIssue[] {
  const issues: CartIssue[] = [];

  for (const line of lines) {
    const product: CartProduct | undefined = products.get(line.productId);

    if (!product) {
      issues.push({
        productId: line.productId,
        name: 'Unavailable product',
        kind: 'missing',
        message: UNAVAILABLE,
        requestedQuantity: line.quantity,
        availableStock: null,
        previousPriceCents: line.priceAtAddCents ?? null,
        currentPriceCents: null,
      });
      continue;
    }

    if (!product.active) {
      issues.push({
        productId: product.id,
        name: product.name,
        kind: 'inactive',
        message: `${product.name} is no longer available.`,
        requestedQuantity: line.quantity,
        availableStock: product.stock,
        previousPriceCents: line.priceAtAddCents ?? null,
        currentPriceCents: product.priceCents,
      });
    }

    if (product.stock < 1) {
      issues.push({
        productId: product.id,
        name: product.name,
        kind: 'out-of-stock',
        message: `${product.name} is out of stock.`,
        requestedQuantity: line.quantity,
        availableStock: 0,
        previousPriceCents: line.priceAtAddCents ?? null,
        currentPriceCents: product.priceCents,
      });
    } else if (line.quantity > product.stock) {
      issues.push({
        productId: product.id,
        name: product.name,
        kind: 'insufficient-stock',
        message: `Only ${product.stock} left in stock.`,
        requestedQuantity: line.quantity,
        availableStock: product.stock,
        previousPriceCents: line.priceAtAddCents ?? null,
        currentPriceCents: product.priceCents,
      });
    }

    if (
      line.priceAtAddCents !== undefined &&
      line.priceAtAddCents !== product.priceCents
    ) {
      issues.push({
        productId: product.id,
        name: product.name,
        kind: 'price-change',
        message: `The price changed from ${formatPeso(
          line.priceAtAddCents,
        )} to ${formatPeso(product.priceCents)}.`,
        requestedQuantity: line.quantity,
        availableStock: product.stock,
        previousPriceCents: line.priceAtAddCents,
        currentPriceCents: product.priceCents,
      });
    }
  }

  return issues;
}

/**
 * Builds the UI-facing cart from the cookie lines and current products.
 * Totals always use the current price; inactive lines remain visible so the
 * shopper can remove them.
 */
export function buildCartView(
  lines: readonly CartCookieLine[],
  products: ReadonlyMap<string, CartProduct>,
): CartView {
  const views: CartLineView[] = [];
  let pieceCount: number = 0;
  let subtotalCents: number = 0;

  for (const line of lines) {
    const product: CartProduct | undefined = products.get(line.productId);
    if (!product) continue;

    const lineTotalCents: number = product.priceCents * line.quantity;
    pieceCount += line.quantity;
    subtotalCents += lineTotalCents;

    views.push({
      productId: product.id,
      slug: product.slug,
      name: product.name,
      categoryName: product.categoryName,
      variant: product.variant,
      image: product.image,
      quantity: line.quantity,
      unitPriceCents: product.priceCents,
      priceAtAddCents: line.priceAtAddCents ?? null,
      lineTotalCents,
      stock: product.stock,
      active: product.active,
    });
  }

  const issues: CartIssue[] = cartIssues(lines, products);

  return {
    lines: views,
    itemCount: views.length,
    pieceCount,
    subtotalCents,
    totalCents: subtotalCents,
    issues,
    checkoutReady: views.length > 0 && issues.length === 0,
  };
}

/** The changed lines that force a review before an order can be saved. */
export function diffCartForCheckout(
  lines: readonly CartCookieLine[],
  products: ReadonlyMap<string, CartProduct>,
): CartIssue[] {
  return cartIssues(lines, products);
}

/** Empty-cart result used by every cart mutation. */
export function emptyCartView(): CartView {
  return {
    lines: [],
    itemCount: 0,
    pieceCount: 0,
    subtotalCents: 0,
    totalCents: 0,
    issues: [],
    checkoutReady: false,
  };
}
