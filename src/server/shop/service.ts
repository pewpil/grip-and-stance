/**
 * Shop domain service: all Prisma reads and writes live here.
 *
 * Server-only. Route handlers and "use server" functions stay thin and call
 * these functions after validation and authorization. Money is integer
 * centavos everywhere; totals are always recomputed from database rows.
 */
import 'server-only';

import type { Category, Order, OrderItem, Product } from '@prisma/client';
import { Prisma } from '@prisma/client';
import type { z, ZodSafeParseResult } from 'zod';

import {
  adminCategoryInputSchema,
  adminIdSchema,
  adminOrderListInputSchema,
  adminOrderStatusInputSchema,
  adminProductInputSchema,
  adminProductListInputSchema,
  cartAddInputSchema,
  cartQuantityInputSchema,
  cartRemoveInputSchema,
  checkoutInputSchema,
  orderNumberSchema,
  productListInputSchema,
  productSlugSchema,
  type AdminCategoryDeleteResult,
  type AdminCategoryInput,
  type AdminCategoryMutationResult,
  type AdminCategoryView,
  type AdminCustomerView,
  type AdminLoginInput,
  type AdminLoginResult,
  type AdminOrderDetail,
  type AdminOrderStatusResult,
  type AdminOrderSummary,
  type AdminOverview,
  type AdminProductDeleteResult,
  type AdminProductInput,
  type AdminProductListInput,
  type AdminProductListResult,
  type AdminProductMutationResult,
  type AdminProductStatus,
  type AdminProductView,
  type AdminSession,
  type CartIssue,
  type CartMutationResult,
  type CartView,
  type CategoryView,
  type CheckoutInput,
  type CheckoutResult,
  type OrderItemView,
  type OrderStatus,
  type OrderView,
  type Paginated,
  type ProductDetailResult,
  type ProductListInput,
  type ProductListResult,
  type ProductView,
  type SortOption,
  type StorefrontCategory,
} from '../../lib/shop/contract';
import { nextOrderStatus, canCancelOrder, canTransitionOrder, statusTimestampField } from '../../lib/shop/order-status';
import { db } from '../db';
import { getSession } from '../session';
import type { SessionData, SessionLastOrder } from '../session';
import { getAdminSession, loginAdmin, logoutAdmin, requireAdmin } from './admin-auth';
import {
  buildCartView,
  diffCartForCheckout,
  emptyCartView,
  MAX_CART_LINES,
  pruneMissingCartLines,
  quantityInCart,
  removeCartLine,
  setCartLineQuantity,
  upsertCartLine,
  type CartCookieLine,
  type CartProduct,
} from './cart';
import {
  clearCartSession,
  completeCheckoutSession,
  readCartSession,
  writeCartSession,
} from './cart-session';
import { deriveSku, normalizeCategoryName, normalizeEmail, toFieldErrors, uniqueSku, uniqueSlug } from './normalize';
import {
  buildOrderLines,
  buildOrderTimeline,
  deriveCustomers,
  formatOrderNumber,
  isOrderAmountSupported,
  OrderAmountTooLargeError,
  serializeDate,
  type CustomerOrderRow,
  type OrderLinesDraft,
} from './orders';
import { fromDbPaymentMethod, toDbPaymentMethod } from './payment';
import {
  isOrderNumberConflict,
  isSerializationFailure,
  isUniqueConflict,
} from './unique-conflict';

/* -------------------------------------------------------------------------- */
/* Errors and small helpers                                                   */
/* -------------------------------------------------------------------------- */

export class InputError extends Error {
  fieldErrors: Record<string, string>;

  constructor(fieldErrors: Record<string, string>, message = 'Check the highlighted fields.') {
    super(message);
    this.name = 'InputError';
    this.fieldErrors = fieldErrors;
  }
}

class CartChangedError extends Error {
  constructor() {
    super('The bag changed before checkout.');
    this.name = 'CartChangedError';
  }
}

function parseOrThrow<T>(result: { success: true; data: T } | { success: false; error: { issues: readonly { path: readonly PropertyKey[]; message: string }[] } }): T {
  if (!result.success) {
    throw new InputError(toFieldErrors(result.error.issues));
  }
  return result.data;
}

function isNotFound(error: unknown): boolean {
  return error instanceof Prisma.PrismaClientKnownRequestError && error.code === 'P2025';
}

/* -------------------------------------------------------------------------- */
/* Mapping                                                                    */
/* -------------------------------------------------------------------------- */

type ProductRow = Product & { category: Category };
type AdminProductRow = ProductRow & { _count: { orderItems: number } };
type CategoryWithProductCount = Category & { _count: { products: number } };
type CategoryCountRow = { categoryId: string; _count: { _all: number } };

function toProductView(product: ProductRow): ProductView {
  return {
    id: product.id,
    slug: product.slug,
    sku: product.sku,
    name: product.name,
    category: {
      id: product.category.id,
      slug: product.category.slug,
      name: product.category.name,
    },
    priceCents: product.priceCents,
    stock: product.stock,
    active: product.active,
    description: product.description,
    care: product.care,
    variant: product.variant,
    image: product.image,
    available: product.active && product.stock > 0,
  };
}

function toCartProduct(product: ProductRow): CartProduct {
  return {
    id: product.id,
    slug: product.slug,
    name: product.name,
    categoryName: product.category.name,
    variant: product.variant,
    image: product.image,
    priceCents: product.priceCents,
    stock: product.stock,
    active: product.active,
  };
}

function toCartProductMap(products: readonly ProductRow[]): Map<string, CartProduct> {
  return new Map<string, CartProduct>(
    products.map((product): [string, CartProduct] => [product.id, toCartProduct(product)]),
  );
}

function toOrderView(order: Order & { items: OrderItem[] }): OrderView {
  const items: OrderItemView[] = order.items.map((item) => ({
    productId: item.productId,
    name: item.snapshotName,
    quantity: item.quantity,
    unitPriceCents: item.snapshotPriceCents,
    lineTotalCents: item.lineTotalCents,
  }));

  return {
    id: order.id,
    orderNumber: order.orderNumber,
    status: order.status,
    paymentMethod: fromDbPaymentMethod(order.paymentMethod),
    customer: {
      name: order.customerName,
      email: order.email,
      contact: order.contact,
      address: order.address,
    },
    notes: order.notes ?? '',
    items,
    itemCount: items.length,
    pieceCount: items.reduce((sum, item) => sum + item.quantity, 0),
    subtotalCents: order.subtotalCents,
    totalCents: order.totalCents,
    createdAt: serializeDate(order.createdAt),
  };
}

