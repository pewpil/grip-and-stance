import { createMemo, createSignal, Errored, For, Loading, Show } from "solid-js";
import type { Signal, SourceAccessor } from "solid-js";
import type { JSX } from "@solidjs/web";
import { useParams } from "@solidjs/router";
import type { Params } from "@solidjs/router";
import { Breadcrumb, type BreadcrumbItem } from "../../../components/shop/Breadcrumb";
import { EmptyState } from "../../../components/shop/EmptyState";
import { LoadingState } from "../../../components/shop/LoadingState";
import { QuantityStepper } from "../../../components/shop/QuantityStepper";
import { SectionHeader } from "../../../components/landing/SectionHeader";
import { ShopProductCard } from "../../../components/shop/ShopProductCard";
import { StoreLayout } from "../../../components/shop/StoreLayout";
import { formatPeso } from "../../../lib/shop/format";
import { resolveProductImage } from "../../../lib/shop/imagery";
import type {
  CartMutationResult,
  ProductDetailResult,
  ProductView,
} from "../../../lib/shop/contract";
import type { CartState } from "../../../lib/shop/cart-state";
import { createCartState } from "../../../lib/shop/cart-state";
import {
  addToCart,
  getProductBySlug,
} from "../../../server/shop/functions";
import style from "../../../styles/pages/(gui)/shop/[slug].module.css";

