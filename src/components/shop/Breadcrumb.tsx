import type { JSX } from "@solidjs/web";
import { For, Show } from "solid-js";
import style from "../../styles/components/shop/Breadcrumb.module.css";

export type BreadcrumbItem = {
  label: string;
  href?: string;
};

export type BreadcrumbProps = {
  items: readonly BreadcrumbItem[];
};

export function Breadcrumb(props: BreadcrumbProps): JSX.Element {
  return (
    <nav id={style.breadcrumb} aria-label="Breadcrumb">
      <ol>
        <For each={props.items}>
          {(item) => (
            <li>
              <Show
                when={item.href}
                fallback={<span aria-current="page">{item.label}</span>}
              >
                {(href) => <a href={href()}>{item.label}</a>}
              </Show>
            </li>
          )}
        </For>
      </ol>
    </nav>
  );
}
