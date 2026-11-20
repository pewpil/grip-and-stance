import { createEffect, Show } from "solid-js";
import style from "../../styles/components/admin/Toast.module.css";
import type { JSX } from "@solidjs/web";

export type ToastTone = "success" | "error" | "info";

/** The value an admin page keeps in its toast signal. */
export type ToastMessage = {
  message: string;
  tone: ToastTone;
};

export type ToastProps = {
  message: string;
  tone?: ToastTone;
  actionLabel?: string;
  onAction?: () => void;
  onDismiss: () => void;
};

export function Toast(props: ToastProps): JSX.Element {
  createEffect<string>(
    () => props.message,
    (message) => {
      if (message.length === 0) return;
      const timer: ReturnType<typeof setTimeout> = setTimeout(
        () => props.onDismiss(),
        5000,
      );
      return () => clearTimeout(timer);
    },
  );

  return (
    <Show when={props.message}>
      {(message) => (
        <div
          id={style.toast}
          class={{ [style.toastError]: props.tone === "error" }}
          role={props.tone === "error" ? "alert" : "status"}
          aria-live={props.tone === "error" ? "assertive" : "polite"}
        >
          <span id={style.toastIcon} aria-hidden="true">
            {props.tone === "error" ? "!" : "✓"}
          </span>
          <p id={style.toastMessage}>{message()}</p>
          <Show when={props.actionLabel}>
            {(label) => (
              <button
                id={style.toastAction}
                type="button"
                onClick={() => props.onAction?.()}
              >
                {label()}
              </button>
            )}
          </Show>
          <button
            id={style.toastClose}
            type="button"
            aria-label="Dismiss notification"
            onClick={() => props.onDismiss()}
          >
            <span aria-hidden="true">×</span>
          </button>
        </div>
      )}
    </Show>
  );
}
