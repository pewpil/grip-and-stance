import { Show } from "solid-js";
import type { Product } from "../../data/landing";
import style from "../../styles/components/landing/ProductCard.module.css";

export type ProductCardProps = {
  product: Product;
};

export function ProductCard(props: ProductCardProps) {
  const soldOut = () => props.product.state === "sold-out";

  return (
    <article
      id={style.productCard}
      class={{ [style.productCardSoldOut]: soldOut() }}
    >
      <figure>
        <Show
          when={props.product.garment}
          fallback={
            <span id={style.productMediaLabel}>
              <span id={style.productMediaName}>Court Low · </span>Media slot
            </span>
          }
        >
          <img
            src={props.product.garment}
            alt={props.product.imageAlt}
            width="216"
            height="300"
            loading="lazy"
          />
        </Show>
        <Show when={props.product.state === "new"}>
          <span class={style.badgeNew}>New</span>
        </Show>
        <Show when={soldOut()}>
          <span class={style.badgeSoldOut}>Sold out</span>
        </Show>
      </figure>
      <span>Grip &amp; Stance</span>
      <h3>
        <a href={props.product.href}>{props.product.name}</a>
      </h3>
      <p>{props.product.category}</p>
      <data value={props.product.price}>{props.product.price}</data>
      <Show
        when={soldOut()}
        fallback={
          <a
            href={props.product.href}
            aria-label={`Choose size for ${props.product.name}`}
          >
            Choose size
          </a>
        }
      >
        <button type="button" disabled>
          Sold out
        </button>
      </Show>
    </article>
  );
}
