/**
 * The customer and admin server-function contract.
 *
 * Every export is an HTTP endpoint: it validates its arguments and, for admin
 * calls, authorizes the session inside the function. The client imports these
 * functions directly; the Solid compiler replaces this module with proxies in
 * the browser bundle, so no server-only code ships to the client.
 *
 * Results are plain JSON-safe objects. Dates are ISO strings. Money is integer
 * centavos.
 */
'use server';

import type {
  AdminAccessFailure,
  AdminCategoryDeleteResult,
  AdminCategoryInput,
  AdminCategoryMutationResult,
  AdminCategoryView,
  AdminCustomerView,
  AdminLoginInput,
  AdminLoginResult,
  AdminOrderDetail,
  AdminOrderListInput,
  AdminOrderStatusResult,
  AdminOrderSummary,
  AdminOverview,
  AdminProductDeleteResult,
  AdminProductInput,
  AdminProductListInput,
  AdminProductListResult,
  AdminProductMutationResult,
  AdminProductView,
  AdminReadResult,
  AdminSession,
  CartAddInput,
  CartMutationResult,
  CartQuantityInput,
  CartRemoveInput,
  CartView,
  CheckoutInput,
  CheckoutResult,
  FieldErrors,
  OrderStatus,
  OrderView,
  Paginated,
  ProductDetailResult,
  ProductListInput,
  ProductListResult,
  StorefrontCategory,
} from '../../lib/shop/contract';
import { AdminUnauthorizedError } from './admin-auth';
import * as shop from './service';
import { InputError } from './service';

/**
 * Every guarded admin call funnels thrown authorization/validation failures
 * into a serializable result arm. The server-function transport sanitizes
 * thrown errors, so `code` must be part of the returned value.
 */
function adminFailure(error: unknown): AdminAccessFailure | null {
  if (error instanceof AdminUnauthorizedError) {
    return {
      ok: false,
      code: 'unauthorized',
      message: 'Admin session required.',
    };
  }
  if (error instanceof InputError) {
    return {
      ok: false,
      code: 'validation',
      message: error.message,
      fieldErrors: error.fieldErrors as FieldErrors,
    };
  }
  return null;
}

async function adminRead<T>(run: () => Promise<T>): Promise<AdminReadResult<T>> {
  try {
    return { ok: true, data: await run() };
  } catch (error) {
    const failure = adminFailure(error);
    if (failure) return failure;
    throw error;
  }
}

async function adminMutation<R>(run: () => Promise<R>): Promise<R | AdminAccessFailure> {
  try {
    return await run();
  } catch (error) {
    const failure = adminFailure(error);
    if (failure) return failure;
    throw error;
  }
}

/* ------------------------------- Storefront ------------------------------- */

export async function listProducts(input: ProductListInput = {}): Promise<ProductListResult> {
  return shop.listProducts(input);
}

export async function getProductBySlug(slug: string): Promise<ProductDetailResult | null> {
  return shop.getProductBySlug(slug);
}

export async function listStorefrontCategories(): Promise<StorefrontCategory[]> {
  return shop.listStorefrontCategories();
}

/* ---------------------------------- Cart ---------------------------------- */

export async function getCart(): Promise<CartView> {
  return shop.getCart();
}

export async function addToCart(input: CartAddInput): Promise<CartMutationResult> {
  return shop.addToCart(input);
}

export async function updateCartQuantity(input: CartQuantityInput): Promise<CartMutationResult> {
  return shop.updateCartQuantity(input);
}

export async function removeFromCart(input: CartRemoveInput): Promise<CartMutationResult> {
  return shop.removeFromCart(input);
}

export async function clearCart(): Promise<CartMutationResult> {
  return shop.clearCart();
}

/** Explicit acceptance of the current prices after a price-change review. */
export async function syncCartPrices(): Promise<CartView> {
  return shop.syncCartPrices();
}

/* -------------------------------- Checkout -------------------------------- */

export async function checkout(input: CheckoutInput): Promise<CheckoutResult> {
  return shop.checkout(input);
}

export async function getOrderByNumber(orderNumber: string): Promise<OrderView | null> {
  return shop.getOrderByNumber(orderNumber);
}

/* ---------------------------------- Admin --------------------------------- */

export async function adminLogin(input: AdminLoginInput): Promise<AdminLoginResult> {
  return shop.adminLogin(input);
}

export async function adminLogout(): Promise<void> {
  return shop.adminLogout();
}

export async function getAdminSession(): Promise<AdminSession | null> {
  return shop.currentAdminSession();
}

export async function getAdminOverview(): Promise<AdminReadResult<AdminOverview>> {
  return adminRead(() => shop.getAdminOverview());
}

/* Products */

export async function listAdminProducts(
  input: AdminProductListInput = {},
): Promise<AdminReadResult<AdminProductListResult>> {
  return adminRead(() => shop.listAdminProducts(input));
}

export async function getAdminProduct(
  id: string,
): Promise<AdminReadResult<AdminProductView | null>> {
  return adminRead(() => shop.getAdminProduct(id));
}

export async function createProduct(input: AdminProductInput): Promise<AdminProductMutationResult> {
  return adminMutation(() => shop.createProduct(input));
}

export async function updateProduct(
  id: string,
  input: AdminProductInput,
): Promise<AdminProductMutationResult> {
  return adminMutation(() => shop.updateProduct(id, input));
}

export async function setProductActive(
  id: string,
  active: boolean,
): Promise<AdminProductMutationResult> {
  return adminMutation(() => shop.setProductActive(id, active));
}

export async function deleteProduct(id: string): Promise<AdminProductDeleteResult> {
  return adminMutation(() => shop.deleteProduct(id));
}

/* Categories */

export async function listAdminCategories(): Promise<AdminReadResult<AdminCategoryView[]>> {
  return adminRead(() => shop.listAdminCategories());
}

export async function createCategory(input: AdminCategoryInput): Promise<AdminCategoryMutationResult> {
  return adminMutation(() => shop.createCategory(input));
}

export async function updateCategory(
  id: string,
  input: AdminCategoryInput,
): Promise<AdminCategoryMutationResult> {
  return adminMutation(() => shop.updateCategory(id, input));
}

export async function deleteCategory(id: string): Promise<AdminCategoryDeleteResult> {
  return adminMutation(() => shop.deleteCategory(id));
}

/* Orders */

export async function listAdminOrders(
  input: AdminOrderListInput = {},
): Promise<AdminReadResult<Paginated<AdminOrderSummary>>> {
  return adminRead(() => shop.listAdminOrders(input));
}

export async function getAdminOrder(
  id: string,
): Promise<AdminReadResult<AdminOrderDetail | null>> {
  return adminRead(() => shop.getAdminOrder(id));
}

export async function updateOrderStatus(input: {
  orderId: string;
  status: OrderStatus;
}): Promise<AdminOrderStatusResult> {
  return adminMutation(() => shop.updateOrderStatus(input));
}

export async function cancelOrder(orderId: string): Promise<AdminOrderStatusResult> {
  return adminMutation(() => shop.cancelOrder(orderId));
}

/* Customers */

export async function listAdminCustomers(): Promise<AdminReadResult<AdminCustomerView[]>> {
  return adminRead(() => shop.listAdminCustomers());
}
