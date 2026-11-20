import { createUniqueId, Show } from "solid-js";
import style from "../../styles/components/admin/AdminTextarea.module.css";
import type { JSX } from "@solidjs/web";

export type AdminTextareaProps = {
  label: string;
  value: string;
  onInput: (value: string) => void;
  rows?: number;
  hint?: string;
  error?: string;
  required?: boolean;
  disabled?: boolean;
  placeholder?: string;
  name?: string;
  maxLength?: number;
};

export function AdminTextarea(props: AdminTextareaProps): JSX.Element {
  const fieldId: string = createUniqueId();
  const hintId: string = `${fieldId}-hint`;
  const errorId: string = `${fieldId}-error`;

  const describedBy: () => string | undefined = () => {
    const ids: string[] = [];
    if (props.hint) ids.push(hintId);
    if (props.error) ids.push(errorId);
    return ids.length > 0 ? ids.join(" ") : undefined;
  };

  return (
    <div id={style.adminTextarea}>
      <label id={style.textareaLabel} for={fieldId}>
        {props.label}
        <Show when={props.required}>
          <span id={style.requiredMark} aria-hidden="true">
            *
          </span>
        </Show>
      </label>
      <textarea
        id={fieldId}
        name={props.name}
        class={{
          [style.textareaInput]: true,
          [style.textareaInputError]: Boolean(props.error),
        }}
        rows={props.rows ?? 5}
        value={props.value}
        placeholder={props.placeholder}
        maxlength={props.maxLength}
        required={props.required}
        disabled={props.disabled}
        aria-invalid={props.error ? "true" : undefined}
        aria-describedby={describedBy()}
        onInput={(event) => props.onInput(event.currentTarget.value)}
      />
      <Show when={props.hint}>
        {(hint) => (
          <p id={hintId} class={style.textareaHint}>
            {hint()}
          </p>
        )}
      </Show>
      <Show when={props.error}>
        {(error) => (
          <p id={errorId} class={style.textareaError} role="alert">
            {error()}
          </p>
        )}
      </Show>
    </div>
  );
}
