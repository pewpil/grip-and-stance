import { Show } from "solid-js";
import { formatPeso } from "../../lib/shop/money";
import type { Product } from "../../lib/shop/types";
import style from "../../styles/components/shop/ShopProductCard.module.css";

export type ShopProductCardProps = {
  product: Product;
  categoryName: string;
  onAdd: (productId: string) => void;
};

export function ShopProductCard(props: ShopProductCardProps) {
  const soldOut = () => props.product.stock < 1;
  const lowStock = () =>
    props.product.stock > 0 && props.product.stock <= 6;

  const stockLabel = () =>
    soldOut()
      ? "Out of stock"
      : lowStock()
        ? `Low stock · ${props.product.stock}`
        : `In stock · ${props.product.stock}`;

  const addToBag = () => props.onAdd(props.product.id);

  return (
    <article
      id={style.productCard}
      class={{ [style.productCardSoldOut]: soldOut() }}
    >
      <figure id={style.productMedia}>
        <Show
          when={props.product.garment}
          fallback={
            <span id={style.mediaLabel}>
              <span id={style.mediaName}>{props.product.name} · </span>
              Media slot
            </span>
          }
        >
          {(garment) => (
            <img
              src={garment()}
              alt={props.product.name}
              width="216"
              height="300"
              loading="lazy"
            />
          )}
        </Show>
        <Show when={props.product.isNew === true}>
          <span class={style.badgeNew}>New</span>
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
      <p id={style.productCategory}>{props.categoryName}</p>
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
        disabled={soldOut()}
        onClick={addToBag}
      >
        Add to bag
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
