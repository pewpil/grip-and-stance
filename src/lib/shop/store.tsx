import {
  createContext,
  createEffect,
  createMemo,
  createSignal,
  createStore,
  onSettled,
  useContext,
  type ParentProps,
} from "solid-js";
import { seedCategories, seedProducts } from "./catalog";
import type {
  CartLine,
  CartLineView,
  Category,
  CheckoutInput,
  CreateOrderResult,
  Order,
  Product,
} from "./types";

/**
 * TEMPORARY UI ADAPTER — replace with server functions.
 *
 * This provider keeps the customer flow reviewable end to end without a
 * backend. It owns every mutation (cart, order creation, stock reduction) so
 * the UI never duplicates business rules. The persisted payload lives in
 * `localStorage`, which is user-editable and not production-safe.
 */

const STORAGE_KEY = "grip-and-stance:shop:v1";

type ShopContextValue = {
  products: () => readonly Product[];
  categories: () => readonly Category[];
  activeProducts: () => Product[];
  shoppableCategories: () => Category[];
  cartLines: () => CartLineView[];
  cartLineCount: () => number;
  cartPieceCount: () => number;
  subtotalCents: () => number;
  totalCents: () => number;
  hydrated: () => boolean;
  addToCart: (productId: string, quantity?: number) => boolean;
  setQuantity: (productId: string, quantity: number) => void;
  removeFromCart: (productId: string) => void;
  clearCart: () => void;
  createOrder: (input: CheckoutInput) => CreateOrderResult;
  getOrder: (orderNumber: string) => Order | undefined;
  productById: (productId: string) => Product | undefined;
  productBySlug: (slug: string) => Product | undefined;
};

const ShopContext = createContext<ShopContextValue>();

export function useShop() {
  return useContext(ShopContext);
}

function restoreCart(raw: unknown, products: readonly Product[]): CartLine[] {
  if (!Array.isArray(raw)) return [];

  const cart: CartLine[] = [];
  for (const entry of raw) {
    if (typeof entry !== "object" || entry === null) continue;

    const candidate = entry as Partial<CartLine>;
    if (typeof candidate.productId !== "string") continue;

    const product = products.find((item) => item.id === candidate.productId);
    if (!product || !product.active || product.stock < 1) continue;

    const quantity = Number(candidate.quantity);
    const safeQuantity = Math.max(
      1,
      Math.min(Number.isFinite(quantity) ? Math.floor(quantity) : 1, product.stock),
    );
    const unitPriceCents =
      typeof candidate.unitPriceCents === "number" &&
      Number.isInteger(candidate.unitPriceCents)
        ? candidate.unitPriceCents
        : product.priceCents;

    cart.push({
      productId: product.id,
      quantity: safeQuantity,
      unitPriceCents,
    });
  }

  return cart;
}

function restoreOrders(raw: unknown): Order[] {
  if (!Array.isArray(raw)) return [];

  return raw.filter((entry): entry is Order => {
    if (typeof entry !== "object" || entry === null) return false;
    const candidate = entry as Partial<Order>;
    return (
      typeof candidate.orderNumber === "string" &&
      Array.isArray(candidate.items) &&
      typeof candidate.totalCents === "number"
    );
  });
}

function restoreStock(raw: unknown): Record<string, number> {
  const stock: Record<string, number> = {};
  if (!Array.isArray(raw)) return stock;

  for (const entry of raw) {
    if (typeof entry !== "object" || entry === null) continue;
    const candidate = entry as { id?: unknown; stock?: unknown };
    if (
      typeof candidate.id === "string" &&
      typeof candidate.stock === "number" &&
      Number.isFinite(candidate.stock)
    ) {
      stock[candidate.id] = Math.max(0, Math.floor(candidate.stock));
    }
  }

  return stock;
}

