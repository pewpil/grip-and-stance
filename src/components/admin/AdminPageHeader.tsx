import { Show } from "solid-js";
import type { ParentProps } from "solid-js";
import style from "../../styles/components/admin/AdminPageHeader.module.css";
import type { JSX } from "@solidjs/web";

export type AdminPageHeaderProps = ParentProps & {
  eyebrow: string;
  title: string;
  meta?: string;
};

export function AdminPageHeader(props: AdminPageHeaderProps): JSX.Element {
  return (
    <header id={style.adminPageHeader}>
      <div id={style.pageHeading}>
        <p id={style.pageEyebrow}>{props.eyebrow}</p>
        <h1 id={style.pageTitle}>{props.title}</h1>
        <Show when={props.meta}>
          <p id={style.pageMeta}>{props.meta}</p>
        </Show>
      </div>
      <div id={style.pageActions}>{props.children}</div>
    </header>
  );
}
