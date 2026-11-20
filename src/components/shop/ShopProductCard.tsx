import type { JSX } from "@solidjs/web";
import { Show } from "solid-js";
import { formatPeso } from "../../lib/shop/format";
import { resolveProductImage } from "../../lib/shop/imagery";
import type { ProductView } from "../../lib/shop/contract";
import style from "../../styles/components/shop/ShopProductCard.module.css";

export type ShopProductCardProps = {
  product: ProductView;
  onAdd: (productId: string) => void;
  pending?: boolean;
  /** Disable every add control while another add is in flight. */
  addDisabled?: boolean;
};

export function ShopProductCard(props: ShopProductCardProps): JSX.Element {
  const imageSrc: () => string | undefined = () => resolveProductImage(props.product.image);
  const soldOut: () => boolean = () => !props.product.available;
  const lowStock: () => boolean = () =>
    props.product.stock > 0 && props.product.stock <= 6;

  const stockLabel: () => string = () =>
    soldOut()
      ? "Out of stock"
      : lowStock()
        ? `Low stock · ${props.product.stock}`
        : `In stock · ${props.product.stock}`;

  const addToBag: () => void = () => props.onAdd(props.product.id);

  return (
    <article
      id={style.productCard}
      class={{ [style.productCardSoldOut]: soldOut() }}
    >
      <figure id={style.productMedia}>
        <Show
          when={imageSrc()}
          fallback={
            <span id={style.mediaLabel}>
              <span id={style.mediaName}>{props.product.name} · </span>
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
          <span class={style.badgeSoldOut}>Out of stock</span>
        </Show>
      </figure>

      <span id={style.productBrand}>Grip &amp; Stance</span>
      <h3>
        <a
          href={`/shop/${props.product.slug}`}
          aria-label={`View ${props.product.name}`}
        >
          {props.product.name}
        </a>
      </h3>
      <p id={style.productCategory}>{props.product.category.name}</p>
      <data id={style.productPrice} value={formatPeso(props.product.priceCents)}>
        {formatPeso(props.product.priceCents)}
      </data>
      <p
        id={style.productStock}
        class={{ [style.stockLow]: lowStock() }}
      >
        {stockLabel()}
      </p>

      <button
        id={style.addButton}
        type="button"
        disabled={soldOut() || props.pending === true || props.addDisabled === true}
        aria-busy={props.pending === true ? "true" : undefined}
        onClick={addToBag}
      >
        {props.pending === true ? "Adding…" : "Add to bag"}
      </button>

      <a
        id={style.viewLink}
        href={`/shop/${props.product.slug}`}
        aria-label={`View details for ${props.product.name}`}
      >
        View details <span aria-hidden="true">→</span>
      </a>
    </article>
  );
}