export function ShopProvider(props: ParentProps) {
  const [state, setState] = createStore({
    products: seedProducts.map((product) => ({ ...product })),
    categories: seedCategories.map((category) => ({ ...category })),
    cart: [] as CartLine[],
    orders: [] as Order[],
  });

  const [hydrated, setHydrated] = createSignal(false);

  const productById = (productId: string) =>
    state.products.find((product) => product.id === productId);

  const productBySlug = (slug: string) =>
    state.products.find((product) => product.slug === slug);

  const activeProducts = createMemo(() =>
    state.products.filter((product) => product.active),
  );

  const shoppableCategories = createMemo(() => {
    const products = activeProducts();
    return state.categories.filter((category) =>
      products.some((product) => product.category === category.slug),
    );
  });

  const cartLines = createMemo<CartLineView[]>(() =>
    state.cart.flatMap((line) => {
      const product = productById(line.productId);
      if (!product) return [];
      return [
        {
          ...line,
          product,
          lineTotalCents: line.unitPriceCents * line.quantity,
        },
      ];
    }),
  );

  const cartLineCount = createMemo(() => state.cart.length);

  const cartPieceCount = createMemo(() =>
    state.cart.reduce((sum, line) => sum + line.quantity, 0),
  );

  const subtotalCents = createMemo(() =>
    cartLines().reduce((sum, line) => sum + line.lineTotalCents, 0),
  );

  const totalCents = createMemo(() => subtotalCents());

  const addToCart = (productId: string, quantity = 1): boolean => {
    const product = productById(productId);
    if (!product || !product.active || product.stock < 1) return false;

    const requested = Number.isFinite(quantity) ? Math.floor(quantity) : 1;
    const amount = Math.max(1, Math.min(requested, product.stock));
    const existing = state.cart.find((line) => line.productId === productId);

    if (existing) {
      const nextQuantity = Math.min(existing.quantity + amount, product.stock);
      setState((draft) => {
        const line = draft.cart.find((item) => item.productId === productId);
        if (line) line.quantity = nextQuantity;
      });
      return true;
    }

    setState((draft) => {
      draft.cart.push({
        productId,
        quantity: amount,
        unitPriceCents: product.priceCents,
      });
    });
    return true;
  };

  const setQuantity = (productId: string, quantity: number): void => {
    const product = productById(productId);
    if (!product || product.stock < 1) return;

    const requested = Number.isFinite(quantity) ? Math.floor(quantity) : 1;
    const nextQuantity = Math.max(1, Math.min(requested, product.stock));

    setState((draft) => {
      const line = draft.cart.find((item) => item.productId === productId);
      if (line) line.quantity = nextQuantity;
    });
  };

  const removeFromCart = (productId: string): void => {
    setState((draft) => {
      draft.cart = draft.cart.filter((line) => line.productId !== productId);
    });
  };

  const clearCart = (): void => {
    setState((draft) => {
      draft.cart = [];
    });
  };

  const createOrder = (input: CheckoutInput): CreateOrderResult => {
    const lines = cartLines();
    if (lines.length === 0) return { ok: false, reason: "empty" };

    const priceChanged = lines.some(
      (line) => line.product.priceCents !== line.unitPriceCents,
    );
    if (priceChanged) return { ok: false, reason: "price-change" };

    const unavailable = lines.some(
      (line) => !line.product.active || line.product.stock < line.quantity,
    );
    if (unavailable) return { ok: false, reason: "availability" };

    const lastSequence = state.orders.reduce((highest, order) => {
      const sequence = Number(order.orderNumber.split("-")[2]);
      return Number.isFinite(sequence) ? Math.max(highest, sequence) : highest;
    }, 151);

    const orderNumber = `GS-${new Date().getFullYear()}-${String(
      lastSequence + 1,
    ).padStart(4, "0")}`;

    const items = lines.map((line) => ({
      productId: line.productId,
      name: line.product.name,
      quantity: line.quantity,
      unitPriceCents: line.unitPriceCents,
      lineTotalCents: line.lineTotalCents,
    }));

    const subtotal = items.reduce((sum, item) => sum + item.lineTotalCents, 0);

    const order: Order = {
      orderNumber,
      status: "Pending",
      customer: {
        name: input.name,
        email: input.email,
        contact: input.contact,
        address: input.address,
      },
      paymentMethod: input.paymentMethod,
      notes: input.notes,
      items,
      subtotalCents: subtotal,
      totalCents: subtotal,
      createdAt: new Date().toISOString(),
    };

    // One setter: items are saved, stock is reduced, and the cart is cleared
    // together. A failure above returns before this block, so the cart stays.
    setState((draft) => {
      draft.orders.unshift(order);

      for (const line of draft.cart) {
        const product = draft.products.find(
          (item) => item.id === line.productId,
        );
        if (product) {
          product.stock = Math.max(0, product.stock - line.quantity);
        }
      }

      draft.cart = [];
    });

    return { ok: true, order };
  };

  const getOrder = (orderNumber: string) =>
    state.orders.find((order) => order.orderNumber === orderNumber);

  onSettled(() => {
    if (typeof window === "undefined") return;

    try {
      const raw = window.localStorage.getItem(STORAGE_KEY);
      if (raw) {
        const parsed = JSON.parse(raw) as {
          cart?: unknown;
          orders?: unknown;
          stock?: unknown;
        };
        const stock = restoreStock(parsed.stock);
        const products = state.products.map((product) => ({
          ...product,
          stock: stock[product.id] ?? product.stock,
        }));
        const cart = restoreCart(parsed.cart, products);
        const orders = restoreOrders(parsed.orders);
        setState((draft) => {
          for (const product of draft.products) {
            const restored = stock[product.id];
            if (restored !== undefined) product.stock = restored;
          }
          draft.cart = cart;
          draft.orders = orders;
        });
      }
    } catch {
      // A corrupt or blocked payload must not stop the storefront.
    }

    setHydrated(true);
  });

  createEffect(
    () => ({
      hydrated: hydrated(),
      payload: JSON.stringify({
        cart: state.cart,
        orders: state.orders,
        stock: state.products.map((product) => ({
          id: product.id,
          stock: product.stock,
        })),
      }),
    }),
    (value) => {
      if (!value.hydrated || typeof window === "undefined") return;
      try {
        window.localStorage.setItem(STORAGE_KEY, value.payload);
      } catch {
        // Storage can be unavailable in private mode; the cart still works.
      }
    },
  );

  const shop: ShopContextValue = {
    products: () => state.products,
    categories: () => state.categories,
    activeProducts,
    shoppableCategories,
    cartLines,
    cartLineCount,
    cartPieceCount,
    subtotalCents,
    totalCents,
    hydrated,
    addToCart,
    setQuantity,
    removeFromCart,
    clearCart,
    createOrder,
    getOrder,
    productById,
    productBySlug,
  };

  return <ShopContext value={shop}>{props.children}</ShopContext>;
}
