import { For } from "solid-js";
import style from "../../styles/components/shop/ProductGridSkeleton.module.css";

export type ProductGridSkeletonProps = {
  label: string;
  count?: number;
};

export function ProductGridSkeleton(props: ProductGridSkeletonProps) {
  const slots = () =>
    Array.from({ length: props.count ?? 8 }, (_, index) => index);

  return (
    <section id={style.productSkeleton} aria-busy="true" aria-live="polite">
      <p id={style.skeletonLabel}>{props.label}</p>
      <div id={style.skeletonGrid}>
        <For each={slots()} keyed={false}>
          {() => (
            <div id={style.skeletonCard}>
              <span class={style.skeletonMedia} aria-hidden="true" />
              <span
                class={{ [style.skeletonBar]: true, [style.skeletonBarShort]: true }}
                aria-hidden="true"
              />
              <span class={style.skeletonBarName} aria-hidden="true" />
              <span
                class={{ [style.skeletonBar]: true, [style.skeletonBarShort]: true }}
                aria-hidden="true"
              />
              <span class={style.skeletonPill} aria-hidden="true" />
            </div>
          )}
        </For>
      </div>
    </section>
  );
}