export default function ProductPage(): JSX.Element {
  const cartState: CartState = createCartState();
  const params: Params = useParams<Params>();

  const [quantity, setQuantity]: Signal<number> = createSignal<number>(1);
  const [announcement, setAnnouncement]: Signal<string> = createSignal<string>("");
  const [pendingAdd, setPendingAdd]: Signal<string | undefined> = createSignal<string>();

  const slug: () => string = () => params.slug ?? "";
  const detail: SourceAccessor<ProductDetailResult | null> = createMemo<ProductDetailResult | null>(() => getProductBySlug(slug()));

  const breadcrumbs: SourceAccessor<BreadcrumbItem[]> = createMemo<BreadcrumbItem[]>(() => {
    const current: ProductDetailResult | null = detail();
    if (!current) {
      return [
        { label: "Home", href: "/" },
        { label: "Shop", href: "/shop" },
        { label: "Product unavailable" },
      ];
    }
    return [
      { label: "Home", href: "/" },
      { label: "Shop", href: "/shop" },
      {
        label: current.product.category.name,
        href: `/shop?category=${current.product.category.slug}`,
      },
      { label: current.product.name },
    ];
  });

  const stockText: () => string = () => {
    const current: ProductView | undefined = detail()?.product;
    if (!current || current.stock < 1) return "Out of stock";
    if (current.stock <= 6) return `Only ${current.stock} left in stock`;
    return `${current.stock} in stock`;
  };

  const outOfStock: () => boolean = () => (detail()?.product.stock ?? 0) < 1;
  const maxQuantity: () => number = () => Math.max(1, detail()?.product.stock ?? 1);
  const safeQuantity: () => number = () => Math.min(quantity(), maxQuantity());
  const imageSrc: () => string | undefined = () => {
    const current: ProductView | undefined = detail()?.product;
    return current ? resolveProductImage(current.image) : undefined;
  };

  const announceAdded: (name: string, pieces: number, amount: number) => void = (name: string, pieces: number, amount: number) => {
    setAnnouncement(
      `${amount} × ${name} added to bag. ${pieces} ${
        pieces === 1 ? "piece" : "pieces"
      } in bag.`,
    );
  };

  const addProduct: (productId: string, amount?: number) => Promise<void> = async (productId: string, amount = 1) => {
    if (pendingAdd() !== undefined) return;

    setPendingAdd(productId);
    try {
      const result: CartMutationResult = cartState.applyMutation(
        await addToCart({ productId, quantity: amount }),
      );
      if (!result.ok) {
        setAnnouncement(result.message);
        return;
      }
      const name: string | undefined =
        detail()?.product.id === productId
          ? detail()?.product.name
          : detail()?.related.find((item) => item.id === productId)?.name;
      announceAdded(name ?? "Item", result.cart.pieceCount, amount);
    } catch {
      setAnnouncement("We could not add that item. Try again.");
    } finally {
      setPendingAdd(undefined);
    }
  };

  const addCurrentProduct: () => void = () => {
    const current: ProductView | undefined = detail()?.product;
    if (!current) return;
    void addProduct(current.id, safeQuantity());
  };

  return (
    <Errored
      fallback={(_error, reset) => (
        <StoreLayout>
          <div id={style.detailsPage}>
            <EmptyState
              icon="search"
              title="Could not load this product"
              body="The product did not load. Check your connection and try again."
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
            <div id={style.detailsPage} class={style.loadingPage}>
              <LoadingState label="Loading product" />
            </div>
          </StoreLayout>
        }
      >
        <StoreLayout bagCount={cartState.cart().pieceCount}>
          <div id={style.detailsPage}>
            <Breadcrumb items={breadcrumbs()} />

            <Show
              when={detail()}
              fallback={
                <div id={style.unavailablePanel}>
                  <EmptyState
                    icon="search"
                    title="Product unavailable"
                    body="This product is no longer available or is hidden from the shop. Browse the full range to find something else."
                    actionLabel="Shop all"
                    actionHref="/shop"
                  />
                </div>
              }
            >
              {(current) => (
                <div>
                  <div id={style.productLayout}>
                    <figure id={style.productMedia}>
                      <Show
                        when={imageSrc()}
                        fallback={
                          <span id={style.productMediaLabel}>
                            <span id={style.productMediaName}>
                              {current().product.name} ·{" "}
                            </span>
                            Media slot
                          </span>
                        }
                      >
                        {(src) => (
                          <img
                            src={src()}
                            alt={current().product.name}
                            width="480"
                            height="640"
                          />
                        )}
                      </Show>
                    </figure>

                    <div id={style.productInfo}>
                      <span id={style.productBrand}>Grip &amp; Stance</span>
                      <h1>{current().product.name}</h1>
                      <data
                        id={style.productPrice}
                        value={formatPeso(current().product.priceCents)}
                      >
                        {formatPeso(current().product.priceCents)}
                      </data>
                      <p
                        id={style.productStock}
                        class={{ [style.stockOut]: outOfStock() }}
                      >
                        {stockText()}
                      </p>
                      <p id={style.productDescription}>
                        {current().product.description}
                      </p>

                      <Show
                        when={!outOfStock()}
                        fallback={
                          <button id={style.addButton} type="button" disabled>
                            Add to bag
                          </button>
                        }
                      >
                        <div id={style.purchaseRow}>
                          <QuantityStepper
                            value={safeQuantity()}
                            max={maxQuantity()}
                            onChange={setQuantity}
                            label={`Quantity for ${current().product.name}`}
                          />
                          <button
                            id={style.addButton}
                            type="button"
                            disabled={pendingAdd() !== undefined}
                            aria-busy={
                              pendingAdd() === current().product.id
                                ? "true"
                                : undefined
                            }
                            onClick={addCurrentProduct}
                          >
                            {pendingAdd() === current().product.id
                              ? "Adding…"
                              : "Add to bag"}
                          </button>
                        </div>
                      </Show>

                      <p id={style.pickupNote}>
                        Free pickup in Manila. Demo store: no payment is taken.
                      </p>

                      <dl id={style.productMeta}>
                        <div>
                          <dt>Category</dt>
                          <dd>/ {current().product.category.name}</dd>
                        </div>
                        <div>
                          <dt>SKU</dt>
                          <dd>/ {current().product.sku}</dd>
                        </div>
                        <div>
                          <dt>Care</dt>
                          <dd>/ {current().product.care}</dd>
                        </div>
                      </dl>

                      <p id={style.announcement} aria-live="polite">
                        {announcement()}
                      </p>
                    </div>
                  </div>

                  <Show when={current().related.length > 0}>
                    <section id={style.related}>
                      <SectionHeader
                        eyebrow={`02 / More from ${current().product.category.name}`}
                        title="Complete the kit"
                        action={{
                          label: "View all",
                          href: `/shop?category=${current().product.category.slug}`,
                        }}
                      />
                      <div id={style.relatedGrid}>
                        <For each={current().related}>
                          {(item) => (
                            <ShopProductCard
                              product={item}
                              pending={pendingAdd() === item.id}
                              addDisabled={pendingAdd() !== undefined}
                              onAdd={addProduct}
                            />
                          )}
                        </For>
                      </div>
                    </section>
                  </Show>
                </div>
              )}
            </Show>
          </div>
        </StoreLayout>
      </Loading>
    </Errored>
  );
}