type OrderWithItems = Order & { items: OrderItem[] };
type OrderItemsInclude = {
  items: { orderBy: ({ createdAt: 'asc' } | { id: 'asc' })[] };
};

function toAdminOrderDetail(order: OrderWithItems): AdminOrderDetail {
  const view: OrderView = toOrderView(order);
  return {
    ...view,
    emailNormalized: order.emailNormalized,
    updatedAt: serializeDate(order.updatedAt),
    cancelledAt: order.cancelledAt ? serializeDate(order.cancelledAt) : null,
    timeline: buildOrderTimeline(order),
    nextStatus: nextOrderStatus(order.status),
    canCancel: canCancelOrder(order.status),
  };
}

type OrderWithQuantities = Order & { items: { quantity: number }[] };
type AdminOverviewTransactionResult = [
  number,
  number,
  number,
  number,
  { _sum: { totalCents: number | null } },
  { emailNormalized: string }[],
  OrderWithQuantities[],
];

function toAdminOrderSummary(order: OrderWithQuantities): AdminOrderSummary {
  return {
    id: order.id,
    orderNumber: order.orderNumber,
    customerName: order.customerName,
    email: order.email,
    emailNormalized: order.emailNormalized,
    totalCents: order.totalCents,
    itemCount: order.items.length,
    pieceCount: order.items.reduce((sum, item) => sum + item.quantity, 0),
    paymentMethod: fromDbPaymentMethod(order.paymentMethod),
    status: order.status,
    createdAt: serializeDate(order.createdAt),
  };
}

function toAdminProduct(product: AdminProductRow): AdminProductView {
  return {
    ...toProductView(product),
    createdAt: serializeDate(product.createdAt),
    updatedAt: serializeDate(product.updatedAt),
    orderItemCount: product._count.orderItems,
  };
}

function toAdminCategory(category: CategoryWithProductCount): AdminCategoryView {
  return {
    id: category.id,
    name: category.name,
    slug: category.slug,
    productCount: category._count.products,
    createdAt: serializeDate(category.createdAt),
    updatedAt: serializeDate(category.updatedAt),
  };
}

/* -------------------------------------------------------------------------- */
/* Customer catalogue                                                         */
/* -------------------------------------------------------------------------- */

export async function listProducts(rawInput: unknown): Promise<ProductListResult> {
  const input: ProductListInput = parseOrThrow<ProductListInput>(productListInputSchema.safeParse(rawInput ?? {}));
  const search: string | undefined = input.search?.trim();
  const categorySlug: string | undefined = input.category?.trim();
  const sort: SortOption = input.sort ?? 'featured';

  const where: Prisma.ProductWhereInput = {
    active: true,
    ...(search ? { name: { contains: search, mode: 'insensitive' } } : {}),
    ...(categorySlug ? { category: { slug: categorySlug } } : {}),
  };

  const orderBy: Prisma.ProductOrderByWithRelationInput[] =
    sort === 'price-asc'
      ? [{ priceCents: 'asc' }, { name: 'asc' }]
      : sort === 'price-desc'
        ? [{ priceCents: 'desc' }, { name: 'asc' }]
        : [{ createdAt: 'asc' }, { name: 'asc' }];

  const [products, categories, counts]: [
    ProductRow[],
    CategoryView[],
    CategoryCountRow[],
  ] = await Promise.all([
    db.product.findMany({ where, orderBy, include: { category: true } }),
    db.category.findMany({
      orderBy: { createdAt: 'asc' },
      select: { id: true, slug: true, name: true },
    }),
    db.product.groupBy({
      by: ['categoryId'],
      where: { active: true },
      _count: { _all: true },
    }),
  ]);

  const countByCategory: Map<string, number> = new Map<string, number>(
    counts.map((row): [string, number] => [row.categoryId, row._count._all]),
  );
  const storefrontCategories: StorefrontCategory[] = categories
    .map((category) => ({
      id: category.id,
      slug: category.slug,
      name: category.name,
      productCount: countByCategory.get(category.id) ?? 0,
    }))
    .filter((category) => category.productCount > 0);

  return {
    items: products.map(toProductView),
    total: products.length,
    categories: storefrontCategories,
  };
}

/** Active product by slug; inactive, unknown, and malformed slugs return null. */
export async function getProductBySlug(rawSlug: unknown): Promise<ProductDetailResult | null> {
  const parsed: ZodSafeParseResult<string> = productSlugSchema.safeParse(rawSlug);
  if (!parsed.success) return null;
  const slug: string = parsed.data;

  const product: ProductRow | null = await db.product.findFirst({
    where: { slug, active: true },
    include: { category: true },
  });
  if (!product) return null;

  const related: ProductRow[] = await db.product.findMany({
    where: {
      active: true,
      stock: { gt: 0 },
      categoryId: product.categoryId,
      id: { not: product.id },
    },
    orderBy: [{ createdAt: 'asc' }, { name: 'asc' }],
    take: 2,
    include: { category: true },
  });

  return {
    product: toProductView(product),
    related: related.map(toProductView),
  };
}

export async function listStorefrontCategories(): Promise<StorefrontCategory[]> {
  const { categories }: ProductListResult = await listProducts({});
  return categories;
}

/* -------------------------------------------------------------------------- */
/* Cart                                                                       */
/* -------------------------------------------------------------------------- */

async function fetchCartProducts(ids: readonly string[]): Promise<ProductRow[]> {
  if (ids.length === 0) return [];
  return db.product.findMany({
    where: { id: { in: [...new Set<string>(ids)] } },
    include: { category: true },
  });
}

async function buildCurrentCart(lines: readonly CartCookieLine[]): Promise<CartView> {
  if (lines.length === 0) return emptyCartView();
  const products: ProductRow[] = await fetchCartProducts(lines.map((line) => line.productId));
  const productMap: Map<string, CartProduct> = toCartProductMap(products);
  const pruned: { lines: CartCookieLine[]; removed: number; } = pruneMissingCartLines(lines, productMap);
  return buildCartView(pruned.lines, productMap);
}

