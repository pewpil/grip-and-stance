import { formatPeso } from "../../lib/shop/format";
import style from "../../styles/components/admin/AdminCustomerRow.module.css";
import type { AdminCustomerView } from "../../lib/shop/contract";
import type { JSX } from "@solidjs/web";

export type AdminCustomerRowProps = {
  customer: AdminCustomerView;
};

export function AdminCustomerRow(props: AdminCustomerRowProps): JSX.Element {
  return (
    <tr id={style.customerRow}>
      <td>
        <p id={style.customerName}>{props.customer.name}</p>
        <p id={style.customerEmail}>{props.customer.emailNormalized}</p>
      </td>
      <td id={style.customerContact}>{props.customer.contact}</td>
      <td data-align="right">{props.customer.orderCount}</td>
      <td data-align="right">
        {formatPeso(props.customer.completedTotalCents)}
      </td>
    </tr>
  );
}
