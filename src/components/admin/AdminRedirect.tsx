import { onSettled } from "solid-js";
import { useNavigate } from "@solidjs/router";
import type { Navigator } from "@solidjs/router";
import style from "../../styles/components/admin/AdminRedirect.module.css";
import type { JSX } from "@solidjs/web";

export type AdminRedirectProps = {
  to: string;
  title: string;
  body: string;
  label: string;
};

/**
 * A client-side redirect that still renders a usable link when JavaScript is
 * unavailable. Mounted only when the server has already established that a
 * redirect is needed.
 */
export function AdminRedirect(props: AdminRedirectProps): JSX.Element {
  const navigate: Navigator = useNavigate();

  onSettled(() => {
    if (typeof window === "undefined") return;
    navigate(props.to, { replace: true });
  });

  return (
    <section id={style.adminRedirect} role="status" aria-live="polite">
      <p id={style.redirectEyebrow}>Admin</p>
      <h1 id={style.redirectTitle}>{props.title}</h1>
      <p id={style.redirectBody}>{props.body}</p>
      <a id={style.redirectLink} href={props.to}>
        {props.label}
        <span aria-hidden="true"> →</span>
      </a>
    </section>
  );
}