export async function getCart(): Promise<CartView> {
  const lines: CartCookieLine[] = await readCartSession();
  if (lines.length === 0) return emptyCartView();

  const products: ProductRow[] = await fetchCartProducts(lines.map((line) => line.productId));
  const productMap: Map<string, CartProduct> = toCartProductMap(products);
  const pruned: { lines: CartCookieLine[]; removed: number; } = pruneMissingCartLines(lines, productMap);

  // Missing products (hard-deleted before any order referenced them) are
  // dropped from the signed cookie, not just from the view.
  if (pruned.removed > 0) await writeCartSession(pruned.lines);

  return buildCartView(pruned.lines, productMap);
}

async function cartFailure(
  code: 'validation' | 'unavailable' | 'insufficient-stock' | 'not-in-cart' | 'cart-full',
  message: string,
  lines: readonly CartCookieLine[],
  fieldErrors?: Record<string, string>,
): Promise<CartMutationResult> {
  const cart: CartView = await buildCurrentCart(lines);
  return { ok: false, code, message, cart, ...(fieldErrors ? { fieldErrors } : {}) };
}

/** Persists pruned lines and returns the UI view from the same product read. */
async function persistCartAndView(lines: readonly CartCookieLine[]): Promise<CartView> {
  const products: ProductRow[] = await fetchCartProducts(lines.map((line) => line.productId));
  const productMap: Map<string, CartProduct> = toCartProductMap(products);
  const pruned: { lines: CartCookieLine[]; removed: number; } = pruneMissingCartLines(lines, productMap);
  await writeCartSession(pruned.lines);
  return buildCartView(pruned.lines, productMap);
}

export async function addToCart(rawInput: unknown): Promise<CartMutationResult> {
  const lines: CartCookieLine[] = await readCartSession();
  const parsed: ZodSafeParseResult<{ productId: string; quantity: number }> = cartAddInputSchema.safeParse(rawInput);
  if (!parsed.success) {
    return cartFailure('validation', 'Check the quantity.', lines, toFieldErrors(parsed.error.issues));
  }

  const productId: string = parsed.data.productId;
  const quantity: number = parsed.data.quantity;
  const product: ProductRow | null = await db.product.findUnique({
    where: { id: productId },
    include: { category: true },
  });

  if (!product || !product.active) {
    return cartFailure('unavailable', 'This product is no longer available.', lines);
  }
  if (product.stock < 1) {
    return cartFailure('insufficient-stock', 'This product is out of stock.', lines);
  }

  // Drop lines whose product was hard-deleted before counting the cart cap.
  const products: ProductRow[] = await fetchCartProducts([
    ...lines.map((line) => line.productId),
    productId,
  ]);
  const productMap: Map<string, CartProduct> = toCartProductMap(products);
  const currentLines: CartCookieLine[] = pruneMissingCartLines(lines, productMap).lines;

  const alreadyInCart: boolean = currentLines.some((line) => line.productId === productId);
  if (!alreadyInCart && currentLines.length >= MAX_CART_LINES) {
    return cartFailure(
      'cart-full',
      `Your bag is limited to ${MAX_CART_LINES} different items.`,
      lines,
    );
  }

  const requested: number = quantityInCart(currentLines, productId) + quantity;
  if (requested > product.stock) {
    return cartFailure(
      'insufficient-stock',
      `Only ${product.stock} left in stock.`,
      lines,
    );
  }

  const next: CartCookieLine[] = upsertCartLine(currentLines, productId, quantity, product.priceCents);
  return { ok: true, cart: await persistCartAndView(next) };
}

export async function updateCartQuantity(rawInput: unknown): Promise<CartMutationResult> {
  const lines: CartCookieLine[] = await readCartSession();
  const parsed: ZodSafeParseResult<{ productId: string; quantity: number }> = cartQuantityInputSchema.safeParse(rawInput);
  if (!parsed.success) {
    return cartFailure('validation', 'Check the quantity.', lines, toFieldErrors(parsed.error.issues));
  }

  const { productId, quantity }: { productId: string; quantity: number; } = parsed.data;
  if (!lines.some((line) => line.productId === productId)) {
    return cartFailure('not-in-cart', 'That item is not in your bag.', lines);
  }

  const product: ProductRow | null = await db.product.findUnique({
    where: { id: productId },
    include: { category: true },
  });
  if (!product || !product.active) {
    return cartFailure('unavailable', 'This product is no longer available.', lines);
  }
  if (quantity > product.stock) {
    return cartFailure(
      'insufficient-stock',
      `Only ${product.stock} left in stock.`,
      lines,
    );
  }

  const next: CartCookieLine[] = setCartLineQuantity(lines, productId, quantity);
  return { ok: true, cart: await persistCartAndView(next) };
}

export async function removeFromCart(rawInput: unknown): Promise<CartMutationResult> {
  const lines: CartCookieLine[] = await readCartSession();
  const parsed: ZodSafeParseResult<{ productId: string }> = cartRemoveInputSchema.safeParse(rawInput);
  if (!parsed.success) {
    return cartFailure('validation', 'That item is not in your bag.', lines, toFieldErrors(parsed.error.issues));
  }

  const next: CartCookieLine[] = removeCartLine(lines, parsed.data.productId);
  return { ok: true, cart: await persistCartAndView(next) };
}

export async function clearCart(): Promise<CartMutationResult> {
  await clearCartSession();
  return { ok: true, cart: emptyCartView() };
}

/**
 * Explicit "review and accept": rewrites the add-time price baseline to the
 * current database price. Checkout never does this implicitly, so a price
 * change always requires this second action.
 */
export async function syncCartPrices(): Promise<CartView> {
  const lines: CartCookieLine[] = await readCartSession();
  const products: ProductRow[] = await fetchCartProducts(lines.map((line) => line.productId));
  const productMap: Map<string, ProductRow> = new Map<string, ProductRow>(
    products.map((product): [string, ProductRow] => [product.id, product]),
  );

  const next: CartCookieLine[] = [];
  for (const line of lines) {
    const product: ProductRow | undefined = productMap.get(line.productId);
    if (!product) continue;
    next.push({
      productId: line.productId,
      quantity: line.quantity,
      priceAtAddCents: product.priceCents,
    });
  }

  await writeCartSession(next);
  return buildCartView(next, toCartProductMap(products));
}

/* -------------------------------------------------------------------------- */
/* Checkout                                                                   */
/* -------------------------------------------------------------------------- */

