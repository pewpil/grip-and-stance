import { createMemo, createSignal, For, Show } from "solid-js";
import { useSearchParams } from "@solidjs/router";
import { Breadcrumb } from "../../../components/shop/Breadcrumb";
import { EmptyState } from "../../../components/shop/EmptyState";
import { FilterBar, type SortOption } from "../../../components/shop/FilterBar";
import { ShopProductCard } from "../../../components/shop/ShopProductCard";
import { StoreLayout } from "../../../components/shop/StoreLayout";
import { useShop } from "../../../lib/shop/store";
import style from "../../../styles/pages/(gui)/shop/index.module.css";

const sortLabels: Record<SortOption, string> = {
  featured: "Featured",
  "price-asc": "Price low–high",
  "price-desc": "Price high–low",
};

export default function ShopPage() {
  const shop = useShop();
  const [searchParams, setSearchParams] = useSearchParams();

  const [query, setQuery] = createSignal("");
  const [sort, setSort] = createSignal<SortOption>("featured");
  const [announcement, setAnnouncement] = createSignal("");

  const category = createMemo(() => {
    const value = searchParams.category;
    if (
      typeof value === "string" &&
      shop.shoppableCategories().some((item) => item.slug === value)
    ) {
      return value;
    }
    return "all";
  });

  const visibleProducts = createMemo(() => {
    const term = query().trim().toLocaleLowerCase();
    const selected = category();

    const matches = shop
      .activeProducts()
      .filter((product) => selected === "all" || product.category === selected)
      .filter(
        (product) =>
          term.length === 0 ||
          product.name.toLocaleLowerCase().includes(term),
      );

    if (sort() === "price-asc") {
      return [...matches].sort((a, b) => a.priceCents - b.priceCents);
    }
    if (sort() === "price-desc") {
      return [...matches].sort((a, b) => b.priceCents - a.priceCents);
    }
    return matches;
  });

  const categoryName = (slug: string) =>
    shop.categories().find((item) => item.slug === slug)?.name ?? slug;

  const chooseCategory = (slug: string) => {
    setSearchParams({ category: slug === "all" ? undefined : slug });
  };

  const clearFilters = () => {
    setQuery("");
    setSort("featured");
    setSearchParams({ category: undefined });
  };

  const addProduct = (productId: string) => {
    const product = shop.productById(productId);
    if (!product) return;
    if (!shop.addToCart(productId, 1)) return;

    const pieces = shop.cartPieceCount();
    setAnnouncement(
      `${product.name} added to bag. ${pieces} ${
        pieces === 1 ? "piece" : "pieces"
      } in bag.`,
    );
  };

  return (
    <StoreLayout>
      <div id={style.shopPage}>
        <Breadcrumb
          items={[
            { label: "Home", href: "/" },
            { label: "Shop", href: "/shop" },
            { label: "All products" },
          ]}
        />

        <header id={style.pageHeader}>
          <div>
            <p id={style.eyebrow}>Shop / All products</p>
            <h1>Shop all</h1>
          </div>
          <p id={style.headerCount}>
            {shop.activeProducts().length} products
          </p>
        </header>

        <FilterBar
          query={query()}
          category={category()}
          sort={sort()}
          categories={shop.shoppableCategories()}
          onQuery={setQuery}
          onCategory={chooseCategory}
          onSort={setSort}
        />

        <p id={style.listingMeta} aria-live="polite">
          Showing {visibleProducts().length} of {shop.activeProducts().length}{" "}
          products · sorted by {sortLabels[sort()]}
        </p>

        <Show
          when={visibleProducts().length > 0}
          fallback={
            <EmptyState
              icon="search"
              title="No products match"
              body="Try a different search term, or clear the filters to see everything in stock."
              actionLabel="Clear filters"
              onAction={clearFilters}
            />
          }
        >
          <div id={style.productGrid}>
            <For each={visibleProducts()}>
              {(product) => (
                <ShopProductCard
                  product={product}
                  categoryName={categoryName(product.category)}
                  onAdd={addProduct}
                />
              )}
            </For>
          </div>
        </Show>

        <p id={style.announcement} aria-live="polite">
          {announcement()}
        </p>
      </div>
    </StoreLayout>
  );
}
