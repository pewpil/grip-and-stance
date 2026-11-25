import {
  createMemo,
  createSignal,
  Errored,
  For,
  Loading,
  onSettled,
  Show,
} from "solid-js";
import type { Signal, SourceAccessor } from "solid-js";
import type { JSX } from "@solidjs/web";
import { useSearchParams } from "@solidjs/router";
import type {
  NavigateOptions,
  SearchParams,
  SetSearchParams,
} from "@solidjs/router";
import { Breadcrumb } from "../../../components/shop/Breadcrumb";
import { EmptyState } from "../../../components/shop/EmptyState";
import { FilterBar } from "../../../components/shop/FilterBar";
import { ProductGridSkeleton } from "../../../components/shop/ProductGridSkeleton";
import { ShopProductCard } from "../../../components/shop/ShopProductCard";
import { StoreLayout } from "../../../components/shop/StoreLayout";
import type {
  CartMutationResult,
  CategoryView,
  ProductListResult,
  ProductView,
  SortOption,
} from "../../../lib/shop/contract";
import type { CartState } from "../../../lib/shop/cart-state";
import { createCartState } from "../../../lib/shop/cart-state";
import { addToCart, listProducts } from "../../../server/shop/functions";
import style from "../../../styles/pages/(gui)/shop/index.module.css";

const sortLabels: Record<SortOption, string> = {
  featured: "Featured",
  "price-asc": "Price low–high",
  "price-desc": "Price high–low",
};

/** PL4 chips while the listing read is pending; FilterBar uses slug/name only. */
const pendingCategories: readonly CategoryView[] = [
  { id: "training", slug: "training", name: "Training" },
  { id: "running", slug: "running", name: "Running" },
  { id: "court", slug: "court", name: "Court" },
];

export default function ShopPage(): JSX.Element {
  const cartState: CartState = createCartState();
  const [searchParams, setSearchParams]: [
    Partial<SearchParams>,
    (params: SetSearchParams, options?: Partial<NavigateOptions>) => void,
  ] = useSearchParams<SearchParams>();

  const [queryDraft, setQueryDraft]: Signal<string> = createSignal<string>("");
  const [query, setQuery]: Signal<string> = createSignal<string>("");
  const [sort, setSort]: Signal<SortOption> =
    createSignal<SortOption>("featured");
  const [announcement, setAnnouncement]: Signal<string> =
    createSignal<string>("");
  const [addingId, setAddingId]: Signal<string | undefined> =
    createSignal<string>();

  let searchTimer: ReturnType<typeof setTimeout> | undefined;

  onSettled(() => () => {
    if (searchTimer !== undefined) clearTimeout(searchTimer);
  });

  /** Commit the typed search after a pause; typing itself never fetches. */
  const changeQuery: (value: string) => void = (value: string) => {
    setQueryDraft(value);
    if (searchTimer !== undefined) clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
      searchTimer = undefined;
      setQuery(value);
    }, 275);
  };

  const selectedCategory: () => string = () => {
    const value: string | string[] | undefined = searchParams.category;
    return typeof value === "string" && value.length > 0 ? value : "all";
  };

  const listing: SourceAccessor<ProductListResult> =
    createMemo<ProductListResult>(() => {
      const search: string = query().trim();
      const category: string = selectedCategory();
      return listProducts({
        ...(search.length > 0 ? { search } : {}),
        ...(category !== "all" ? { category } : {}),
        sort: sort(),
      });
    });

  const activeCount: () => number = () =>
    listing().categories.reduce(
      (total, category) => total + category.productCount,
      0,
    );

  const chooseCategory: (slug: string) => void = (slug: string) => {
    setSearchParams({ category: slug === "all" ? undefined : slug });
  };

  const clearFilters: () => void = () => {
    if (searchTimer !== undefined) {
      clearTimeout(searchTimer);
      searchTimer = undefined;
    }
    setQueryDraft("");
    setQuery("");
    setSort("featured");
    setSearchParams({ category: undefined });
  };

  const addProduct: (productId: string) => Promise<void> = async (
    productId: string,
  ) => {
    if (addingId() !== undefined) return;

    setAddingId(productId);
    try {
      const result: CartMutationResult = cartState.applyMutation(
        await addToCart({ productId, quantity: 1 }),
      );
      const product: ProductView | undefined = listing().items.find(
        (item) => item.id === productId,
      );

      if (!result.ok) {
        setAnnouncement(result.message);
        return;
      }

      const pieces: number = result.cart.pieceCount;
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
              </header>

              <FilterBar
                query={queryDraft()}
                category={selectedCategory()}
                sort={sort()}
                categories={pendingCategories}
                onQuery={changeQuery}
                onCategory={chooseCategory}
                onSort={setSort}
              />

              <div id={style.loadingGrid}>
                <ProductGridSkeleton label="Loading products" layout="shop" />
              </div>
            </div>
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
