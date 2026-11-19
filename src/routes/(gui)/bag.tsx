import { For, Show } from "solid-js";
import { Breadcrumb } from "../../components/shop/Breadcrumb";
import { CartLine } from "../../components/shop/CartLine";
import { CartSummary } from "../../components/shop/CartSummary";
import { EmptyState } from "../../components/shop/EmptyState";
import { LoadingState } from "../../components/shop/LoadingState";
import { StoreLayout } from "../../components/shop/StoreLayout";
import { useShop } from "../../lib/shop/store";
import style from "../../styles/pages/(gui)/bag.module.css";

export default function BagPage() {
  const shop = useShop();

  const itemLabel = () => (shop.cartLineCount() === 1 ? "item" : "items");
  const pieceLabel = () => (shop.cartPieceCount() === 1 ? "piece" : "pieces");

  const categoryName = (slug: string) =>
    shop.categories().find((item) => item.slug === slug)?.name ?? slug;

  return (
    <StoreLayout>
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
            <Show when={shop.hydrated()} fallback="Loading bag…">
              {shop.cartLineCount()} {itemLabel()} · {shop.cartPieceCount()}{" "}
              {pieceLabel()}
            </Show>
          </p>
        </header>

        <Show
          when={shop.hydrated()}
          fallback={<LoadingState label="Loading your bag" />}
        >
          <Show
            when={shop.cartLines().length > 0}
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
            <div id={style.bagLayout}>
              <section id={style.bagLines} aria-label="Bag items">
                <ul>
                  <For each={shop.cartLines()}>
                    {(line) => (
                      <li>
                        <CartLine
                          line={line}
                          categoryName={categoryName(line.product.category)}
                          onQuantity={shop.setQuantity}
                          onRemove={shop.removeFromCart}
                        />
                      </li>
                    )}
                  </For>
                </ul>
              </section>

              <CartSummary
                lineCount={shop.cartLineCount()}
                pieceCount={shop.cartPieceCount()}
                subtotalCents={shop.subtotalCents()}
                totalCents={shop.totalCents()}
                checkoutDisabled={shop.cartLines().length === 0}
              />
            </div>
          </Show>
        </Show>
      </div>
    </StoreLayout>
  );
}
