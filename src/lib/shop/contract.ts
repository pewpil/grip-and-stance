/**
 * Shop server contract.
 *
 * ISOMORPHIC: types and Zod schemas only. No Prisma, no secrets, no
 * `server-only` import — the customer and admin UI import this module for its
 * types and validation copy, and the server parses the same schemas at every
 * boundary.
 *
 * Money is always integer centavos. Dates cross the wire as ISO strings.
 */
import { z } from 'zod';

/* -------------------------------------------------------------------------- */
/* Shared value domains                                                       */
/* -------------------------------------------------------------------------- */

export const PAYMENT_METHODS: readonly ["cod", "ewallet", "bank-transfer"] = ['cod', 'ewallet', 'bank-transfer'] as const;
export type PaymentMethod = (typeof PAYMENT_METHODS)[number];

export const PAYMENT_METHOD_LABELS: Record<PaymentMethod, string> = {
  cod: 'Cash on delivery',
  ewallet: 'E-Wallet',
  'bank-transfer': 'Bank transfer',
};

export const ORDER_STATUSES: readonly ["Pending", "Confirmed", "Preparing", "Shipped", "Completed", "Cancelled"] = [
  'Pending',
  'Confirmed',
  'Preparing',
  'Shipped',
  'Completed',
  'Cancelled',
] as const;
export type OrderStatus = (typeof ORDER_STATUSES)[number];

export const SORT_OPTIONS: readonly ["featured", "price-asc", "price-desc"] = ['featured', 'price-asc', 'price-desc'] as const;
export type SortOption = (typeof SORT_OPTIONS)[number];

export const ADMIN_PRODUCT_STATUSES: readonly ["all", "active", "inactive", "out-of-stock"] = ['all', 'active', 'inactive', 'out-of-stock'] as const;
export type AdminProductStatus = (typeof ADMIN_PRODUCT_STATUSES)[number];

export type FieldErrors = Record<string, string>;

/* -------------------------------------------------------------------------- */
/* Read models                                                                */
/* -------------------------------------------------------------------------- */

export type CategoryView = {
  id: string;
  slug: string;
  name: string;
};

export type StorefrontCategory = CategoryView & {
  /** Active products in this category. */
  productCount: number;
};

export type ProductView = {
  id: string;
  slug: string;
  sku: string;
  name: string;
  category: CategoryView;
  /** Integer centavos. */
  priceCents: number;
  stock: number;
  active: boolean;
  description: string;
  care: string;
  variant: string;
  image: string;
  /** Active and in stock. Derived; never stored. */
  available: boolean;
};

export type ProductListResult = {
  items: ProductView[];
  total: number;
  categories: StorefrontCategory[];
};

export type ProductDetailResult = {
  product: ProductView;
  /** Up to two available (active, in-stock) same-category products; current excluded. */
  related: ProductView[];
};

/* -------------------------------------------------------------------------- */
/* Cart                                                                        */
/* -------------------------------------------------------------------------- */

export type CartLineView = {
  productId: string;
  slug: string;
  name: string;
  categoryName: string;
  variant: string;
  image: string;
  quantity: number;
  /** Current DB unit price; authoritative. */
  unitPriceCents: number;
  /** Unit price captured when the line was added, for change detection. */
  priceAtAddCents: number | null;
  lineTotalCents: number;
  stock: number;
  active: boolean;
};

export type CartIssueKind =
  | 'missing'
  | 'inactive'
  | 'out-of-stock'
  | 'insufficient-stock'
  | 'price-change';

export type CartIssue = {
  productId: string;
  name: string;
  kind: CartIssueKind;
  message: string;
  requestedQuantity: number;
  availableStock: number | null;
  previousPriceCents: number | null;
  currentPriceCents: number | null;
};

export type CartView = {
  lines: CartLineView[];
  /** Number of distinct lines. */
  itemCount: number;
  /** Sum of quantities. */
  pieceCount: number;
  subtotalCents: number;
  /** Subtotal equals total: no shipping, tax, or fees. */
  totalCents: number;
  issues: CartIssue[];
  checkoutReady: boolean;
};

export type CartChange = CartIssue;

