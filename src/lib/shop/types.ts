/**
 * Customer shop domain types.
 *
 * These are the shapes the UI renders. The temporary mock adapter in
 * `store.tsx` owns all mutations; when the server functions land, these types
 * stay the same and only the adapter is replaced.
 */

export type CategorySlug =
  | "training"
  | "running"
  | "court"
  | "studio"
  | "recovery";

export type Category = {
  slug: CategorySlug;
  name: string;
};

export type Product = {
  id: string;
  slug: string;
  sku: string;
  name: string;
  category: CategorySlug;
  /** Integer centavos. Never a float. */
  priceCents: number;
  stock: number;
  active: boolean;
  isNew?: boolean;
  description: string;
  care: string;
  variant: string;
  garment?: string;
};

export type CartLine = {
  productId: string;
  quantity: number;
  /** Price captured when the line was added, used to detect a price change. */
  unitPriceCents: number;
};

export type CartLineView = CartLine & {
  product: Product;
  lineTotalCents: number;
};

export type PaymentMethod = "cod" | "ewallet" | "bank-transfer";

export type OrderStatus =
  | "Pending"
  | "Confirmed"
  | "Preparing"
  | "Shipped"
  | "Completed"
  | "Cancelled";

export type CustomerDetails = {
  name: string;
  email: string;
  contact: string;
  address: string;
};

export type OrderItem = {
  productId: string;
  /** Snapshot: later product edits must not change a saved order. */
  name: string;
  quantity: number;
  unitPriceCents: number;
  lineTotalCents: number;
};

export type Order = {
  orderNumber: string;
  status: OrderStatus;
  customer: CustomerDetails;
  paymentMethod: PaymentMethod;
  notes: string;
  items: OrderItem[];
  subtotalCents: number;
  totalCents: number;
  createdAt: string;
};

export type CheckoutInput = CustomerDetails & {
  paymentMethod: PaymentMethod;
  notes: string;
};

export type CreateOrderResult =
  | { ok: true; order: Order }
  | { ok: false; reason: "empty" | "price-change" | "availability" };
