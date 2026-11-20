import { createSignal, Errored, For, Loading, Show } from "solid-js";
import { ConfirmDialog } from "../../components/admin/ConfirmDialog";
import { Breadcrumb } from "../../components/shop/Breadcrumb";
import { CartLine } from "../../components/shop/CartLine";
import { CartSummary } from "../../components/shop/CartSummary";
import { EmptyState } from "../../components/shop/EmptyState";
import { InlineBanner } from "../../components/shop/InlineBanner";
import { LoadingState } from "../../components/shop/LoadingState";
import { StoreLayout } from "../../components/shop/StoreLayout";
import type { CartView } from "../../lib/shop/contract";
import { createCartState } from "../../lib/shop/cart-state";
import { dedupeCartIssues } from "../../lib/shop/cart-issues";
import {
  clearCart,
  removeFromCart,
  syncCartPrices,
  updateCartQuantity,
} from "../../server/shop/functions";
import style from "../../styles/pages/(gui)/bag.module.css";

export default function BagPage() {
  const cartState = createCartState();

  const [pendingLine, setPendingLine] = createSignal<string>();
  const [clearing, setClearing] = createSignal(false);
  const [clearOpen, setClearOpen] = createSignal(false);
  const [fixing, setFixing] = createSignal(false);
  const [message, setMessage] = createSignal("");
  const [announcement, setAnnouncement] = createSignal("");

  const itemLabel = () => (cartState.cart().itemCount === 1 ? "item" : "items");
  const pieceLabel = () =>
    cartState.cart().pieceCount === 1 ? "piece" : "pieces";
  const busy = () =>
    pendingLine() !== undefined || clearing() || fixing();

  const issues = () => dedupeCartIssues(cartState.cart().issues);
  const issueMessage = () => issues().map((issue) => issue.message).join(" ");

  const changeQuantity = async (productId: string, quantity: number) => {
    if (busy()) return;

    setPendingLine(productId);
    setMessage("");
    try {
      const result = cartState.applyMutation(
        await updateCartQuantity({ productId, quantity }),
      );
      if (!result.ok) {
        setMessage(result.message);
        return;
      }
      setAnnouncement("Bag updated.");
    } catch {
      setMessage("We could not update your bag. Try again.");
    } finally {
      setPendingLine(undefined);
    }
  };

  const removeLine = async (productId: string) => {
    if (busy()) return;

    setPendingLine(productId);
    setMessage("");
    try {
      const result = cartState.applyMutation(
        await removeFromCart({ productId }),
      );
      if (!result.ok) {
        setMessage(result.message);
        return;
      }
      setAnnouncement("Item removed from bag.");
    } catch {
      setMessage("We could not remove that item. Try again.");
    } finally {
      setPendingLine(undefined);
    }
  };

  const clearBag = async () => {
    if (busy()) return;

    setClearing(true);
    setMessage("");
    try {
      const result = cartState.applyMutation(await clearCart());
      if (!result.ok) {
        setMessage(result.message);
        return;
      }
      setAnnouncement("Bag cleared.");
    } catch {
      setMessage("We could not clear your bag. Try again.");
    } finally {
      setClearOpen(false);
      setClearing(false);
    }
  };

  /**
   * Explicit review action: accept current prices, drop unavailable lines,
   * and lower quantities to the stock the server reports.
   */
  const updateBag = async () => {
    if (busy()) return;

    setFixing(true);
    setMessage("");
    try {
      const issues = cartState.cart().issues;
      let latest: CartView = cartState.cart();

      if (issues.some((issue) => issue.kind === "price-change")) {
        latest = await syncCartPrices();
        cartState.replaceCart(latest);
      }

      const handled = new Set<string>();
      for (const issue of issues) {
        if (issue.kind === "price-change" || handled.has(issue.productId)) {
          continue;
        }
        handled.add(issue.productId);

        if (
          issue.kind === "insufficient-stock" &&
          issue.availableStock !== null &&
          issue.availableStock >= 1
        ) {
          const result = await updateCartQuantity({
            productId: issue.productId,
            quantity: issue.availableStock,
          });
          latest = result.cart;
          cartState.replaceCart(latest);
        } else if (
          issue.kind === "missing" ||
          issue.kind === "inactive" ||
          issue.kind === "out-of-stock"
        ) {
          const result = await removeFromCart({ productId: issue.productId });
          latest = result.cart;
          cartState.replaceCart(latest);
        }
      }

      setAnnouncement(
        latest.checkoutReady
          ? "Bag updated and ready for checkout."
          : "Bag updated. Review the remaining items.",
      );
    } catch {
      setMessage("We could not update your bag. Try again.");
    } finally {
      setFixing(false);
    }
  };

  return (
    <Errored
      fallback={(_error, reset) => (
        <StoreLayout>
          <div id={style.bagPage}>
            <EmptyState
              icon="bag"
              title="Could not load your bag"
              body="Your bag did not load. Check your connection and try again."
              actionLabel="Try again"
              onAction={reset}
            />
          </div>
        </StoreLayout>
      )}
    >
      <Loading
        fallback={
          <StoreLayout>
            <LoadingState label="Loading your bag" />
          </StoreLayout>
        }
      >
        <StoreLayout bagCount={cartState.cart().pieceCount}>
          <div id={style.bagPage}>
            <Breadcrumb
              items={[
                { label: "Home", href: "/" },
                { label: "Shop", href: "/shop" },
                { label: "Bag" },
              ]}
            />

            <header id={style.bagHeader}>
              <p id={style.eyebrow}>Bag</p>
              <h1>Your bag</h1>
              <p id={style.bagCount}>
                {cartState.cart().itemCount} {itemLabel()} ·{" "}
                {cartState.cart().pieceCount} {pieceLabel()}
              </p>
            </header>

            <Show
              when={cartState.cart().lines.length > 0}
              fallback={
                <EmptyState
                  icon="bag"
                  title="Your bag is empty"
                  body="Nothing in here yet. Browse the full range and add something built for the work."
                  actionLabel="Shop all"
                  actionHref="/shop"
                />
              }
            >
              <Show
                when={
                  issues().length > 0 ||
                  message().length > 0
                }
              >
                <div id={style.bagNotices}>
                  <Show when={issues().length > 0}>
                    <InlineBanner
                      tone="warning"
                      title="Review your bag"
                      message={issueMessage()}
                      action={{
                        label: fixing() ? "Updating…" : "Update bag",
                        onClick: () => {
                          void updateBag();
                        },
                        disabled: busy(),
                      }}
                    />
                  </Show>
                  <Show when={message().length > 0}>
                    <InlineBanner
                      tone="critical"
                      title="Could not update your bag"
                      message={message()}
                    />
                  </Show>
                </div>
              </Show>

              <div id={style.bagLayout}>
                <section id={style.bagLines} aria-label="Bag items">
                  <ul>
                    <For
                      each={cartState.cart().lines}
                      keyed={(line) => line.productId}
                    >
                      {(line) => (
                        <li>
                          <CartLine
                            line={line()}
                            disabled={busy()}
                            onQuantity={changeQuantity}
                            onRemove={removeLine}
                          />
                        </li>
                      )}
                    </For>
                  </ul>
                </section>

                <CartSummary
                  lineCount={cartState.cart().itemCount}
                  pieceCount={cartState.cart().pieceCount}
                  subtotalCents={cartState.cart().subtotalCents}
                  totalCents={cartState.cart().totalCents}
                  checkoutDisabled={
                    cartState.cart().lines.length === 0 ||
                    !cartState.cart().checkoutReady
                  }
                  onClear={() => {
                    if (busy()) return;
                    setClearOpen(true);
                  }}
                  clearing={clearing()}
                  clearDisabled={busy()}
                />
              </div>
            </Show>

            <p id={style.announcement} aria-live="polite">
              {announcement()}
            </p>

            <Show when={clearOpen()}>
              <ConfirmDialog
                title="Clear your bag?"
                message="Every line will be removed from this bag. You can add products again at any time."
                note="This cannot be undone."
                confirmLabel="Clear bag"
                tone="critical"
                pending={clearing()}
                onConfirm={() => {
                  void clearBag();
                }}
                onCancel={() => setClearOpen(false)}
              />
            </Show>
          </div>
        </StoreLayout>
      </Loading>
    </Errored>
  );
}
