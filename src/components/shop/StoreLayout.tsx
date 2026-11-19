import type { ParentProps } from "solid-js";
import { Footer } from "../landing/Footer";
import { Header } from "../landing/Header";
import { useShop } from "../../lib/shop/store";
import style from "../../styles/components/shop/StoreLayout.module.css";

export function StoreLayout(props: ParentProps) {
  const shop = useShop();

  return (
    <div id={style.storeLayout}>
      <a id={style.skipLink} href={`#${style.storeMain}`} target="_self">
        Skip to content
      </a>
      <noscript>
        <p id={style.noscriptNotice}>
          This demo store needs JavaScript to keep your bag and place orders.
        </p>
      </noscript>
      <Header bagCount={shop.cartPieceCount()} />
      <main id={style.storeMain} tabindex="-1">
        {props.children}
      </main>
      <Footer />
    </div>
  );
}
