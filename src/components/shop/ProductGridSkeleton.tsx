import type { JSX } from "@solidjs/web";
import { For } from "solid-js";
import style from "../../styles/components/shop/ProductGridSkeleton.module.css";

export type ProductGridSkeletonLayout = "shop" | "featured";

export type ProductGridSkeletonProps = {
  label: string;
  count?: number;
  /** Matches the grid that owns the loaded cards. */
  layout?: ProductGridSkeletonLayout;
};

export function ProductGridSkeleton(
  props: ProductGridSkeletonProps,
): JSX.Element {
  const slots: () => number[] = () =>
    Array.from<unknown, number>(
      { length: props.count ?? 8 },
      (_, index) => index,
    );

  return (
    <section id={style.productSkeleton} aria-busy="true" aria-live="polite">
      <p id={style.skeletonLabel}>{props.label}</p>
      <div
        id={style.skeletonGrid}
        class={{ [style.skeletonGridFeatured]: props.layout === "featured" }}
      >
        <For each={slots()} keyed={false}>
          {() => (
            <div id={style.skeletonCard}>
              <span aria-hidden="true" />
              <span aria-hidden="true">
                <span class={style.skeletonBarShort} />
                <span />
                <span />
                <span class={style.skeletonBarShort} />
              </span>
              <span aria-hidden="true" />
            </div>
          )}
        </For>
      </div>
    </section>
  );
}