/** Allocates `GS-YYYY-NNNN` inside the order transaction. */
async function allocateOrderNumber(tx: Prisma.TransactionClient): Promise<string> {
  // Serializes number allocation for concurrent checkouts; released at commit.
  await tx.$executeRaw`SELECT pg_advisory_xact_lock(hashtext('grip-and-stance:order-number'))`;

  const year: number = new Date().getUTCFullYear();
  const rows: { max_sequence: number | null; }[] = await tx.$queryRaw<{ max_sequence: number | null }[]>`
    SELECT MAX((SUBSTRING(order_number FROM '^GS-[0-9]{4}-([0-9]+)$'))::int) AS max_sequence
    FROM orders
    WHERE order_number LIKE ${`GS-${year}-%`}
  `;

  const highest: number = rows[0]?.max_sequence ?? 0;
  return formatOrderNumber(year, highest + 1);
}

/** Stable order-item order for confirmation, admin detail, and seed reads. */
function orderItemsInclude(): OrderItemsInclude {
  return {
    items: {
      orderBy: [{ createdAt: 'asc' as const }, { id: 'asc' as const }],
    },
  };
}

async function findOrderByIdempotencyKey(key: string): Promise<OrderWithItems | null> {
  return db.order.findUnique({
    where: { idempotencyKey: key },
    include: orderItemsInclude(),
  });
}

export async function checkout(rawInput: unknown): Promise<CheckoutResult> {
  const parsed: ZodSafeParseResult<CheckoutInput> = checkoutInputSchema.safeParse(rawInput);
  if (!parsed.success) {
    return {
      ok: false,
      code: 'validation',
      message: 'Check the highlighted fields.',
      fieldErrors: toFieldErrors(parsed.error.issues),
    };
  }

  const input: CheckoutInput = parsed.data;

  // A retry may arrive after the first request cleared the cart, so resolve
  // the idempotency key before the empty-cart check.
  if (input.idempotencyKey) {
    const existing: OrderWithItems | null = await findOrderByIdempotencyKey(input.idempotencyKey);
    if (existing) {
      if (existing.emailNormalized !== normalizeEmail(input.email)) {
        return {
          ok: false,
          code: 'server-error',
          message: 'This checkout key is already in use.',
        };
      }
      try {
        await completeCheckoutSession(existing.orderNumber, existing.emailNormalized);
      } catch (error) {
        console.error('checkout: idempotent retry could not refresh the session', error);
      }
      return { ok: true, order: toOrderView(existing) };
    }
  }

  const lines: CartCookieLine[] = await readCartSession();
  if (lines.length === 0) {
    return { ok: false, code: 'empty-cart', message: 'Your bag is empty.' };
  }

  const ids: string[] = lines.map((line) => line.productId);

  // Fast pre-check outside the transaction gives a useful review response.
  const preProducts: ProductRow[] = await fetchCartProducts(ids);
  const preMap: Map<string, CartProduct> = toCartProductMap(preProducts);
  const changes: CartIssue[] = diffCartForCheckout(lines, preMap);
  if (changes.length > 0) {
    return {
      ok: false,
      code: 'cart-changed',
      message: 'Price or availability changed. Review your bag and try again.',
      changes,
      cart: buildCartView(lines, preMap),
    };
  }
  if (!isOrderAmountSupported(lines, preMap)) {
    return {
      ok: false,
      code: 'validation',
      message: 'This order total is too large.',
      fieldErrors: {},
    };
  }

  const runCheckoutTransaction: () => Promise<OrderWithItems> = () =>
    db.$transaction(
      async (tx) => {
        // Re-read authoritative price, activity, and stock inside the tx.
        const products: ProductRow[] = await tx.product.findMany({
          where: { id: { in: [...new Set<string>(ids)] } },
          include: { category: true },
        });
        const productMap: Map<string, CartProduct> = toCartProductMap(products);

        const transactionChanges: CartIssue[] = diffCartForCheckout(lines, productMap);
        if (transactionChanges.length > 0) {
          throw new CartChangedError();
        }
        if (!isOrderAmountSupported(lines, productMap)) {
          throw new OrderAmountTooLargeError();
        }

        // Atomic guarded decrement: stock can never go below zero.
        for (const line of lines) {
          const updated: Prisma.BatchPayload = await tx.product.updateMany({
            where: {
              id: line.productId,
              active: true,
              stock: { gte: line.quantity },
            },
            data: { stock: { decrement: line.quantity } },
          });
          if (updated.count !== 1) throw new CartChangedError();
        }

        const orderNumber: string = await allocateOrderNumber(tx);
        const { lines: orderLines, subtotalCents }: OrderLinesDraft = buildOrderLines(lines, productMap);

        return tx.order.create({
          data: {
            orderNumber,
            idempotencyKey: input.idempotencyKey ?? null,
            customerName: input.name,
            email: input.email,
            emailNormalized: normalizeEmail(input.email),
            contact: input.contact,
            address: input.address,
            paymentMethod: toDbPaymentMethod(input.paymentMethod),
            notes: input.notes?.trim() ? input.notes.trim() : null,
            status: 'Pending',
            subtotalCents,
            totalCents: subtotalCents,
            items: { create: orderLines },
          },
          include: orderItemsInclude(),
        });
      },
      { isolationLevel: Prisma.TransactionIsolationLevel.Serializable, timeout: 20_000 },
    );

  let order: OrderWithItems | null = null;
  let existingOrder: OrderWithItems | null = null;
  let lastError: unknown;

  try {
    for (let attempt: number = 0; attempt < 3; attempt += 1) {
      try {
        order = await runCheckoutTransaction();
        break;
      } catch (error) {
        lastError = error;

        if (error instanceof CartChangedError || error instanceof OrderAmountTooLargeError) {
          throw error;
        }

        if (isSerializationFailure(error)) {
          if (attempt < 2) continue;
          throw error;
        }

        if (isUniqueConflict(error)) {
          if (input.idempotencyKey) {
            const existing: OrderWithItems | null = await findOrderByIdempotencyKey(input.idempotencyKey);
            if (existing) {
              existingOrder = existing;
              break;
            }

            // No order owns the key yet: the MAX snapshot can collide on
            // order_number before the advisory lock. Inspect the target first,
            // then fall back to "no keyed order exists" so a P2002 with a
            // missing meta.target still retries.
            const orderNumberCollision: boolean = isOrderNumberConflict(error);
            if (orderNumberCollision && attempt < 2) continue;
            if (attempt < 2) continue;
          } else if (attempt < 2) {
            // No key: the only possible unique index is order_number (null
            // idempotency keys do not conflict), so retry regardless of meta.
            continue;
          }
        }

        throw error;
      }
    }

    if (existingOrder) {
      if (existingOrder.emailNormalized !== normalizeEmail(input.email)) {
        return {
          ok: false,
          code: 'server-error',
          message: 'This checkout key is already in use.',
        };
      }
      try {
        await completeCheckoutSession(existingOrder.orderNumber, existingOrder.emailNormalized);
      } catch (error) {
        console.error('checkout: idempotent retry could not refresh the session', error);
      }
      return { ok: true, order: toOrderView(existingOrder) };
    }

    if (!order) {
      throw lastError ?? new Error('Checkout transaction did not return an order.');
    }
  } catch (error) {
    if (error instanceof CartChangedError) {
      const products: ProductRow[] = await fetchCartProducts(ids);
      const productMap: Map<string, CartProduct> = toCartProductMap(products);
      const latestChanges: CartIssue[] = diffCartForCheckout(lines, productMap);
      return {
        ok: false,
        code: 'cart-changed',
        message: 'Price or availability changed. Review your bag and try again.',
        changes: latestChanges,
        cart: buildCartView(lines, productMap),
      };
    }

    if (error instanceof OrderAmountTooLargeError) {
      return {
        ok: false,
        code: 'validation',
        message: 'This order total is too large.',
        fieldErrors: {},
      };
    }

    console.error('checkout failed', error);
    return {
      ok: false,
      code: 'server-error',
      message: 'Could not place the order. Your bag is unchanged. Try again.',
    };
  }

  if (!order) {
    return {
      ok: false,
      code: 'server-error',
      message: 'Could not place the order. Your bag is unchanged. Try again.',
    };
  }

  // The order and stock changes are committed. A cookie-write failure must not
  // turn a saved order into an apparent failure (which could cause a retry).
  try {
    await completeCheckoutSession(order.orderNumber, order.emailNormalized);
  } catch (error) {
    console.error('checkout: order saved but clearing the cart failed', error);
  }

  return { ok: true, order: toOrderView(order) };
}

