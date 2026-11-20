import { PAYMENT_METHOD_LABELS } from "../../lib/shop/contract";
import type { AdminOrderSummary } from "../../lib/shop/contract";
import { formatAdminDate, orderStatusTone } from "../../lib/admin/format";
import { formatPeso } from "../../lib/shop/format";
import { StatusBadge } from "../shop/StatusBadge";
import style from "../../styles/components/admin/AdminOrderRow.module.css";
import type { JSX } from "@solidjs/web";

export type AdminOrderRowProps = {
  order: AdminOrderSummary;
};

export function AdminOrderRow(props: AdminOrderRowProps): JSX.Element {
  return (
    <tr id={style.orderRow}>
      <td>
        <p id={style.orderNumber}>{props.order.orderNumber}</p>
        <p id={style.orderDate}>{formatAdminDate(props.order.createdAt)}</p>
      </td>
      <td>
        <p id={style.customerName}>{props.order.customerName}</p>
        <p id={style.customerEmail}>{props.order.email}</p>
      </td>
      <td data-align="right">{formatPeso(props.order.totalCents)}</td>
      <td id={style.orderPayment}>
        {PAYMENT_METHOD_LABELS[props.order.paymentMethod]}
      </td>
      <td>
        <StatusBadge
          label={props.order.status}
          tone={orderStatusTone(props.order.status)}
        />
      </td>
      <td id={style.orderActionsCell}>
        <a
          id={style.viewAction}
          href={`/admin/orders/${props.order.id}`}
          aria-label={`View order ${props.order.orderNumber}`}
        >
          View details
        </a>
      </td>
    </tr>
  );
}
