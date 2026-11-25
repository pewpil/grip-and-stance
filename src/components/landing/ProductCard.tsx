import type { JSX } from "@solidjs/web";
import { Show } from "solid-js";
import type { ProductView } from "../../lib/shop/contract";
import { formatPeso } from "../../lib/shop/format";
import { resolveProductImage } from "../../lib/shop/imagery";
import style from "../../styles/components/landing/ProductCard.module.css";

export type ProductCardProps = {
  product: ProductView;
};

export function ProductCard(props: ProductCardProps): JSX.Element {
  const soldOut: () => boolean = () => !props.product.available;
  const longName: () => boolean = () => props.product.name.length > 15;
  const imageSrc: () => string | undefined = () => resolveProductImage(props.product.image);
  const href: () => string = () => `/shop/${props.product.slug}`;

  return (
    <article
      id={style.productCard}
      class={{ [style.productCardSoldOut]: soldOut() }}
    >
      <figure>
        <Show
          when={imageSrc()}
          fallback={
            <span id={style.productMediaLabel}>
              <span id={style.productMediaName}>{props.product.name} · </span>
              Media slot
            </span>
          }
        >
          {(src) => (
            <img
              src={src()}
              alt={props.product.name}
              width="216"
              height="300"
              loading="lazy"
            />
          )}
        </Show>
        <Show when={soldOut()}>
          <span class={style.badgeSoldOut}>Sold out</span>
        </Show>
      </figure>
      <span>Grip &amp; Stance</span>
      <h3 class={{ [style.productNameLong]: longName() }}>
        <a href={href()}>{props.product.name}</a>
      </h3>
      <p>{props.product.category.name}</p>
      <data value={formatPeso(props.product.priceCents)}>
        {formatPeso(props.product.priceCents)}
      </data>
      <Show
        when={soldOut()}
        fallback={
          <a href={href()} aria-label={`Choose size for ${props.product.name}`}>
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