export async function getOrderByNumber(rawOrderNumber: unknown): Promise<OrderView | null> {
  const parsed: ZodSafeParseResult<string> = orderNumberSchema.safeParse(rawOrderNumber);
  if (!parsed.success) return null;

  const session: SessionData | null = await getSession();
  const last: SessionLastOrder | undefined = session?.lastOrder;
  if (!last || typeof last.orderNumber !== 'string' || typeof last.emailNormalized !== 'string') {
    return null;
  }

  const orderNumber: string = parsed.data.toUpperCase();
  if (last.orderNumber.toUpperCase() !== orderNumber) return null;

  const order: OrderWithItems | null = await db.order.findUnique({
    where: { orderNumber },
    include: orderItemsInclude(),
  });

  // Both halves must match the signed checkout record: sequential numbers
  // alone must never expose another customer's order.
  if (!order || order.emailNormalized !== last.emailNormalized) return null;

  return toOrderView(order);
}

/* -------------------------------------------------------------------------- */
/* Admin: session                                                             */
/* -------------------------------------------------------------------------- */

export async function adminLogin(input: AdminLoginInput): Promise<AdminLoginResult> {
  return loginAdmin(input);
}

export async function adminLogout(): Promise<void> {
  await logoutAdmin();
}

export async function currentAdminSession(): Promise<AdminSession | null> {
  return getAdminSession();
}

/* -------------------------------------------------------------------------- */
/* Admin: overview                                                            */
/* -------------------------------------------------------------------------- */

export async function getAdminOverview(): Promise<AdminOverview> {
  await requireAdmin();

  const [totalProducts, totalOrders, pendingOrders, completedOrders, sales, customers, recentOrders]: AdminOverviewTransactionResult =
    await db.$transaction([
      db.product.count(),
      db.order.count(),
      db.order.count({ where: { status: 'Pending' } }),
      db.order.count({ where: { status: 'Completed' } }),
      db.order.aggregate({
        where: { status: 'Completed' },
        _sum: { totalCents: true },
      }),
      db.order.groupBy({ by: ['emailNormalized'] }),
      db.order.findMany({
        orderBy: { createdAt: 'desc' },
        take: 5,
        include: { items: { select: { quantity: true }, orderBy: [{ createdAt: 'asc' }, { id: 'asc' }] } },
      }),
    ]);

  return {
    totalProducts,
    totalOrders,
    pendingOrders,
    completedOrders,
    totalCustomers: customers.length,
    totalSalesCents: sales._sum.totalCents ?? 0,
    recentOrders: recentOrders.map(toAdminOrderSummary),
  };
}

/* -------------------------------------------------------------------------- */
/* Admin: products                                                            */
/* -------------------------------------------------------------------------- */

function adminProductWhere(input: AdminProductListInput): Prisma.ProductWhereInput {
  const search: string | undefined = input.search?.trim();
  const status: AdminProductStatus = input.status ?? 'all';

  return {
    ...(search
      ? {
          OR: [
            { name: { contains: search, mode: 'insensitive' } },
            { sku: { contains: search, mode: 'insensitive' } },
            { slug: { contains: search, mode: 'insensitive' } },
          ],
        }
      : {}),
    ...(input.categoryId ? { categoryId: input.categoryId } : {}),
    ...(status === 'active' ? { active: true } : {}),
    ...(status === 'inactive' ? { active: false } : {}),
    ...(status === 'out-of-stock' ? { active: true, stock: 0 } : {}),
  };
}

export async function listAdminProducts(
  rawInput: unknown,
): Promise<AdminProductListResult> {
  await requireAdmin();
  const input: z.output<typeof adminProductListInputSchema> = parseOrThrow<z.output<typeof adminProductListInputSchema>>(adminProductListInputSchema.safeParse(rawInput ?? {}));
  const where: Prisma.ProductWhereInput = adminProductWhere(input);

  const [total, products, allProducts, activeProducts, inactiveProducts, outOfStockProducts]: [
    number,
    AdminProductRow[],
    number,
    number,
    number,
    number,
  ] = await Promise.all([
      db.product.count({ where }),
      db.product.findMany({
        where,
        orderBy: [{ createdAt: 'asc' }, { name: 'asc' }],
        skip: (input.page - 1) * input.pageSize,
        take: input.pageSize,
        include: { category: true, _count: { select: { orderItems: true } } },
      }),
      db.product.count(),
      db.product.count({ where: { active: true } }),
      db.product.count({ where: { active: false } }),
      db.product.count({ where: { active: true, stock: 0 } }),
    ]);

  return {
    items: products.map(toAdminProduct),
    total,
    page: input.page,
    pageSize: input.pageSize,
    totalPages: Math.max(1, Math.ceil(total / input.pageSize)),
    totals: {
      total: allProducts,
      active: activeProducts,
      inactive: inactiveProducts,
      outOfStock: outOfStockProducts,
    },
  };
}

