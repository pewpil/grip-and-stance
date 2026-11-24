import { createMemo, Errored, For, Loading, Show } from "solid-js";
import type { SourceAccessor } from "solid-js";
import type { JSX } from "@solidjs/web";
import { useSearchParams } from "@solidjs/router";
import type {
  NavigateOptions,
  SearchParams,
  SetSearchParams,
} from "@solidjs/router";
import { CategoryTile } from "../../components/landing/CategoryTile";
import { EditorialBand } from "../../components/landing/EditorialBand";
import { Footer } from "../../components/landing/Footer";
import { Header } from "../../components/landing/Header";
import { Hero } from "../../components/landing/Hero";
import { Newsletter } from "../../components/landing/Newsletter";
import { ProductCard } from "../../components/landing/ProductCard";
import { SectionHeader } from "../../components/landing/SectionHeader";
import { EmptyState } from "../../components/shop/EmptyState";
import { ProductGridSkeleton } from "../../components/shop/ProductGridSkeleton";
import { demoFeaturedProducts } from "../../data/demo-products";
import { categories } from "../../data/landing";
import type { ProductListResult } from "../../lib/shop/contract";
import { listProducts } from "../../server/shop/functions";
import style from "../../styles/pages/(gui)/index.module.css";

type FeaturedDemoState = "success" | "loading" | "error" | "empty";

const featuredDemoStates: readonly FeaturedDemoState[] = [
  "success",
  "loading",
  "error",
  "empty",
];

const featuredDemoLabels: Record<FeaturedDemoState, string> = {
  success: "Success",
  loading: "Loading",
  error: "Error",
  empty: "Empty",
};

const featuredDemoHints: Record<FeaturedDemoState, string> = {
  success:
    "Products render from the server, or from the local demo catalog when the server is unavailable.",
  loading: "The skeleton is rendered directly for this demo state.",
  error: "The error fallback with Try again is shown.",
  empty: "The page resolves with zero items and the grid is empty.",
};

const isFeaturedDemoState: (value: unknown) => value is FeaturedDemoState = (
  value: unknown,
): value is FeaturedDemoState => {
  if (typeof value !== "string") return false;
  const states: readonly string[] = featuredDemoStates;
  return states.includes(value);
};

export default function Home(): JSX.Element {
  const [searchParams, setSearchParams]: [
    Partial<SearchParams>,
    (params: SetSearchParams, options?: Partial<NavigateOptions>) => void,
  ] = useSearchParams<SearchParams>();

  const demoState: () => FeaturedDemoState = () => {
    if (!import.meta.env.DEV) return "success";
    const value: string | string[] | undefined = searchParams.featured;
    return isFeaturedDemoState(value) ? value : "success";
  };

  const chooseDemoState: (state: FeaturedDemoState) => void = (
    state: FeaturedDemoState,
  ) => {
    setSearchParams({ featured: state }, { replace: true, scroll: false });
  };

  const demoLoading: () => boolean = () =>
    import.meta.env.DEV && demoState() === "loading";

  const featured: SourceAccessor<ProductListResult> =
    createMemo<ProductListResult>(async () => {
      const state: FeaturedDemoState = demoState();

      if (state === "loading") {
        // Not rendered while demoLoading is true; resolve so nothing stays pending.
        return Promise.resolve<ProductListResult>({
          items: [],
          total: 0,
          categories: [],
        });
      }
      if (state === "error") {
        return Promise.reject<ProductListResult>(
          new Error("Demo: new arrivals failed to load."),
        );
      }
      if (state === "empty") {
        return Promise.resolve<ProductListResult>({
          items: [],
          total: 0,
          categories: [],
        });
      }
      if (import.meta.env.DEV) {
        // Development success state: keep the demo usable without Postgres.
        // Production always takes the plain server path below.
        return listProducts({ sort: "featured" }).catch(
          (): ProductListResult => demoFeaturedProducts,
        );
      }
      return listProducts({ sort: "featured" });
    });

  return (
    <div id={style.page}>
      <a id={style.skipLink} href={`#${style.main}`} target="_self">
        Skip to content
      </a>
      <Header />
      <main id={style.main} tabindex="-1">
        <Hero />
        <section id={style.categories}>
          <SectionHeader eyebrow="02 / Categories" title="Shop by sport" />
          <div id={style.categoryGrid}>
            <For each={categories}>
              {(category) => <CategoryTile category={category} />}
            </For>
          </div>
        </section>
        <section id={style.featured}>
          <SectionHeader
            eyebrow="03 / New arrivals"
            title="New this week"
            action={{ label: "View all", href: "/shop" }}
          />
          <Show when={import.meta.env.DEV}>
            <nav
              id={style.featuredDemo}
              aria-label="Featured products demo state"
            >
              <span id={style.featuredDemoLabel}>Demo state</span>
              <For each={featuredDemoStates} keyed={false}>
                {(state) => (
                  <button
                    type="button"
                    aria-pressed={demoState() === state() ? "true" : "false"}
                    onClick={() => chooseDemoState(state())}
                  >
                    {featuredDemoLabels[state()]}
                  </button>
                )}
              </For>
              <span id={style.featuredDemoHint}>
                {featuredDemoHints[demoState()]}
              </span>
            </nav>
          </Show>
          <Show
            when={demoLoading()}
            fallback={
              <Errored
                fallback={(_error, reset) => (
                  <EmptyState
                    icon="search"
                    title="Could not load new arrivals"
                    body="The products did not load. Check your connection and try again."
                    actionLabel="Try again"
                    onAction={reset}
                  />
                )}
              >
                <Loading
                  fallback={
                    <ProductGridSkeleton
                      label="Loading new arrivals"
                      count={4}
                    />
                  }
                >
                  <Show when={featured()}>
                    {(result) => (
                      <div id={style.productGrid}>
                        <For each={result().items.slice(0, 4)}>
                          {(product) => <ProductCard product={product} />}
                        </For>
                      </div>
                    )}
                  </Show>
                </Loading>
              </Errored>
            }
          >
            <ProductGridSkeleton label="Loading new arrivals" count={4} />
          </Show>
        </section>
        <EditorialBand />
        <Newsletter />
      </main>
      <Footer />
    </div>
  );
}
