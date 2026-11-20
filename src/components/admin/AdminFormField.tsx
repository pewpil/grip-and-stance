import { createUniqueId, Show } from "solid-js";
import style from "../../styles/components/admin/AdminFormField.module.css";
import type { JSX } from "@solidjs/web";

export type AdminFormFieldProps = {
  label: string;
  value: string;
  onInput: (value: string) => void;
  type?: "text" | "email" | "password" | "number" | "search";
  name?: string;
  placeholder?: string;
  hint?: string;
  error?: string;
  required?: boolean;
  disabled?: boolean;
  autocomplete?: string;
  inputMode?: "text" | "email" | "tel" | "decimal" | "numeric";
  maxLength?: number;
  min?: string;
  max?: string;
  step?: string;
};

export function AdminFormField(props: AdminFormFieldProps): JSX.Element {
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
    <div id={style.formField}>
      <label id={style.fieldLabel} for={fieldId}>
        {props.label}
        <Show when={props.required}>
          <span id={style.requiredMark} aria-hidden="true">
            *
          </span>
        </Show>
      </label>
      <input
        id={fieldId}
        type={props.type ?? "text"}
        name={props.name}
        class={{ [style.fieldInput]: true, [style.fieldInputError]: Boolean(props.error) }}
        value={props.value}
        placeholder={props.placeholder}
        autocomplete={props.autocomplete}
        inputmode={props.inputMode}
        maxlength={props.maxLength}
        min={props.min}
        max={props.max}
        step={props.step}
        required={props.required}
        disabled={props.disabled}
        aria-invalid={props.error ? "true" : undefined}
        aria-describedby={describedBy()}
        onInput={(event) => props.onInput(event.currentTarget.value)}
      />
      <Show when={props.hint}>
        {(hint) => (
          <p id={hintId} class={style.fieldHint}>
            {hint()}
          </p>
        )}
      </Show>
      <Show when={props.error}>
        {(error) => (
          <p id={errorId} class={style.fieldError} role="alert">
            {error()}
          </p>
        )}
      </Show>
    </div>
  );
}
