import type { JSX } from "@solidjs/web";
import style from "../../styles/components/shop/LoadingState.module.css";

export type LoadingStateProps = {
  label: string;
};

export function LoadingState(props: LoadingStateProps): JSX.Element {
  return (
    <section id={style.loadingState} aria-busy="true" aria-live="polite">
      <span id={style.loadingSpinner} aria-hidden="true" />
      <p>{props.label}</p>
    </section>
  );
}