export type CartMutationResult =
  | { ok: true; cart: CartView }
  | {
      ok: false;
      code: 'validation' | 'unavailable' | 'insufficient-stock' | 'not-in-cart' | 'cart-full';
      message: string;
      fieldErrors?: FieldErrors;
      cart: CartView;
    };

/* -------------------------------------------------------------------------- */
/* Checkout and orders                                                        */
/* -------------------------------------------------------------------------- */

export type OrderCustomer = {
  name: string;
  email: string;
  contact: string;
  address: string;
};

export type OrderItemView = {
  productId: string | null;
  /** Snapshot at order time; later product edits do not change it. */
  name: string;
  quantity: number;
  unitPriceCents: number;
  lineTotalCents: number;
};

export type OrderView = {
  id: string;
  orderNumber: string;
  status: OrderStatus;
  paymentMethod: PaymentMethod;
  customer: OrderCustomer;
  notes: string;
  items: OrderItemView[];
  /** Distinct order lines. */
  itemCount: number;
  /** Sum of quantities. */
  pieceCount: number;
  subtotalCents: number;
  totalCents: number;
  createdAt: string;
};

export type CheckoutResult =
  | { ok: true; order: OrderView }
  | {
      ok: false;
      code: 'validation';
      message: string;
      fieldErrors: FieldErrors;
    }
  | { ok: false; code: 'empty-cart'; message: string }
  | {
      ok: false;
      code: 'cart-changed';
      message: string;
      changes: CartChange[];
      cart: CartView;
    }
  | { ok: false; code: 'server-error'; message: string };

/* -------------------------------------------------------------------------- */
/* Admin                                                                       */
/* -------------------------------------------------------------------------- */

export type AdminSession = {
  email: string;
  /** Always true: this is a demo credential, not production auth. */
  simulated: true;
};

/** Shared failure arm for every guarded admin call. */
export type AdminAccessFailure =
  | { ok: false; code: 'unauthorized'; message: string }
  | { ok: false; code: 'validation'; message: string; fieldErrors: FieldErrors };

export type AdminReadResult<T> = { ok: true; data: T } | AdminAccessFailure;

export type AdminLoginResult =
  | { ok: true; admin: AdminSession }
  | { ok: false; code: 'invalid-credentials'; message: string }
  | { ok: false; code: 'not-configured'; message: string }
  | {
      ok: false;
      code: 'rate-limited';
      message: string;
      retryAfterSeconds: number;
    };

export type AdminOverview = {
  /** All product records, including inactive. */
  totalProducts: number;
  /** All saved orders, including cancelled. */
  totalOrders: number;
  pendingOrders: number;
  completedOrders: number;
  /** Unique normalized checkout emails. */
  totalCustomers: number;
  /** Completed orders only. */
  totalSalesCents: number;
  recentOrders: AdminOrderSummary[];
};

export type AdminProductView = ProductView & {
  createdAt: string;
  updatedAt: string;
  /** Number of order lines referencing this product. */
  orderItemCount: number;
};

export type AdminProductListInput = {
  search?: string;
  categoryId?: string;
  status?: AdminProductStatus;
  page?: number;
  pageSize?: number;
};

export type AdminOrderListInput = {
  search?: string;
  status?: OrderStatus;
  page?: number;
  pageSize?: number;
};

export type Paginated<T> = {
  items: T[];
  total: number;
  page: number;
  pageSize: number;
  totalPages: number;
};

export type AdminProductTotals = {
  total: number;
  active: number;
  inactive: number;
  outOfStock: number;
};

export type AdminProductListResult = Paginated<AdminProductView> & {
  totals: AdminProductTotals;
};

export type AdminCategoryView = CategoryView & {
  /** All products assigned to the category, including inactive. */
  productCount: number;
  createdAt: string;
  updatedAt: string;
};

export type AdminOrderSummary = {
  id: string;
  orderNumber: string;
  customerName: string;
  email: string;
  emailNormalized: string;
  totalCents: number;
  /** Distinct order lines. */
  itemCount: number;
  /** Sum of quantities. */
  pieceCount: number;
  paymentMethod: PaymentMethod;
  status: OrderStatus;
  createdAt: string;
};

