import { Show } from "solid-js";
import type { ParentProps } from "solid-js";
import { useLocation } from "@solidjs/router";
import { AdminShell } from "../../components/admin/AdminShell";
import style from "../../styles/pages/(gui)/admin.module.css";

export default function AdminLayout(props: ParentProps) {
  const location = useLocation();
  const isLogin = () => location.pathname === "/admin/login";

  return (
    <Show
      when={isLogin()}
      fallback={<AdminShell>{props.children}</AdminShell>}
    >
      <div id={style.adminLoginRoute}>{props.children}</div>
    </Show>
  );
}
