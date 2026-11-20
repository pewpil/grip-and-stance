import {
  createMemo,
  createSignal,
  Errored,
  For,
  Loading,
  onSettled,
  Show,
} from "solid-js";
import { useSearchParams } from "@solidjs/router";
import { Breadcrumb } from "../../../components/shop/Breadcrumb";
import { EmptyState } from "../../../components/shop/EmptyState";
import { FilterBar } from "../../../components/shop/FilterBar";
import { ProductGridSkeleton } from "../../../components/shop/ProductGridSkeleton";
import { ShopProductCard } from "../../../components/shop/ShopProductCard";
import { StoreLayout } from "../../../components/shop/StoreLayout";
import type { SortOption } from "../../../lib/shop/contract";
import { createCartState } from "../../../lib/shop/cart-state";
import {
  addToCart,
  listProducts,
} from "../../../server/shop/functions";
import style from "../../../styles/pages/(gui)/shop/index.module.css";

const sortLabels: Record<SortOption, string> = {
  featured: "Featured",
  "price-asc": "Price low–high",
  "price-desc": "Price high–low",
};

export default function ShopPage() {
  const cartState = createCartState();
  const [searchParams, setSearchParams] = useSearchParams();

  const [queryDraft, setQueryDraft] = createSignal("");
  const [query, setQuery] = createSignal("");
  const [sort, setSort] = createSignal<SortOption>("featured");
  const [announcement, setAnnouncement] = createSignal("");
  const [addingId, setAddingId] = createSignal<string>();

  let searchTimer: ReturnType<typeof setTimeout> | undefined;

  onSettled(() => () => {
    if (searchTimer !== undefined) clearTimeout(searchTimer);
  });

  /** Commit the typed search after a pause; typing itself never fetches. */
  const changeQuery = (value: string) => {
    setQueryDraft(value);
    if (searchTimer !== undefined) clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
      searchTimer = undefined;
      setQuery(value);
    }, 275);
  };

  const selectedCategory = () => {
    const value = searchParams.category;
    return typeof value === "string" && value.length > 0 ? value : "all";
  };

  const listing = createMemo(() => {
    const search = query().trim();
    const category = selectedCategory();
    return listProducts({
      ...(search.length > 0 ? { search } : {}),
      ...(category !== "all" ? { category } : {}),
      sort: sort(),
    });
  });

  const activeCount = () =>
    listing().categories.reduce(
      (total, category) => total + category.productCount,
      0,
    );

  const chooseCategory = (slug: string) => {
    setSearchParams({ category: slug === "all" ? undefined : slug });
  };

  const clearFilters = () => {
    if (searchTimer !== undefined) {
      clearTimeout(searchTimer);
      searchTimer = undefined;
    }
    setQueryDraft("");
    setQuery("");
    setSort("featured");
    setSearchParams({ category: undefined });
  };

  const addProduct = async (productId: string) => {
    if (addingId() !== undefined) return;

    setAddingId(productId);
    try {
      const result = cartState.applyMutation(
        await addToCart({ productId, quantity: 1 }),
      );
      const product = listing().items.find((item) => item.id === productId);

      if (!result.ok) {
        setAnnouncement(result.message);
        return;
      }

      const pieces = result.cart.pieceCount;
      setAnnouncement(
        `${product?.name ?? "Item"} added to bag. ${pieces} ${
          pieces === 1 ? "piece" : "pieces"
        } in bag.`,
      );
    } catch {
      setAnnouncement("We could not add that item. Try again.");
    } finally {
      setAddingId(undefined);
    }
  };

  return (
    <Errored
      fallback={(_error, reset) => (
        <StoreLayout>
          <div id={style.shopPage}>
            <EmptyState
              icon="search"
              title="Could not load the shop"
              body="The product list did not load. Check your connection and try again."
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
            <ProductGridSkeleton label="Loading products" />
          </StoreLayout>
        }
      >
        <StoreLayout bagCount={cartState.cart().pieceCount}>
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
              <p id={style.headerCount}>{activeCount()} products</p>
            </header>

            <FilterBar
              query={queryDraft()}
              category={selectedCategory()}
              sort={sort()}
              categories={listing().categories}
              onQuery={changeQuery}
              onCategory={chooseCategory}
              onSort={setSort}
            />

            <p id={style.listingMeta} aria-live="polite">
              Showing {listing().total} of {activeCount()} products · sorted by{" "}
              {sortLabels[sort()]}
            </p>

            <Show
              when={listing().items.length > 0}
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
                <For each={listing().items}>
                  {(product) => (
                    <ShopProductCard
                      product={product}
                      pending={addingId() === product.id}
                      addDisabled={addingId() !== undefined}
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
      </Loading>
    </Errored>
  );
}
