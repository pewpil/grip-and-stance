import { onSettled } from "solid-js";
import style from "../../styles/components/admin/AdminSearchField.module.css";
import type { JSX } from "@solidjs/web";

export type AdminSearchFieldProps = {
  label: string;
  placeholder: string;
  value: string;
  onInput: (value: string) => void;
  onCommit?: () => void;
  disabled?: boolean;
};

export function AdminSearchField(props: AdminSearchFieldProps): JSX.Element {
  let timer: ReturnType<typeof setTimeout> | undefined;

  onSettled(() => {
    return () => {
      if (timer !== undefined) clearTimeout(timer);
    };
  });

  const commitSoon: () => void = () => {
    if (timer !== undefined) clearTimeout(timer);
    if (!props.onCommit) return;
    timer = setTimeout(() => props.onCommit?.(), 300);
  };

  return (
    <div id={style.searchField}>
      <span id={style.searchIcon} aria-hidden="true" />
      <label id={style.searchLabel} for={style.searchInput}>
        {props.label}
      </label>
      <input
        id={style.searchInput}
        type="search"
        value={props.value}
        placeholder={props.placeholder}
        maxlength={100}
        autocomplete="off"
        disabled={props.disabled === true}
        onInput={(event) => {
          props.onInput(event.currentTarget.value);
          commitSoon();
        }}
        onKeyDown={(event) => {
          if (event.key !== "Enter") return;
          event.preventDefault();
          if (timer !== undefined) clearTimeout(timer);
          props.onCommit?.();
        }}
      />
    </div>
  );
}
