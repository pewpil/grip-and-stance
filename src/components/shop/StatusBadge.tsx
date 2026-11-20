import type { JSX } from "@solidjs/web";
import style from "../../styles/components/shop/StatusBadge.module.css";

export type StatusBadgeTone = "neutral" | "success" | "warning" | "critical";

export type StatusBadgeProps = {
  label: string;
  tone?: StatusBadgeTone;
};

export function StatusBadge(props: StatusBadgeProps): JSX.Element {
  return (
    <span
      id={style.statusBadge}
      class={{
        [style.statusBadgeSuccess]: props.tone === "success",
        [style.statusBadgeWarning]: props.tone === "warning",
        [style.statusBadgeCritical]: props.tone === "critical",
      }}
    >
      {props.label}
    </span>
  );
}
