import { Show } from "solid-js";
import { formatPeso } from "../../lib/shop/money";
import type { CartLineView } from "../../lib/shop/types";
import style from "../../styles/components/shop/CartLine.module.css";
import { QuantityStepper } from "./QuantityStepper";

export type CartLineProps = {
  line: CartLineView;
  categoryName: string;
  onQuantity: (productId: string, quantity: number) => void;
  onRemove: (productId: string) => void;
};

export function CartLine(props: CartLineProps) {
  const changeQuantity = (next: number) =>
    props.onQuantity(props.line.productId, next);

  const remove = () => props.onRemove(props.line.productId);

  return (
    <article id={style.cartLine}>
      <figure id={style.lineMedia}>
        <Show
          when={props.line.product.garment}
          fallback={
            <span id={style.lineMediaLabel}>{props.line.product.name}</span>
          }
        >
          {(garment) => (
            <img
              src={garment()}
              alt={props.line.product.name}
              width="96"
              height="120"
              loading="lazy"
            />
          )}
        </Show>
      </figure>

      <div id={style.lineInfo}>
        <span id={style.lineBrand}>Grip &amp; Stance</span>
        <h3>
          <a href={`/shop/${props.line.product.slug}`}>
            {props.line.product.name}
          </a>
        </h3>
        <p id={style.lineMeta}>
          {props.categoryName} · {props.line.product.variant}
        </p>
        <data id={style.lineUnit} value={formatPeso(props.line.unitPriceCents)}>
          {formatPeso(props.line.unitPriceCents)} each
        </data>
        <div id={style.lineStepper}>
          <QuantityStepper
            value={props.line.quantity}
            max={props.line.product.stock}
            onChange={changeQuantity}
            label={`Quantity for ${props.line.product.name}`}
          />
        </div>
      </div>

      <div id={style.lineEnd}>
        <data
          id={style.lineTotal}
          value={formatPeso(props.line.lineTotalCents)}
        >
          {formatPeso(props.line.lineTotalCents)}
        </data>
        <button id={style.removeButton} type="button" onClick={remove}>
          Remove
        </button>
      </div>
    </article>
  );
}
