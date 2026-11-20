import type { JSX } from "@solidjs/web";
import { Show } from "solid-js";
import { formatPeso } from "../../lib/shop/format";
import style from "../../styles/components/shop/CartSummary.module.css";

export type CartSummaryProps = {
  lineCount: number;
  pieceCount: number;
  subtotalCents: number;
  totalCents: number;
  checkoutDisabled: boolean;
  onClear?: () => void;
  clearing?: boolean;
  clearDisabled?: boolean;
};

export function CartSummary(props: CartSummaryProps): JSX.Element {
  const itemLabel: () => "item" | "items" = () => (props.lineCount === 1 ? "item" : "items");
  const pieceLabel: () => "piece" | "pieces" = () => (props.pieceCount === 1 ? "piece" : "pieces");

  return (
    <aside id={style.cartSummary} aria-labelledby={style.summaryTitle}>
      <h2 id={style.summaryTitle}>Bag summary</h2>
      <p id={style.summaryCount}>
        {props.lineCount} {itemLabel()} · {props.pieceCount} {pieceLabel()}
      </p>

      <dl id={style.summaryRows}>
        <div>
          <dt>Subtotal</dt>
          <dd>
            <data value={formatPeso(props.subtotalCents)}>
              {formatPeso(props.subtotalCents)}
            </data>
          </dd>
        </div>
        <div id={style.summaryTotal}>
          <dt>Total</dt>
          <dd>
            <data value={formatPeso(props.totalCents)}>
              {formatPeso(props.totalCents)}
            </data>
          </dd>
        </div>
      </dl>

      <p id={style.summaryNote}>
        No shipping fee, tax or service charge.
      </p>

      <Show
        when={!props.checkoutDisabled}
        fallback={
          <button id={style.checkoutAction} type="button" disabled>
            Checkout
          </button>
        }
      >
        <a id={style.checkoutAction} href="/checkout">
          Checkout
        </a>
      </Show>

      <Show when={props.onClear !== undefined}>
        <button
          id={style.clearAction}
          type="button"
          disabled={props.clearing === true || props.clearDisabled === true}
          onClick={() => props.onClear?.()}
        >
          {props.clearing === true ? "Clearing…" : "Clear bag"}
        </button>
      </Show>
    </aside>
  );
}
