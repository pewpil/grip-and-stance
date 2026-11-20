import type { ParentProps } from "solid-js";
import type { JSX } from "@solidjs/web";
import style from "../../styles/pages/(gui)/shop.module.css";

/**
 * Nested-route layout. `shop.tsx` pairs with the `shop/` directory, so it
 * wraps both `/shop` (shop/index.tsx) and `/shop/[slug]`.
 */
export default function ShopLayout(props: ParentProps): JSX.Element {
  return <div id={style.shopRoute}>{props.children}</div>;
}
