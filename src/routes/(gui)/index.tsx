import { createMemo, Errored, For, Loading, Show } from "solid-js";
import type { SourceAccessor } from "solid-js";
import type { JSX } from "@solidjs/web";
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

export default function Home(): JSX.Element {
  const featured: SourceAccessor<ProductListResult> =
    createMemo<ProductListResult>(async () => {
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
                  layout="featured"
                />
              }
            >
              <Show when={featured()}>
                {(result) => (
                  <Show
                    when={result().items.length === 0}
                    fallback={
                      <div id={style.productGrid}>
                        <For each={result().items.slice(0, 4)}>
                          {(product) => <ProductCard product={product} />}
                        </For>
                      </div>
                    }
                  >
                    <EmptyState
                      icon="search"
                      title="No new arrivals"
                      body="Fresh drops land here first. Check back soon."
                      actionLabel="Shop all"
                    />
                  </Show>
                )}
              </Show>
            </Loading>
          </Errored>
        </section>
        <EditorialBand />
        <Newsletter />
      </main>
      <Footer />
    </div>
  );
}
