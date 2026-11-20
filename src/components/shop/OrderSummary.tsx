import type { JSX } from "@solidjs/web";
import { For, Show } from "solid-js";
import { formatPeso } from "../../lib/shop/format";
import type { CartLineView } from "../../lib/shop/contract";
import style from "../../styles/components/shop/OrderSummary.module.css";

export type OrderSummaryProps = {
  lines: readonly CartLineView[];
  lineCount: number;
  pieceCount: number;
  subtotalCents: number;
  totalCents: number;
  submitting: boolean;
  disabled: boolean;
  /** When present, Review bag becomes the primary action instead of Place order. */
  reviewHref?: string;
};

export function OrderSummary(props: OrderSummaryProps): JSX.Element {
  const itemLabel: () => "item" | "items" = () => (props.lineCount === 1 ? "item" : "items");
  const pieceLabel: () => "piece" | "pieces" = () => (props.pieceCount === 1 ? "piece" : "pieces");
  const disabled: () => boolean = () => props.disabled || props.submitting;

  return (
    <aside id={style.orderSummary} aria-labelledby={style.orderSummaryTitle}>
      <h2 id={style.orderSummaryTitle}>Order summary</h2>
      <p id={style.orderSummaryCount}>
        {props.lineCount} {itemLabel()} · {props.pieceCount} {pieceLabel()}
      </p>

      <ul id={style.orderItems}>
        <For each={props.lines} keyed={(line) => line.productId}>
          {(line) => (
            <li>
              <span id={style.orderItemName}>{line().name}</span>
              <span id={style.orderItemMeta}>
                × {line().quantity} · {formatPeso(line().unitPriceCents)}
              </span>
              <data
                id={style.orderItemTotal}
                value={formatPeso(line().lineTotalCents)}
              >
                {formatPeso(line().lineTotalCents)}
              </data>
            </li>
          )}
        </For>
      </ul>

      <dl id={style.orderTotals}>
        <div>
          <dt>Subtotal</dt>
          <dd>
            <data value={formatPeso(props.subtotalCents)}>
              {formatPeso(props.subtotalCents)}
            </data>
          </dd>
        </div>
        <div id={style.orderTotal}>
          <dt>Total</dt>
          <dd>
            <data value={formatPeso(props.totalCents)}>
              {formatPeso(props.totalCents)}
            </data>
          </dd>
        </div>
      </dl>

      <p id={style.orderNote}>No shipping fee, tax or service charge.</p>

      <Show
        when={props.reviewHref}
        fallback={
          <button
            id={style.placeOrder}
            type="submit"
            disabled={disabled()}
            aria-busy={props.submitting ? "true" : undefined}
          >
            <Show when={props.submitting}>
              <span id={style.orderSpinner} aria-hidden="true" />
            </Show>
            {props.submitting
              ? "Placing order…"
              : `Place order · ${formatPeso(props.totalCents)}`}
          </button>
        }
      >
        {(href) => (
          <a id={style.placeOrder} href={href()}>
            Review bag
          </a>
        )}
      </Show>
    </aside>
  );
}
