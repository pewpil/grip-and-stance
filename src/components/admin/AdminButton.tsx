import { Show } from "solid-js";
import style from "../../styles/components/admin/AdminButton.module.css";
import type { JSX } from "@solidjs/web";

export type AdminButtonVariant = "primary" | "secondary" | "destructive" | "quiet";

export type AdminButtonProps = {
  children: JSX.Element;
  variant?: AdminButtonVariant;
  href?: string;
  type?: "button" | "submit";
  disabled?: boolean;
  pending?: boolean;
  onClick?: () => void;
  ariaLabel?: string;
  ariaExpanded?: "true" | "false";
};

function variantClass(variant: AdminButtonVariant | undefined): string | undefined {
  if (variant === "secondary") return style.adminButtonSecondary;
  if (variant === "destructive") return style.adminButtonDestructive;
  if (variant === "quiet") return style.adminButtonQuiet;
  return style.adminButtonPrimary;
}

export function AdminButton(props: AdminButtonProps): JSX.Element {
  const classes: () => Record<string, boolean> = () => ({
    [style.adminButton]: true,
    [variantClass(props.variant) ?? style.adminButtonPrimary]: true,
  });

  return (
    <Show
      when={props.href}
      fallback={
        <button
          id={style.adminButton}
          type={props.type ?? "button"}
          class={classes()}
          disabled={props.disabled === true || props.pending === true}
          aria-busy={props.pending === true ? "true" : undefined}
          aria-label={props.ariaLabel}
          aria-expanded={props.ariaExpanded}
          onClick={() => props.onClick?.()}
        >
          <Show when={props.pending}>
            <span id={style.buttonSpinner} aria-hidden="true" />
          </Show>
          <span id={style.buttonLabel}>{props.children}</span>
        </button>
      }
    >
      {(href) => (
        <a
          id={style.adminButton}
          href={href()}
          class={classes()}
          aria-label={props.ariaLabel}
          onClick={() => props.onClick?.()}
        >
          <span id={style.buttonLabel}>{props.children}</span>
        </a>
      )}
    </Show>
  );
}
