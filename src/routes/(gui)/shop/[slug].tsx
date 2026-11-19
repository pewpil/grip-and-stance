import { createMemo, createSignal, For, Show } from "solid-js";
import { useParams } from "@solidjs/router";
import { Breadcrumb, type BreadcrumbItem } from "../../../components/shop/Breadcrumb";
import { EmptyState } from "../../../components/shop/EmptyState";
import { QuantityStepper } from "../../../components/shop/QuantityStepper";
import { SectionHeader } from "../../../components/landing/SectionHeader";
import { ShopProductCard } from "../../../components/shop/ShopProductCard";
import { StoreLayout } from "../../../components/shop/StoreLayout";
import { formatPeso } from "../../../lib/shop/money";
import { useShop } from "../../../lib/shop/store";
import style from "../../../styles/pages/(gui)/shop/[slug].module.css";

export default function ProductPage() {
  const shop = useShop();
  const params = useParams();

  const [quantity, setQuantity] = createSignal(1);
  const [announcement, setAnnouncement] = createSignal("");

  const product = createMemo(() => shop.productBySlug(params.slug ?? ""));
  const availableProduct = createMemo(() => {
    const current = product();
    return current !== undefined && current.active ? current : undefined;
  });

  const categoryName = createMemo(() => {
    const current = product();
    if (!current) return "";
    return (
      shop.categories().find((item) => item.slug === current.category)?.name ??
      current.category
    );
  });

  const related = createMemo(() => {
    const current = product();
    if (!current || !current.active) return [];
    return shop
      .activeProducts()
      .filter(
        (item) => item.category === current.category && item.id !== current.id,
      )
      .slice(0, 3);
  });

  const breadcrumbs = createMemo<BreadcrumbItem[]>(() => {
    const current = product();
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
        label: categoryName(),
        href: `/shop?category=${current.category}`,
      },
      { label: current.name },
    ];
  });

  const stockText = () => {
    const current = product();
    if (!current || current.stock < 1) return "Out of stock";
    if (current.stock <= 6) return `Only ${current.stock} left in stock`;
    return `${current.stock} in stock`;
  };

  const outOfStock = () => (product()?.stock ?? 0) < 1;

  const maxQuantity = () => Math.max(1, product()?.stock ?? 1);
  const safeQuantity = createMemo(() =>
    Math.min(quantity(), maxQuantity()),
  );

  const addProduct = (productId: string) => {
    const current = shop.productById(productId);
    if (!current) return;
    if (!shop.addToCart(productId, 1)) return;
    const pieces = shop.cartPieceCount();
    setAnnouncement(
      `${current.name} added to bag. ${pieces} ${
        pieces === 1 ? "piece" : "pieces"
      } in bag.`,
    );
  };

  const addCurrentProduct = () => {
    const current = product();
    if (!current) return;
    if (!shop.addToCart(current.id, safeQuantity())) return;
    const pieces = shop.cartPieceCount();
    setAnnouncement(
      `${safeQuantity()} × ${current.name} added to bag. ${pieces} ${
        pieces === 1 ? "piece" : "pieces"
      } in bag.`,
    );
  };

  const withCategoryName = (slug: string) =>
    shop.categories().find((item) => item.slug === slug)?.name ?? slug;

  return (
    <StoreLayout>
      <div id={style.detailsPage}>
        <Breadcrumb items={breadcrumbs()} />

        <Show
          when={availableProduct()}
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
            <div id={style.detailsContent}>
              <div id={style.productLayout}>
                <figure id={style.productMedia}>
                  <Show
                    when={current().garment}
                    fallback={
                      <span id={style.productMediaLabel}>
                        <span id={style.productMediaName}>
                          {current().name} ·{" "}
                        </span>
                        Media slot
                      </span>
                    }
                  >
                    {(garment) => (
                      <img
                        src={garment()}
                        alt={current().name}
                        width="480"
                        height="640"
                      />
                    )}
                  </Show>
                </figure>

                <div id={style.productInfo}>
                  <span id={style.productBrand}>Grip &amp; Stance</span>
                  <h1>{current().name}</h1>
                  <data
                    id={style.productPrice}
                    value={formatPeso(current().priceCents)}
                  >
                    {formatPeso(current().priceCents)}
                  </data>
                  <p
                    id={style.productStock}
                    class={{ [style.stockOut]: outOfStock() }}
                  >
                    {stockText()}
                  </p>
                  <p id={style.productDescription}>{current().description}</p>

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
                        label={`Quantity for ${current().name}`}
                      />
                      <button
                        id={style.addButton}
                        type="button"
                        onClick={addCurrentProduct}
                      >
                        Add to bag
                      </button>
                    </div>
                  </Show>

                  <p id={style.pickupNote}>
                    Free pickup in Manila. Demo store: no payment is taken.
                  </p>

                  <dl id={style.productMeta}>
                    <div>
                      <dt>Category</dt>
                      <dd>/ {categoryName()}</dd>
                    </div>
                    <div>
                      <dt>SKU</dt>
                      <dd>/ {current().sku}</dd>
                    </div>
                    <div>
                      <dt>Care</dt>
                      <dd>/ {current().care}</dd>
                    </div>
                  </dl>

                  <p id={style.announcement} aria-live="polite">
                    {announcement()}
                  </p>
                </div>
              </div>

              <Show when={related().length > 0}>
                <section id={style.related}>
                  <SectionHeader
                    eyebrow={`02 / More from ${categoryName()}`}
                    title="Complete the kit"
                    action={{
                      label: "View all",
                      href: `/shop?category=${current().category}`,
                    }}
                  />
                  <div id={style.relatedGrid}>
                    <For each={related()}>
                      {(item) => (
                        <ShopProductCard
                          product={item}
                          categoryName={withCategoryName(item.category)}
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
  );
}
