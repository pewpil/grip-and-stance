import { Show } from "solid-js";
import { formatPeso } from "../../lib/shop/format";
import { resolveProductImage } from "../../lib/shop/imagery";
import { productStatus } from "../../lib/admin/format";
import type { ProductStatusLabel, StatusTone } from "../../lib/admin/format";
import { StatusBadge } from "../shop/StatusBadge";
import style from "../../styles/components/admin/AdminProductRow.module.css";
import type { AdminProductView } from "../../lib/shop/contract";
import type { JSX } from "@solidjs/web";

export type AdminProductRowProps = {
  product: AdminProductView;
};

export function AdminProductRow(props: AdminProductRowProps): JSX.Element {
  const status: () => { label: ProductStatusLabel; tone: StatusTone; } = () => productStatus(props.product);
  const image: () => string | undefined = () => resolveProductImage(props.product.image);

  return (
    <tr id={style.productRow}>
      <td id={style.productMediaCell}>
        <Show
          when={image()}
          fallback={
            <span id={style.mediaFallback} aria-hidden="true">
              GS
            </span>
          }
        >
          {(src) => (
            <img
              id={style.productMedia}
              src={src()}
              alt=""
              width="48"
              height="60"
            />
          )}
        </Show>
      </td>
      <td>
        <p id={style.productName}>{props.product.name}</p>
        <p id={style.productSku}>{props.product.sku}</p>
      </td>
      <td id={style.productCategory}>{props.product.category.name}</td>
      <td data-align="right">{formatPeso(props.product.priceCents)}</td>
      <td data-align="right">{props.product.stock}</td>
      <td>
        <StatusBadge label={status().label} tone={status().tone} />
      </td>
      <td id={style.productActionsCell}>
        <div id={style.productActions}>
          <a
            id={style.rowAction}
            href={`/admin/products/${props.product.id}`}
            aria-label={`Edit ${props.product.name}`}
          >
            Edit
          </a>
        </div>
      </td>
    </tr>
  );
}
