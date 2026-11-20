import type { JSX } from "@solidjs/web";
import { Show } from "solid-js";
import { formatPeso } from "../../lib/shop/format";
import { resolveProductImage } from "../../lib/shop/imagery";
import type { CartLineView } from "../../lib/shop/contract";
import style from "../../styles/components/shop/CartLine.module.css";
import { QuantityStepper } from "./QuantityStepper";

export type CartLineProps = {
  line: CartLineView;
  onQuantity: (productId: string, quantity: number) => void;
  onRemove: (productId: string) => void;
  disabled?: boolean;
};

export function CartLine(props: CartLineProps): JSX.Element {
  const imageSrc: () => string | undefined = () => resolveProductImage(props.line.image);
  const unavailable: () => boolean = () => !props.line.active || props.line.stock < 1;

  const changeQuantity: (next: number) => void = (next: number) =>
    props.onQuantity(props.line.productId, next);

  const remove: () => void = () => props.onRemove(props.line.productId);

  return (
    <article id={style.cartLine}>
      <figure id={style.lineMedia}>
        <Show
          when={imageSrc()}
          fallback={
            <span id={style.lineMediaLabel}>{props.line.name}</span>
          }
        >
          {(src) => (
            <img
              src={src()}
              alt={props.line.name}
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
          <a href={`/shop/${props.line.slug}`}>{props.line.name}</a>
        </h3>
        <p id={style.lineMeta}>
          {props.line.categoryName} · {props.line.variant}
          {unavailable() ? " · Unavailable" : ""}
        </p>
        <data id={style.lineUnit} value={formatPeso(props.line.unitPriceCents)}>
          {formatPeso(props.line.unitPriceCents)} each
        </data>
        <div id={style.lineStepper}>
          <QuantityStepper
            value={props.line.quantity}
            max={Math.max(1, props.line.stock)}
            onChange={changeQuantity}
            label={`Quantity for ${props.line.name}`}
            disabled={props.disabled === true || unavailable()}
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
        <button
          id={style.removeButton}
          type="button"
          disabled={props.disabled === true}
          onClick={remove}
        >
          Remove
        </button>
      </div>
    </article>
  );
}