export type OrderTimelineStep = {
  status: OrderStatus;
  at: string | null;
  reached: boolean;
};

export type AdminOrderDetail = OrderView & {
  emailNormalized: string;
  updatedAt: string;
  cancelledAt: string | null;
  timeline: OrderTimelineStep[];
  /** Status the operator may move to next, or null when final/cancelled. */
  nextStatus: OrderStatus | null;
  canCancel: boolean;
};

export type AdminCustomerView = {
  emailNormalized: string;
  /** Latest submitted name for this email. */
  name: string;
  /** Latest submitted email as entered (trimmed). */
  email: string;
  /** Latest submitted contact number. */
  contact: string;
  orderCount: number;
  /** Completed orders only. */
  completedTotalCents: number;
  latestOrderAt: string;
};

export type AdminProductMutationResult =
  | { ok: true; product: AdminProductView }
  | AdminAccessFailure
  | { ok: false; code: 'not-found' | 'conflict' | 'server-error'; message: string };

export type AdminProductDeleteResult =
  | { ok: true }
  | AdminAccessFailure
  | { ok: false; code: 'not-found'; message: string }
  | {
      ok: false;
      code: 'blocked';
      message: string;
      orderItemCount: number;
      /** Hard delete is blocked; mark the product inactive instead. */
      alternative: 'set-inactive';
    }
  | { ok: false; code: 'server-error'; message: string };

export type AdminCategoryMutationResult =
  | { ok: true; category: AdminCategoryView }
  | AdminAccessFailure
  | { ok: false; code: 'not-found' | 'conflict' | 'server-error'; message: string };

export type AdminCategoryDeleteResult =
  | { ok: true }
  | AdminAccessFailure
  | { ok: false; code: 'not-found'; message: string }
  | { ok: false; code: 'blocked'; message: string; productCount: number }
  | { ok: false; code: 'server-error'; message: string };

export type AdminOrderStatusResult =
  | { ok: true; order: AdminOrderDetail }
  | AdminAccessFailure
  | { ok: false; code: 'not-found'; message: string }
  | {
      ok: false;
      code: 'invalid-transition';
      message: string;
      currentStatus: OrderStatus;
    }
  | {
      ok: false;
      code: 'stale';
      message: string;
      currentStatus: OrderStatus | null;
    }
  | { ok: false; code: 'server-error'; message: string };

export type AdminSimpleResult = { ok: true } | AdminAccessFailure;

/* -------------------------------------------------------------------------- */
/* Validation schemas                                                         */
/* -------------------------------------------------------------------------- */

const emailSchema: z.ZodPipe<z.ZodString, z.ZodEmail> = z
  .string()
  .trim()
  .min(1, 'Enter an email like name@example.com.')
  .max(200, 'Enter an email like name@example.com.')
  .pipe(z.email({ error: 'Enter an email like name@example.com.' }));

const contactSchema: z.ZodString = z
  .string()
  .trim()
  .min(1, 'Enter a contact number.')
  .max(40, 'Enter a contact number.')
  .refine((value) => value.replace(/\D/g, '').length >= 7, {
    message: 'Enter a contact number.',
  });

export const productListInputSchema: z.ZodObject<{
  search: z.ZodOptional<z.ZodString>;
  category: z.ZodOptional<z.ZodString>;
  sort: z.ZodOptional<z.ZodEnum<{
    featured: "featured";
    "price-asc": "price-asc";
    "price-desc": "price-desc";
  }>>;
}, z.core.$strip> = z.object({
  search: z.string().trim().max(100).optional(),
  category: z.string().trim().max(80).optional(),
  sort: z.enum(SORT_OPTIONS).optional(),
});

export const productSlugSchema: z.ZodString = z
  .string()
  .trim()
  .min(1)
  .max(120)
  .regex(/^[a-z0-9]+(?:-[a-z0-9]+)*$/, 'Unknown product.');

export const cartAddInputSchema: z.ZodObject<{ productId: z.ZodString; quantity: z.ZodDefault<z.ZodNumber>; }, z.core.$strip> = z.object({
  productId: z.string().trim().min(1).max(64),
  quantity: z.number().int().min(1, 'Choose at least one.').max(999).default(1),
});

