/**
 * Client cart state for the shop shell.
 *
 * The signed session and the server service own the cart. This helper keeps
 * only the latest server `CartView`: the first read comes from `getCart()` as
 * an async memo, and each mutation replaces it with the cart the server
 * returned. There is no local cart arithmetic.
 */
import { createMemo, createSignal } from "solid-js";
import type { Signal, SourceAccessor } from "solid-js";

import { getCart } from "../../server/shop/functions";
import type { CartMutationResult, CartView } from "./contract";

export type CartState = {
  /** Read inside a `<Loading>` boundary: the first read is pending. */
  cart: () => CartView;
  replaceCart: (cart: CartView) => void;
  applyMutation: (result: CartMutationResult) => CartMutationResult;
};

export function createCartState(): CartState {
  const initial: SourceAccessor<CartView> = createMemo<CartView>(() => getCart());
  const [current, setCurrent]: Signal<CartView | undefined> = createSignal<CartView>();

  return {
    cart: (): CartView => current() ?? initial(),
    replaceCart: (cart: CartView): void => {
      setCurrent(cart);
    },
    applyMutation: (result: CartMutationResult): CartMutationResult => {
      setCurrent(result.cart);
      return result;
    },
  };
}
