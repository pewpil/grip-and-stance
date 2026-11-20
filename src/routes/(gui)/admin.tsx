import { Show } from "solid-js";
import type { ParentProps } from "solid-js";
import { useLocation } from "@solidjs/router";
import type { Location } from "@solidjs/router";
import { AdminShell } from "../../components/admin/AdminShell";
import style from "../../styles/pages/(gui)/admin.module.css";
import type { JSX } from "@solidjs/web";

export default function AdminLayout(props: ParentProps): JSX.Element {
  const location: Location<unknown> = useLocation<unknown>();
  const isLogin: () => boolean = () => location.pathname === "/admin/login";

  return (
    <Show
      when={isLogin()}
      fallback={<AdminShell>{props.children}</AdminShell>}
    >
      <div id={style.adminLoginRoute}>{props.children}</div>
    </Show>
  );
}
