import { Show } from "solid-js";
import style from "../../styles/components/shop/CheckoutField.module.css";

export type CheckoutFieldProps = {
  id: string;
  label: string;
  value: string;
  onInput: (value: string) => void;
  type?: "text" | "email" | "tel";
  textarea?: boolean;
  required?: boolean;
  error?: string;
  hint?: string;
  autocomplete?: string;
  inputMode?: "text" | "email" | "tel" | "numeric";
};

export function CheckoutField(props: CheckoutFieldProps) {
  const describedBy = () =>
    props.error !== undefined
      ? `${props.id}-error`
      : props.hint !== undefined
        ? `${props.id}-hint`
        : undefined;

  const showHint = () =>
    props.error === undefined && props.hint !== undefined;

  return (
    <div id={style.field} class={{ [style.fieldError]: props.error !== undefined }}>
      <label id={style.fieldLabel} for={props.id}>
        {props.label}
        <Show when={props.required === true}>
          <span aria-hidden="true"> *</span>
        </Show>
      </label>

      <Show
        when={props.textarea === true}
        fallback={
          <input
            id={props.id}
            type={props.type ?? "text"}
            value={props.value}
            required={props.required === true}
            autocomplete={props.autocomplete}
            inputmode={props.inputMode}
            aria-invalid={props.error !== undefined ? "true" : undefined}
            aria-describedby={describedBy()}
            onInput={(event) => props.onInput(event.currentTarget.value)}
          />
        }
      >
        <textarea
          id={props.id}
          rows="4"
          value={props.value}
          required={props.required === true}
          autocomplete={props.autocomplete}
          aria-invalid={props.error !== undefined ? "true" : undefined}
          aria-describedby={describedBy()}
          onInput={(event) => props.onInput(event.currentTarget.value)}
        />
      </Show>

      <Show when={props.error}>
        {(error) => (
          <p id={`${props.id}-error`} class={style.fieldMessage}>
            {error()}
          </p>
        )}
      </Show>
      <Show when={showHint()}>
        <p id={`${props.id}-hint`} class={style.fieldHint}>
          {props.hint}
        </p>
      </Show>
    </div>
  );
}