export async function getAdminProduct(rawId: unknown): Promise<AdminProductView | null> {
  await requireAdmin();
  const id: string = parseOrThrow<string>(adminIdSchema.safeParse(rawId));

  const product: AdminProductRow | null = await db.product.findUnique({
    where: { id },
    include: { category: true, _count: { select: { orderItems: true } } },
  });

  return product ? toAdminProduct(product) : null;
}

async function categoryExists(categoryId: string): Promise<boolean> {
  const category: { id: string; } | null = await db.category.findUnique({
    where: { id: categoryId },
    select: { id: true },
  });
  return category !== null;
}

export async function createProduct(rawInput: unknown): Promise<AdminProductMutationResult> {
  await requireAdmin();
  const parsed: ZodSafeParseResult<AdminProductInput> = adminProductInputSchema.safeParse(rawInput);
  if (!parsed.success) {
    return {
      ok: false,
      code: 'validation',
      message: 'Check the highlighted fields.',
      fieldErrors: toFieldErrors(parsed.error.issues),
    };
  }

  const input: AdminProductInput = parsed.data;
  if (!(await categoryExists(input.categoryId))) {
    return {
      ok: false,
      code: 'not-found',
      message: 'Choose an existing category.',
    };
  }

  const [slugRows, skuRows]: [{ slug: string }[], { sku: string }[]] = await Promise.all([
    db.product.findMany({ select: { slug: true } }),
    db.product.findMany({ select: { sku: true } }),
  ]);
  const usedSlugs: Set<string> = new Set<string>(slugRows.map((row) => row.slug));
  const usedSkus: Set<string> = new Set<string>(skuRows.map((row) => row.sku));

  const slug: string = uniqueSlug(input.name, usedSlugs);
  if (input.sku && usedSkus.has(input.sku)) {
    return {
      ok: false,
      code: 'conflict',
      message: 'A product with that SKU already exists.',
    };
  }
  const sku: string = input.sku ?? uniqueSku(deriveSku(slug), usedSkus);

  try {
    const product: AdminProductRow = await db.product.create({
      data: {
        name: input.name,
        slug,
        sku,
        description: input.description,
        care: input.care ?? '',
        variant: input.variant ?? '',
        image: input.image,
        priceCents: input.priceCents,
        stock: input.stock,
        active: input.active,
        categoryId: input.categoryId,
      },
      include: { category: true, _count: { select: { orderItems: true } } },
    });
    return { ok: true, product: toAdminProduct(product) };
  } catch (error) {
    if (error instanceof Prisma.PrismaClientKnownRequestError && error.code === 'P2002') {
      return {
        ok: false,
        code: 'conflict',
        message: 'A product with that SKU or slug already exists.',
      };
    }
    console.error('createProduct failed', error);
    return { ok: false, code: 'server-error', message: 'Could not save the product.' };
  }
}

export async function updateProduct(rawId: unknown, rawInput: unknown): Promise<AdminProductMutationResult> {
  await requireAdmin();
  const id: string = parseOrThrow<string>(adminIdSchema.safeParse(rawId));
  const parsed: ZodSafeParseResult<AdminProductInput> = adminProductInputSchema.safeParse(rawInput);
  if (!parsed.success) {
    return {
      ok: false,
      code: 'validation',
      message: 'Check the highlighted fields.',
      fieldErrors: toFieldErrors(parsed.error.issues),
    };
  }

  const existing: Product | null = await db.product.findUnique({ where: { id } });
  if (!existing) {
    return { ok: false, code: 'not-found', message: 'Product not found.' };
  }

  const input: AdminProductInput = parsed.data;
  if (!(await categoryExists(input.categoryId))) {
    return { ok: false, code: 'not-found', message: 'Choose an existing category.' };
  }

  if (input.sku && input.sku !== existing.sku) {
    const clash: { id: string; } | null = await db.product.findUnique({ where: { sku: input.sku }, select: { id: true } });
    if (clash) {
      return { ok: false, code: 'conflict', message: 'A product with that SKU already exists.' };
    }
  }

  try {
    const product: AdminProductRow = await db.product.update({
      where: { id },
      data: {
        name: input.name,
        // The slug stays stable across renames so existing links keep working.
        ...(input.sku ? { sku: input.sku } : {}),
        description: input.description,
        care: input.care ?? '',
        variant: input.variant ?? '',
        image: input.image,
        priceCents: input.priceCents,
        stock: input.stock,
        active: input.active,
        categoryId: input.categoryId,
      },
      include: { category: true, _count: { select: { orderItems: true } } },
    });
    return { ok: true, product: toAdminProduct(product) };
  } catch (error) {
    if (isNotFound(error)) {
      return { ok: false, code: 'not-found', message: 'Product not found.' };
    }
    if (error instanceof Prisma.PrismaClientKnownRequestError && error.code === 'P2002') {
      return { ok: false, code: 'conflict', message: 'A product with that SKU already exists.' };
    }
    console.error('updateProduct failed', error);
    return { ok: false, code: 'server-error', message: 'Could not save the product.' };
  }
}

export async function setProductActive(rawId: unknown, rawActive: unknown): Promise<AdminProductMutationResult> {
  await requireAdmin();
  const id: string = parseOrThrow<string>(adminIdSchema.safeParse(rawId));
  if (typeof rawActive !== 'boolean') {
    return {
      ok: false,
      code: 'validation',
      message: 'Choose Active or Inactive.',
      fieldErrors: { active: 'Choose Active or Inactive.' },
    };
  }

  try {
    const product: AdminProductRow = await db.product.update({
      where: { id },
      data: { active: rawActive },
      include: { category: true, _count: { select: { orderItems: true } } },
    });
    return { ok: true, product: toAdminProduct(product) };
  } catch (error) {
    if (isNotFound(error)) {
      return { ok: false, code: 'not-found', message: 'Product not found.' };
    }
    console.error('setProductActive failed', error);
    return { ok: false, code: 'server-error', message: 'Could not update the product.' };
  }
}