export const cartQuantityInputSchema: z.ZodObject<{ productId: z.ZodString; quantity: z.ZodNumber; }, z.core.$strip> = z.object({
  productId: z.string().trim().min(1).max(64),
  quantity: z.number().int().min(1, 'Choose at least one.').max(999),
});

export const cartRemoveInputSchema: z.ZodObject<{ productId: z.ZodString; }, z.core.$strip> = z.object({
  productId: z.string().trim().min(1).max(64),
});

export const checkoutInputSchema: z.ZodObject<{
  name: z.ZodString;
  email: z.ZodPipe<z.ZodString, z.ZodEmail>;
  contact: z.ZodString;
  address: z.ZodString;
  paymentMethod: z.ZodEnum<{
    "bank-transfer": "bank-transfer";
    cod: "cod";
    ewallet: "ewallet";
  }>;
  notes: z.ZodOptional<z.ZodString>;
  idempotencyKey: z.ZodOptional<z.ZodPipe<z.ZodUUID, z.ZodTransform<string, string>>>;
}, z.core.$strip> = z.object({
  name: z.string().trim().min(1, 'Enter a full name.').max(120, 'Enter a full name.'),
  email: emailSchema,
  contact: contactSchema,
  address: z.string().trim().min(1, 'Enter the delivery address.').max(300, 'Enter the delivery address.'),
  paymentMethod: z.enum(PAYMENT_METHODS, { error: 'Choose a payment method.' }),
  notes: z.string().trim().max(500, 'Keep order notes under 500 characters.').optional(),
  /** Client-generated UUID; a retry with the same key returns the same order. */
  idempotencyKey: z
    .uuid({ error: 'Invalid checkout key.' })
    .transform((value) => value.toLowerCase())
    .optional(),
});

export const orderNumberSchema: z.ZodString = z
  .string()
  .trim()
  .min(1)
  .max(40)
  .regex(/^GS-\d{4}-\d{4,}$/i, 'Unknown order number.');

export const adminLoginSchema: z.ZodObject<{ email: z.ZodPipe<z.ZodString, z.ZodEmail>; password: z.ZodString; }, z.core.$strip> = z.object({
  email: emailSchema,
  password: z.string().min(1, 'Enter the demo password.').max(200),
});

export const adminProductStatusSchema: z.ZodDefault<z.ZodEnum<{ active: "active"; all: "all"; inactive: "inactive"; "out-of-stock": "out-of-stock"; }>> = z.enum(ADMIN_PRODUCT_STATUSES).default('all');

export const adminProductListInputSchema: z.ZodObject<{
  search: z.ZodOptional<z.ZodString>;
  categoryId: z.ZodOptional<z.ZodString>;
  status: z.ZodOptional<z.ZodDefault<z.ZodEnum<{
    active: "active";
    all: "all";
    inactive: "inactive";
    "out-of-stock": "out-of-stock";
  }>>>;
  page: z.ZodDefault<z.ZodNumber>;
  pageSize: z.ZodDefault<z.ZodNumber>;
}, z.core.$strip> = z.object({
  search: z.string().trim().max(100).optional(),
  categoryId: z.string().trim().min(1).max(64).optional(),
  status: adminProductStatusSchema.optional(),
  page: z.number().int().min(1).max(10_000).default(1),
  pageSize: z.number().int().min(1).max(100).default(6),
});

export const pageInputSchema: z.ZodObject<{ page: z.ZodDefault<z.ZodNumber>; pageSize: z.ZodDefault<z.ZodNumber>; }, z.core.$strip> = z.object({
  page: z.number().int().min(1).max(10_000).default(1),
  pageSize: z.number().int().min(1).max(100).default(6),
});

