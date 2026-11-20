import { flush, Loading } from "solid-js";
import type { JSX } from "@solidjs/web";
import { cleanup, render, screen, waitFor } from "@solidjs/testing-library";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import type { Mock } from "vitest";
import type { CartMutationResult, CartView } from "./contract";

const mocks: { getCart: Mock } = vi.hoisted(() => ({
  getCart: vi.fn(),
}));

vi.mock("../../server/shop/functions", () => ({
  getCart: mocks.getCart,
}));

import { createCartState, type CartState } from "./cart-state";

const emptyCart: CartView = {
  lines: [],
  itemCount: 0,
  pieceCount: 0,
  subtotalCents: 0,
  totalCents: 0,
  issues: [],
  checkoutReady: false,
};

const oneLineCart: CartView = {
  ...emptyCart,
  lines: [
    {
      productId: "p1",
      slug: "stance-pro-tee",
      name: "Stance Pro Tee",
      categoryName: "Training",
      variant: "Black / M",
      image: "",
      quantity: 2,
      unitPriceCents: 129000,
      priceAtAddCents: 129000,
      lineTotalCents: 258000,
      stock: 8,
      active: true,
    },
  ],
  itemCount: 1,
  pieceCount: 2,
  subtotalCents: 258000,
  totalCents: 258000,
  checkoutReady: true,
};

function CartProbe(props: { state: CartState }): JSX.Element {
  return (
    <div>
      <p data-testid="pieces">{props.state.cart().pieceCount}</p>
      <p data-testid="ready">{String(props.state.cart().checkoutReady)}</p>
    </div>
  );
}

describe("createCartState", () => {
  beforeEach(() => {
    mocks.getCart.mockReset();
  });

  afterEach(cleanup);

  it("reads the server cart through the Loading boundary", async () => {
    mocks.getCart.mockResolvedValue(oneLineCart);
    let state!: CartState;

    render(() => {
      state = createCartState();
      return (
        <Loading fallback={<p>Loading bag</p>}>
          <CartProbe state={state} />
        </Loading>
      );
    });

    expect(await screen.findByTestId("pieces")).toHaveTextContent("2");
    expect(screen.getByTestId("ready")).toHaveTextContent("true");
    expect(mocks.getCart).toHaveBeenCalledTimes(1);
  });

  it("replaces the cart after an add mutation without local arithmetic", async () => {
    mocks.getCart.mockResolvedValue(emptyCart);
    let state!: CartState;

    render(() => {
      state = createCartState();
      return (
        <Loading fallback={<p>Loading bag</p>}>
          <CartProbe state={state} />
        </Loading>
      );
    });

    await waitFor(() =>
      expect(screen.getByTestId("pieces")).toHaveTextContent("0"),
    );

    const applied: CartMutationResult = state.applyMutation({ ok: true, cart: oneLineCart });
    flush();

    expect(applied).toEqual({ ok: true, cart: oneLineCart });
    expect(screen.getByTestId("pieces")).toHaveTextContent("2");
    expect(mocks.getCart).toHaveBeenCalledTimes(1);
  });

  it("returns a failed mutation and keeps the cart it carries", async () => {
    mocks.getCart.mockResolvedValue(oneLineCart);
    let state!: CartState;

    render(() => {
      state = createCartState();
      return (
        <Loading fallback={<p>Loading bag</p>}>
          <CartProbe state={state} />
        </Loading>
      );
    });

    await screen.findByTestId("pieces");

    const result: CartMutationResult = state.applyMutation({
      ok: false,
      code: "insufficient-stock",
      message: "Only 2 left.",
      cart: { ...oneLineCart, pieceCount: 1 },
    });
    flush();

    expect(result?.ok).toBe(false);
    expect(screen.getByTestId("pieces")).toHaveTextContent("1");
  });
});