export async function deleteProduct(rawId: unknown): Promise<AdminProductDeleteResult> {
  await requireAdmin();
  const id: string = parseOrThrow<string>(adminIdSchema.safeParse(rawId));

  const product: { _count: { orderItems: number; }; id: string; } | null = await db.product.findUnique({
    where: { id },
    select: { id: true, _count: { select: { orderItems: true } } },
  });
  if (!product) {
    return { ok: false, code: 'not-found', message: 'Product not found.' };
  }

  if (product._count.orderItems > 0) {
    return {
      ok: false,
      code: 'blocked',
      message:
        'This product is referenced by an order. Mark it inactive instead so order history stays intact.',
      orderItemCount: product._count.orderItems,
      alternative: 'set-inactive',
    };
  }

  try {
    await db.product.delete({ where: { id } });
    return { ok: true };
  } catch (error) {
    if (isNotFound(error)) {
      return { ok: false, code: 'not-found', message: 'Product not found.' };
    }
    if (error instanceof Prisma.PrismaClientKnownRequestError && error.code === 'P2003') {
      return {
        ok: false,
        code: 'blocked',
        message:
          'This product is referenced by an order. Mark it inactive instead so order history stays intact.',
        orderItemCount: 1,
        alternative: 'set-inactive',
      };
    }
    console.error('deleteProduct failed', error);
    return { ok: false, code: 'server-error', message: 'Could not delete the product.' };
  }
}

/* -------------------------------------------------------------------------- */
/* Admin: categories                                                          */
/* -------------------------------------------------------------------------- */

export async function listAdminCategories(): Promise<AdminCategoryView[]> {
  await requireAdmin();
  const categories: CategoryWithProductCount[] = await db.category.findMany({
    orderBy: [{ createdAt: 'asc' }],
    include: { _count: { select: { products: true } } },
  });
  return categories.map(toAdminCategory);
}

export async function createCategory(rawInput: unknown): Promise<AdminCategoryMutationResult> {
  await requireAdmin();
  const parsed: ZodSafeParseResult<AdminCategoryInput> = adminCategoryInputSchema.safeParse(rawInput);
  if (!parsed.success) {
    return {
      ok: false,
      code: 'validation',
      message: 'Check the category name.',
      fieldErrors: toFieldErrors(parsed.error.issues),
    };
  }

  const name: string = parsed.data.name;
  const nameNormalized: string = normalizeCategoryName(name);

  const duplicate: Category | null = await db.category.findUnique({ where: { nameNormalized } });
  if (duplicate) {
    return {
      ok: false,
      code: 'conflict',
      message: 'A category with this name already exists.',
    };
  }

  const slugRows: { slug: string; }[] = await db.category.findMany({ select: { slug: true } });
  const slug: string = uniqueSlug(name, new Set<string>(slugRows.map((row) => row.slug)), 'category');

  try {
    const category: CategoryWithProductCount = await db.category.create({
      data: { name: name.trim(), nameNormalized, slug },
      include: { _count: { select: { products: true } } },
    });
    return { ok: true, category: toAdminCategory(category) };
  } catch (error) {
    if (error instanceof Prisma.PrismaClientKnownRequestError && error.code === 'P2002') {
      return {
        ok: false,
        code: 'conflict',
        message: 'A category with this name already exists.',
      };
    }
    console.error('createCategory failed', error);
    return { ok: false, code: 'server-error', message: 'Could not save the category.' };
  }
}

export async function updateCategory(rawId: unknown, rawInput: unknown): Promise<AdminCategoryMutationResult> {
  await requireAdmin();
  const id: string = parseOrThrow<string>(adminIdSchema.safeParse(rawId));
  const parsed: ZodSafeParseResult<AdminCategoryInput> = adminCategoryInputSchema.safeParse(rawInput);
  if (!parsed.success) {
    return {
      ok: false,
      code: 'validation',
      message: 'Check the category name.',
      fieldErrors: toFieldErrors(parsed.error.issues),
    };
  }

  const existing: Category | null = await db.category.findUnique({ where: { id } });
  if (!existing) {
    return { ok: false, code: 'not-found', message: 'Category not found.' };
  }

  const name: string = parsed.data.name.trim();
  const nameNormalized: string = normalizeCategoryName(name);
  const duplicate: { id: string; } | null = await db.category.findFirst({
    where: { nameNormalized, id: { not: id } },
    select: { id: true },
  });
  if (duplicate) {
    return {
      ok: false,
      code: 'conflict',
      message: 'A category with this name already exists.',
    };
  }

  try {
    const category: CategoryWithProductCount = await db.category.update({
      where: { id },
      // The slug stays stable across renames.
      data: { name, nameNormalized },
      include: { _count: { select: { products: true } } },
    });
    return { ok: true, category: toAdminCategory(category) };
  } catch (error) {
    if (isNotFound(error)) {
      return { ok: false, code: 'not-found', message: 'Category not found.' };
    }
    if (error instanceof Prisma.PrismaClientKnownRequestError && error.code === 'P2002') {
      return {
        ok: false,
        code: 'conflict',
        message: 'A category with this name already exists.',
      };
    }
    console.error('updateCategory failed', error);
    return { ok: false, code: 'server-error', message: 'Could not save the category.' };
  }
}

export async function deleteCategory(rawId: unknown): Promise<AdminCategoryDeleteResult> {
  await requireAdmin();
  const id: string = parseOrThrow<string>(adminIdSchema.safeParse(rawId));

  const category: CategoryWithProductCount | null = await db.category.findUnique({
    where: { id },
    include: { _count: { select: { products: true } } },
  });
  if (!category) {
    return { ok: false, code: 'not-found', message: 'Category not found.' };
  }

  if (category._count.products > 0) {
    return {
      ok: false,
      code: 'blocked',
      message: `${category.name} has ${category._count.products} product${
        category._count.products === 1 ? '' : 's'
      } assigned. Move or delete those products before deleting the category.`,
      productCount: category._count.products,
    };
  }

  try {
    await db.category.delete({ where: { id } });
    return { ok: true };
  } catch (error) {
    if (isNotFound(error)) {
      return { ok: false, code: 'not-found', message: 'Category not found.' };
    }
    if (error instanceof Prisma.PrismaClientKnownRequestError && error.code === 'P2003') {
      return {
        ok: false,
        code: 'blocked',
        message: 'Products are assigned to this category. Move or delete them first.',
        productCount: category._count.products,
      };
    }
    console.error('deleteCategory failed', error);
    return { ok: false, code: 'server-error', message: 'Could not delete the category.' };
  }
}

