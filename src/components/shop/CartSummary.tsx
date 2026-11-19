import { Show } from "solid-js";
import { formatPeso } from "../../lib/shop/money";
import style from "../../styles/components/shop/CartSummary.module.css";

export type CartSummaryProps = {
  lineCount: number;
  pieceCount: number;
  subtotalCents: number;
  totalCents: number;
  checkoutDisabled: boolean;
};

export function CartSummary(props: CartSummaryProps) {
  const itemLabel = () => (props.lineCount === 1 ? "item" : "items");
  const pieceLabel = () => (props.pieceCount === 1 ? "piece" : "pieces");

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
    </aside>
  );
}
