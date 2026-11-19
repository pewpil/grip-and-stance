import { Show } from "solid-js";
import style from "../../styles/components/shop/InlineBanner.module.css";

export type InlineBannerTone = "info" | "warning" | "critical";

export type InlineBannerProps = {
  tone: InlineBannerTone;
  title: string;
  message: string;
  action?: {
    label: string;
    href: string;
  };
};

export function InlineBanner(props: InlineBannerProps) {
  return (
    <div
      id={style.inlineBanner}
      role={props.tone === "critical" ? "alert" : "status"}
      class={{
        [style.inlineBannerInfo]: props.tone === "info",
        [style.inlineBannerWarning]: props.tone === "warning",
        [style.inlineBannerCritical]: props.tone === "critical",
      }}
    >
      <p id={style.bannerTitle}>{props.title}</p>
      <p id={style.bannerMessage}>{props.message}</p>
      <Show when={props.action}>
        {(action) => (
          <a id={style.bannerAction} href={action().href}>
            {action().label}
            <span aria-hidden="true"> →</span>
          </a>
        )}
      </Show>
    </div>
  );
}
