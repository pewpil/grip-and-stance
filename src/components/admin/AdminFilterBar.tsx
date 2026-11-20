import { Show } from "solid-js";
import type { ParentProps } from "solid-js";
import style from "../../styles/components/admin/AdminFilterBar.module.css";
import type { JSX } from "@solidjs/web";

export type AdminFilterBarProps = ParentProps & {
  label: string;
  canClear: boolean;
  onClear: () => void;
};

export function AdminFilterBar(props: AdminFilterBarProps): JSX.Element {
  return (
    <section id={style.adminFilterBar} aria-label={props.label}>
      <div id={style.filterControls}>{props.children}</div>
      <Show when={props.onClear}>
        <button
          id={style.clearButton}
          type="button"
          disabled={!props.canClear}
          onClick={() => props.onClear()}
        >
          Clear filters
        </button>
      </Show>
    </section>
  );
}