export const adminOrderListInputSchema: z.ZodObject<{
  search: z.ZodOptional<z.ZodString>;
  status: z.ZodOptional<z.ZodEnum<{
    Cancelled: "Cancelled";
    Completed: "Completed";
    Confirmed: "Confirmed";
    Pending: "Pending";
    Preparing: "Preparing";
    Shipped: "Shipped";
  }>>;
  page: z.ZodDefault<z.ZodNumber>;
  pageSize: z.ZodDefault<z.ZodNumber>;
}, z.core.$strip> = z.object({
  search: z.string().trim().max(100).optional(),
  status: z.enum(ORDER_STATUSES).optional(),
  page: z.number().int().min(1).max(10_000).default(1),
  pageSize: z.number().int().min(1).max(100).default(6),
});

const imageSchema: z.ZodString = z
  .string()
  .trim()
  .min(1, 'Add an image reference.')
  .max(500, 'Add a shorter image reference.')
  .refine(
    (value) =>
      value.startsWith('https://') ||
      (value.startsWith('/') && !value.startsWith('//')) ||
      value.startsWith('src/assets/'),
    { message: 'Use an https URL or an image path.' },
  );

const skuSchema: z.ZodString = z
  .string()
  .trim()
  .toUpperCase()
  .min(2, 'Add a SKU.')
  .max(40, 'Use a shorter SKU.')
  .regex(/^[A-Z0-9-]+$/, 'Use letters, numbers, and hyphens only.');

export const adminProductInputSchema: z.ZodObject<{
  name: z.ZodString;
  sku: z.ZodOptional<z.ZodString>;
  categoryId: z.ZodString;
  priceCents: z.ZodNumber;
  stock: z.ZodNumber;
  active: z.ZodBoolean;
  image: z.ZodString;
  description: z.ZodString;
  care: z.ZodOptional<z.ZodString>;
  variant: z.ZodOptional<z.ZodString>;
}, z.core.$strip> = z.object({
  name: z.string().trim().min(1, 'Enter a product name.').max(120, 'Enter a product name.'),
  sku: skuSchema.optional(),
  categoryId: z.string().trim().min(1, 'Choose a category.').max(64, 'Choose a category.'),
  priceCents: z
    .number()
    .int('Enter the price in centavos.')
    .positive('Price must be greater than zero.')
    // Keeps every line total inside PostgreSQL int4 at the 999 quantity cap.
    .max(2_000_000, 'Price is too large.'),
  stock: z
    .number()
    .int('Stock must be a whole number.')
    .min(0, 'Stock cannot be negative.')
    .max(1_000_000, 'Stock is too large.'),
  active: z.boolean(),
  image: imageSchema,
  description: z
    .string()
    .trim()
    .min(1, 'Enter a description.')
    .max(4000, 'Use a shorter description.'),
  care: z.string().trim().max(200, 'Use shorter care notes.').optional(),
  variant: z.string().trim().max(80, 'Use a shorter variant.').optional(),
});

export const adminCategoryInputSchema: z.ZodObject<{ name: z.ZodString; }, z.core.$strip> = z.object({
  name: z.string().trim().min(1, 'Enter a category name.').max(60, 'Enter a category name.'),
});

export const adminIdSchema: z.ZodString = z.string().trim().min(1).max(64);

export const adminOrderStatusInputSchema: z.ZodObject<{
  orderId: z.ZodString;
  status: z.ZodEnum<{
    Cancelled: "Cancelled";
    Completed: "Completed";
    Confirmed: "Confirmed";
    Pending: "Pending";
    Preparing: "Preparing";
    Shipped: "Shipped";
  }>;
}, z.core.$strip> = z.object({
  orderId: z.string().trim().min(1).max(64),
  status: z.enum(ORDER_STATUSES),
});

/* -------------------------------------------------------------------------- */
/* Inferred input types                                                       */
/* -------------------------------------------------------------------------- */

export type ProductListInput = z.input<typeof productListInputSchema>;
export type CartAddInput = z.input<typeof cartAddInputSchema>;
export type CartQuantityInput = z.input<typeof cartQuantityInputSchema>;
export type CartRemoveInput = z.input<typeof cartRemoveInputSchema>;
export type CheckoutInput = z.input<typeof checkoutInputSchema>;
export type AdminLoginInput = z.input<typeof adminLoginSchema>;
export type AdminProductInput = z.input<typeof adminProductInputSchema>;
export type AdminCategoryInput = z.input<typeof adminCategoryInputSchema>;
