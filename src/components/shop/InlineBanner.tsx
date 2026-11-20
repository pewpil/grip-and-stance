import type { JSX } from "@solidjs/web";
import { Show } from "solid-js";
import style from "../../styles/components/shop/InlineBanner.module.css";

export type InlineBannerTone = "info" | "warning" | "critical";

export type InlineBannerAction = {
  label: string;
  href?: string;
  onClick?: () => void;
  disabled?: boolean;
};

export type InlineBannerProps = {
  tone: InlineBannerTone;
  title: string;
  message: string;
  action?: InlineBannerAction;
};

export function InlineBanner(props: InlineBannerProps): JSX.Element {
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
          <Show
            when={action().onClick !== undefined}
            fallback={
              <a
                id={style.bannerAction}
                href={action().href ?? "/shop"}
              >
                {action().label}
                <span aria-hidden="true"> →</span>
              </a>
            }
          >
            <button
              id={style.bannerAction}
              type="button"
              disabled={action().disabled === true}
              onClick={() => action().onClick?.()}
            >
              {action().label}
              <span aria-hidden="true"> →</span>
            </button>
          </Show>
        )}
      </Show>
    </div>
  );
}
