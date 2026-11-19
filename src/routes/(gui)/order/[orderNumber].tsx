import { createMemo, For, Show } from "solid-js";
import { useParams } from "@solidjs/router";
import checkIcon from "../../../assets/icons/icon-check.svg";
import { EmptyState } from "../../../components/shop/EmptyState";
import { LoadingState } from "../../../components/shop/LoadingState";
import {
  StatusBadge,
  type StatusBadgeTone,
} from "../../../components/shop/StatusBadge";
import { StoreLayout } from "../../../components/shop/StoreLayout";
import { formatPeso } from "../../../lib/shop/money";
import { useShop } from "../../../lib/shop/store";
import type { OrderStatus, PaymentMethod } from "../../../lib/shop/types";
import style from "../../../styles/pages/(gui)/order/[orderNumber].module.css";

const paymentLabels: Record<PaymentMethod, string> = {
  cod: "Cash on delivery",
  ewallet: "E-wallet",
  "bank-transfer": "Bank transfer",
};

function statusTone(status: OrderStatus): StatusBadgeTone {
  if (status === "Completed") return "success";
  if (status === "Cancelled") return "critical";
  if (status === "Pending") return "warning";
  return "neutral";
}

function firstName(fullName: string): string {
  return fullName.trim().split(/\s+/)[0] ?? fullName;
}

export default function OrderPage() {
  const shop = useShop();
  const params = useParams();

  const order = createMemo(() => shop.getOrder(params.orderNumber ?? ""));

  return (
    <StoreLayout>
      <div id={style.orderPage}>
        <Show
          when={shop.hydrated()}
          fallback={<LoadingState label="Checking your order" />}
        >
          <Show
            when={order()}
            fallback={
              <EmptyState
                icon="search"
                title="Order not found"
                body="We could not find an order with that number. Check the link from your confirmation, or start a new order."
                actionLabel="Continue shopping"
                actionHref="/shop"
              />
            }
          >
          {(current) => (
            <article id={style.confirmationPanel}>
              <span id={style.successIcon} aria-hidden="true">
                <img src={checkIcon} alt="" width="32" height="32" />
              </span>

              <h1>Order placed</h1>
              <p id={style.orderNumber}>{current().orderNumber}</p>
              <div id={style.orderStatus}>
                <StatusBadge
                  label={current().status}
                  tone={statusTone(current().status)}
                />
              </div>

              <p id={style.orderLead}>
                Thanks, {firstName(current().customer.name)}. We saved your order
                and sent a copy to {current().customer.email}.
              </p>

              <ul id={style.orderItems}>
                <For each={current().items}>
                  {(item) => (
                    <li>
                      <span id={style.itemName}>{item.name}</span>
                      <span id={style.itemMeta}>
                        × {item.quantity} · {formatPeso(item.unitPriceCents)}
                      </span>
                      <data
                        id={style.itemTotal}
                        value={formatPeso(item.lineTotalCents)}
                      >
                        {formatPeso(item.lineTotalCents)}
                      </data>
                    </li>
                  )}
                </For>
              </ul>

              <dl id={style.orderTotals}>
                <div>
                  <dt>Subtotal</dt>
                  <dd>
                    <data value={formatPeso(current().subtotalCents)}>
                      {formatPeso(current().subtotalCents)}
                    </data>
                  </dd>
                </div>
                <div id={style.orderTotal}>
                  <dt>Total</dt>
                  <dd>
                    <data value={formatPeso(current().totalCents)}>
                      {formatPeso(current().totalCents)}
                    </data>
                  </dd>
                </div>
              </dl>

              <dl id={style.orderDetails}>
                <div>
                  <dt>Deliver to</dt>
                  <dd>
                    {current().customer.name} · {current().customer.address}
                  </dd>
                </div>
                <div>
                  <dt>Contact</dt>
                  <dd>
                    {current().customer.contact} · {current().customer.email}
                  </dd>
                </div>
                <div>
                  <dt>Payment</dt>
                  <dd>
                    {paymentLabels[current().paymentMethod]} · no charge taken
                  </dd>
                </div>
              </dl>

              <a id={style.continueButton} href="/shop">
                Continue shopping
              </a>
            </article>
          )}
          </Show>
        </Show>
      </div>
    </StoreLayout>
  );
}
