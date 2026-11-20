import type { JSX } from "@solidjs/web";
import { Show } from "solid-js";
import style from "../../styles/components/shop/CheckoutField.module.css";

export type CheckoutFieldProps = {
  /** Field key, used only to build ids scoped to this component's module. */
  name: string;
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

export function CheckoutField(props: CheckoutFieldProps): JSX.Element {
  const inputId: () => string = () => `${style.field}-${props.name}`;
  const errorId: () => string = () => `${inputId()}-error`;
  const hintId: () => string = () => `${inputId()}-hint`;

  const describedBy: () => string | undefined = () =>
    props.error !== undefined
      ? errorId()
      : props.hint !== undefined
        ? hintId()
        : undefined;

  const showHint: () => boolean = () =>
    props.error === undefined && props.hint !== undefined;

  return (
    <div id={style.field} class={{ [style.fieldError]: props.error !== undefined }}>
      <label id={style.fieldLabel} for={inputId()}>
        {props.label}
        <Show when={props.required === true}>
          <span aria-hidden="true"> *</span>
        </Show>
      </label>

      <Show
        when={props.textarea === true}
        fallback={
          <input
            id={inputId()}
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
          id={inputId()}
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
          <p id={errorId()} class={style.fieldMessage} role="alert">
            {error()}
          </p>
        )}
      </Show>
      <Show when={showHint()}>
        <p id={hintId()} class={style.fieldHint}>
          {props.hint}
        </p>
      </Show>
    </div>
  );
}
