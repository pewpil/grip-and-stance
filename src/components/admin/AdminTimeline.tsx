import { For } from "solid-js";
import { formatAdminTime } from "../../lib/admin/format";
import style from "../../styles/components/admin/AdminTimeline.module.css";
import type { OrderTimelineStep } from "../../lib/shop/contract";
import type { JSX } from "@solidjs/web";

export type AdminTimelineProps = {
  steps: readonly OrderTimelineStep[];
};

function formatStepTime(at: string | null): string {
  return at ? formatAdminTime(at) : "Not yet";
}

export function AdminTimeline(props: AdminTimelineProps): JSX.Element {
  return (
    <ol id={style.adminTimeline}>
      <For each={props.steps} keyed={(step) => step.status}>
        {(step) => (
          <li
            id={style.timelineStep}
            class={{
              [style.timelineStepReached]: step().reached,
              [style.timelineStepPending]: !step().reached,
            }}
          >
            <span id={style.timelineMarker} aria-hidden="true" />
            <span id={style.timelineLabel}>{step().status}</span>
            <span id={style.timelineTime}>{formatStepTime(step().at)}</span>
          </li>
        )}
      </For>
    </ol>
  );
}
