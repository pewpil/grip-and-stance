import type { JSX } from "@solidjs/web";
import { Show } from "solid-js";
import bagIcon from "../../assets/icons/icon-bag.svg";
import checkIcon from "../../assets/icons/icon-check.svg";
import searchIcon from "../../assets/icons/icon-search.svg";
import style from "../../styles/components/shop/EmptyState.module.css";

export type EmptyStateProps = {
  title: string;
  body: string;
  actionLabel: string;
  actionHref?: string;
  onAction?: () => void;
  icon?: "bag" | "search" | "check";
};

export function EmptyState(props: EmptyStateProps): JSX.Element {
  const iconSrc: () => string = () =>
    props.icon === "search"
      ? searchIcon
      : props.icon === "check"
        ? checkIcon
        : bagIcon;

  const runAction: () => void | undefined = () => props.onAction?.();

  return (
    <section id={style.emptyState}>
      <span id={style.emptyIcon} aria-hidden="true">
        <img src={iconSrc()} alt="" width="32" height="32" />
      </span>
      <h2 id={style.emptyTitle}>{props.title}</h2>
      <p id={style.emptyBody}>{props.body}</p>
      <Show when={props.actionLabel}>
        {(label) => (
          <Show
            when={props.onAction}
            fallback={
              <a
                id={style.emptyAction}
                href={props.actionHref ?? "/shop"}
              >
                {label()}
              </a>
            }
          >
            <button id={style.emptyAction} type="button" onClick={runAction}>
              {label()}
            </button>
          </Show>
        )}
      </Show>
    </section>
  );
}