/* -------------------------------------------------------------------------- */
/* Admin: orders                                                              */
/* -------------------------------------------------------------------------- */

export async function listAdminOrders(rawInput: unknown): Promise<Paginated<AdminOrderSummary>> {
  await requireAdmin();
  const input: z.output<typeof adminOrderListInputSchema> = parseOrThrow<z.output<typeof adminOrderListInputSchema>>(adminOrderListInputSchema.safeParse(rawInput ?? {}));
  const search: string | undefined = input.search?.trim();

  const where: Prisma.OrderWhereInput = {
    ...(search
      ? {
          OR: [
            { orderNumber: { contains: search, mode: 'insensitive' } },
            { customerName: { contains: search, mode: 'insensitive' } },
            { email: { contains: search, mode: 'insensitive' } },
          ],
        }
      : {}),
    ...(input.status ? { status: input.status } : {}),
  };

  const [total, orders]: [number, OrderWithQuantities[]] = await Promise.all([
    db.order.count({ where }),
    db.order.findMany({
      where,
      orderBy: { createdAt: 'desc' },
      skip: (input.page - 1) * input.pageSize,
      take: input.pageSize,
      include: { items: { select: { quantity: true }, orderBy: [{ createdAt: 'asc' }, { id: 'asc' }] } },
    }),
  ]);

  return {
    items: orders.map(toAdminOrderSummary),
    total,
    page: input.page,
    pageSize: input.pageSize,
    totalPages: Math.max(1, Math.ceil(total / input.pageSize)),
  };
}

export async function getAdminOrder(rawId: unknown): Promise<AdminOrderDetail | null> {
  await requireAdmin();
  const id: string = parseOrThrow<string>(adminIdSchema.safeParse(rawId));

  const order: OrderWithItems | null = await db.order.findUnique({ where: { id }, include: orderItemsInclude() });
  return order ? toAdminOrderDetail(order) : null;
}

type TransitionOutcome =
  | { kind: 'ok' }
  | { kind: 'not-found' }
  | { kind: 'invalid'; currentStatus: OrderStatus }
  | { kind: 'stale' };

async function applyOrderTransition(
  orderId: string,
  target: OrderStatus,
): Promise<TransitionOutcome> {
  return db.$transaction(async (tx) => {
    const order: OrderWithItems | null = await tx.order.findUnique({
      where: { id: orderId },
      include: orderItemsInclude(),
    });
    if (!order) return { kind: 'not-found' };

    if (!canTransitionOrder(order.status, target)) {
      return { kind: 'invalid', currentStatus: order.status };
    }

    const now: Date = new Date();
    const data: Prisma.OrderUpdateManyMutationInput = { status: target, updatedAt: now };
    const timestampField: "cancelledAt" | "completedAt" | "confirmedAt" | "preparingAt" | "shippedAt" | null = statusTimestampField(target);
    if (timestampField) {
      (data as Record<string, unknown>)[timestampField] = now;
    }

    // Status is part of the WHERE: two operators cannot both apply a move,
    // and a cancellation can only restock once.
    const claimed: Prisma.BatchPayload = await tx.order.updateMany({
      where: { id: orderId, status: order.status },
      data,
    });
    if (claimed.count !== 1) return { kind: 'stale' };

    if (target === 'Cancelled') {
      const quantities: Map<string, number> = new Map<string, number>();
      for (const item of order.items) {
        if (!item.productId) continue;
        quantities.set(item.productId, (quantities.get(item.productId) ?? 0) + item.quantity);
      }
      for (const [productId, quantity] of quantities) {
        await tx.product.updateMany({
          where: { id: productId },
          data: { stock: { increment: quantity } },
        });
      }
    }

    return { kind: 'ok' };
  });
}

export async function updateOrderStatus(rawInput: unknown): Promise<AdminOrderStatusResult> {
  await requireAdmin();
  const parsed: ZodSafeParseResult<{ orderId: string; status: OrderStatus }> = adminOrderStatusInputSchema.safeParse(rawInput);
  if (!parsed.success) {
    return {
      ok: false,
      code: 'validation',
      message: 'Choose a valid status.',
      fieldErrors: toFieldErrors(parsed.error.issues),
    };
  }

  const { orderId, status }: { orderId: string; status: OrderStatus } = parsed.data;
  try {
    const outcome: TransitionOutcome = await applyOrderTransition(orderId, status);

    if (outcome.kind === 'not-found') {
      return { ok: false, code: 'not-found', message: 'Order not found.' };
    }
    if (outcome.kind === 'invalid') {
      return {
        ok: false,
        code: 'invalid-transition',
        message: `This order already moved on. It is ${outcome.currentStatus} now.`,
        currentStatus: outcome.currentStatus,
      };
    }
    if (outcome.kind === 'stale') {
      const current: { status: OrderStatus } | null = await db.order.findUnique({
        where: { id: orderId },
        select: { status: true },
      });
      return {
        ok: false,
        code: 'stale',
        message: 'This order already moved on. Refresh to see the current status.',
        currentStatus: current?.status ?? null,
      };
    }

    const order: OrderWithItems | null = await db.order.findUnique({ where: { id: orderId }, include: orderItemsInclude() });
    if (!order) return { ok: false, code: 'not-found', message: 'Order not found.' };
    return { ok: true, order: toAdminOrderDetail(order) };
  } catch (error) {
    console.error('updateOrderStatus failed', error);
    return { ok: false, code: 'server-error', message: 'Could not save. Try again.' };
  }
}

export async function cancelOrder(rawOrderId: unknown): Promise<AdminOrderStatusResult> {
  await requireAdmin();
  const orderId: string = parseOrThrow<string>(adminIdSchema.safeParse(rawOrderId));
  return updateOrderStatus({ orderId, status: 'Cancelled' });
}

/* -------------------------------------------------------------------------- */
/* Admin: customers                                                           */
/* -------------------------------------------------------------------------- */

export async function listAdminCustomers(): Promise<AdminCustomerView[]> {
  await requireAdmin();

  // Demo scale: derive from the order stream. A DISTINCT ON query would be
  // the next step if the table grows large.
  const orders: CustomerOrderRow[] = await db.order.findMany({
    orderBy: { createdAt: 'desc' },
    take: 10_000,
    select: {
      emailNormalized: true,
      customerName: true,
      email: true,
      contact: true,
      status: true,
      totalCents: true,
      createdAt: true,
    },
  });

  return deriveCustomers(orders);
}
