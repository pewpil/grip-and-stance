import { For } from "solid-js";
import style from "../../styles/components/admin/AdminTableSkeleton.module.css";
import type { JSX } from "@solidjs/web";

const rows: readonly [0, 1, 2, 3, 4] = [0, 1, 2, 3, 4];
const bars: readonly [0, 1, 2, 3, 4, 5, 6] = [0, 1, 2, 3, 4, 5, 6];

export function AdminTableSkeleton(): JSX.Element {
  return (
    <div id={style.tableSkeleton} aria-busy="true" aria-live="polite">
      <p id={style.skeletonLabel}>Loading records</p>
      <div id={style.skeletonHead} aria-hidden="true">
        <span />
        <span />
        <span />
        <span />
        <span />
        <span />
        <span />
      </div>
      <For each={rows} keyed={false}>
        {() => (
          <div id={style.skeletonRow} aria-hidden="true">
            <For each={bars} keyed={false}>
              {(_bar, index) => (
                <span
                  class={{
                    [style.skeletonBar]: true,
                    [style.skeletonBarWide]: index === 0,
                    [style.skeletonBarShort]: index === 6,
                  }}
                />
              )}
            </For>
          </div>
        )}
      </For>
    </div>
  );
}
