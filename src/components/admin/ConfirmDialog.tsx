import { createUniqueId, onSettled, Show } from "solid-js";
import style from "../../styles/components/admin/ConfirmDialog.module.css";
import { AdminButton } from "./AdminButton";
import type { JSX } from "@solidjs/web";

export type ConfirmDialogTone = "primary" | "critical";

export type ConfirmDialogProps = {
  title: string;
  message: string;
  note?: string;
  confirmLabel: string;
  cancelLabel?: string;
  tone?: ConfirmDialogTone;
  pending?: boolean;
  confirmHref?: string;
  onConfirm?: () => void;
  onCancel: () => void;
};

export function ConfirmDialog(props: ConfirmDialogProps): JSX.Element {
  const titleId: string = createUniqueId();
  const messageId: string = createUniqueId();

  let panel: HTMLElement | undefined;
  let cancelButton: HTMLButtonElement | undefined;

  const cancel: () => void = () => {
    if (props.pending === true) return;
    props.onCancel();
  };

  onSettled(() => {
    if (typeof document === "undefined") return;
    const trigger: HTMLElement | null =
      document.activeElement instanceof HTMLElement ? document.activeElement : null;
    const previousOverflow: string = document.body.style.overflow;
    document.body.style.overflow = "hidden";
    cancelButton?.focus();

    const onKeyDown: (event: KeyboardEvent) => void = (event: KeyboardEvent) => {
      if (event.key === "Escape") {
        event.preventDefault();
        cancel();
        return;
      }

      if (event.key !== "Tab" || !panel) return;

      const focusable: HTMLElement[] = Array.from<HTMLElement>(
        panel.querySelectorAll<HTMLElement>(
          'a[href], button:not([disabled]), [tabindex]:not([tabindex="-1"])',
        ),
      ).filter((element) => element.offsetParent !== null);

      if (focusable.length === 0) return;

      const first: HTMLElement = focusable[0];
      const last: HTMLElement = focusable[focusable.length - 1];
      const active: Element | null = document.activeElement;

      if (event.shiftKey && active === first) {
        event.preventDefault();
        last.focus();
      } else if (!event.shiftKey && active === last) {
        event.preventDefault();
        first.focus();
      }
    };

    document.addEventListener("keydown", onKeyDown);
    return () => {
      document.removeEventListener("keydown", onKeyDown);
      document.body.style.overflow = previousOverflow;
      trigger?.focus();
    };
  });

  return (
    <div
      id={style.dialogOverlay}
      onClick={(event) => {
        if (event.target === event.currentTarget) cancel();
      }}
    >
      <section
        id={style.dialogPanel}
        role="dialog"
        aria-modal="true"
        aria-labelledby={titleId}
        aria-describedby={messageId}
        ref={(element) => {
          panel = element;
        }}
      >
        <h2 id={titleId} class={style.dialogTitle}>
          {props.title}
        </h2>
        <p id={messageId} class={style.dialogMessage}>
          {props.message}
        </p>
        <Show when={props.note}>
          {(note) => <p class={style.dialogNote}>{note()}</p>}
        </Show>
        <div id={style.dialogActions}>
          <button
            id={style.dialogCancel}
            type="button"
            ref={(element) => {
              cancelButton = element;
            }}
            disabled={props.pending === true}
            onClick={() => cancel()}
          >
            {props.cancelLabel ?? "Cancel"}
          </button>
          <Show
            when={props.confirmHref}
            fallback={
              <AdminButton
                variant={props.tone === "critical" ? "destructive" : "primary"}
                pending={props.pending}
                onClick={() => props.onConfirm?.()}
              >
                {props.confirmLabel}
              </AdminButton>
            }
          >
            {(href) => (
              <AdminButton variant="primary" href={href()}>
                {props.confirmLabel}
              </AdminButton>
            )}
          </Show>
        </div>
      </section>
    </div>
  );
}
