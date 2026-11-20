import type { JSX } from "@solidjs/web";
import { Show } from "solid-js";
import style from "../../styles/components/landing/SectionHeader.module.css";

export type SectionHeaderProps = {
  eyebrow: string;
  title: string;
  action?: {
    label: string;
    href: string;
  };
};

export function SectionHeader(props: SectionHeaderProps): JSX.Element {
  return (
    <header id={style.sectionHeader}>
      <div>
        <p>{props.eyebrow}</p>
        <h2>{props.title}</h2>
      </div>
      <Show when={props.action}>
        {(action) => (
          <a id={style.sectionAction} href={action().href}>
            {action().label} <span aria-hidden="true">→</span>
          </a>
        )}
      </Show>
    </header>
  );
}
