import { createUniqueId, For, Show } from "solid-js";
import style from "../../styles/components/admin/AdminSelect.module.css";

export type AdminSelectOption = {
  value: string;
  label: string;
};

export type AdminSelectProps = {
  label: string;
  value: string;
  options: readonly AdminSelectOption[];
  onChange: (value: string) => void;
  hint?: string;
  error?: string;
  required?: boolean;
  disabled?: boolean;
  name?: string;
};

export function AdminSelect(props: AdminSelectProps) {
  const fieldId = createUniqueId();
  const hintId = `${fieldId}-hint`;
  const errorId = `${fieldId}-error`;

  const describedBy = () => {
    const ids: string[] = [];
    if (props.hint) ids.push(hintId);
    if (props.error) ids.push(errorId);
    return ids.length > 0 ? ids.join(" ") : undefined;
  };

  return (
    <div id={style.adminSelect}>
      <label id={style.selectLabel} for={fieldId}>
        {props.label}
        <Show when={props.required}>
          <span id={style.requiredMark} aria-hidden="true">
            *
          </span>
        </Show>
      </label>
      <div id={style.selectWrap}>
        <select
          id={fieldId}
          name={props.name}
          class={{
            [style.selectInput]: true,
            [style.selectInputError]: Boolean(props.error),
          }}
          value={props.value}
          required={props.required}
          disabled={props.disabled}
          aria-invalid={props.error ? "true" : undefined}
          aria-describedby={describedBy()}
          onChange={(event) => props.onChange(event.currentTarget.value)}
        >
          <For each={props.options}>
            {(option) => <option value={option.value}>{option.label}</option>}
          </For>
        </select>
        <span id={style.selectChevron} aria-hidden="true" />
      </div>
      <Show when={props.hint}>
        {(hint) => (
          <p id={hintId} class={style.selectHint}>
            {hint()}
          </p>
        )}
      </Show>
      <Show when={props.error}>
        {(error) => (
          <p id={errorId} class={style.selectError} role="alert">
            {error()}
          </p>
        )}
      </Show>
    </div>
  );
}
