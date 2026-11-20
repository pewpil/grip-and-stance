import type { JSX } from "@solidjs/web";
import type { ParentProps } from "solid-js";
import { Footer } from "../landing/Footer";
import { Header } from "../landing/Header";
import style from "../../styles/components/shop/StoreLayout.module.css";

export type StoreLayoutProps = ParentProps & {
  /** Pieces in the bag from the server `CartView`. Omit on pages without a bag count. */
  bagCount?: number;
};

export function StoreLayout(props: StoreLayoutProps): JSX.Element {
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
      <Header bagCount={props.bagCount} />
      <main id={style.storeMain} tabindex="-1">
        {props.children}
      </main>
      <Footer />
    </div>
  );
}
