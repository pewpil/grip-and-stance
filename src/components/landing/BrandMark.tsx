import type { JSX } from "@solidjs/web";
import wordmarkInverse from "../../assets/brand/wordmark-inverse.svg";
import wordmark from "../../assets/brand/wordmark.svg";
import style from "../../styles/components/landing/BrandMark.module.css";

export type BrandMarkProps = {
  tone?: "ink" | "inverse";
  size?: "header" | "footer";
};

export function BrandMark(props: BrandMarkProps): JSX.Element {
  return (
    <span
      id={style.brandMark}
      class={{
        [style.brandMarkFooter]: props.size === "footer",
      }}
    >
      <img
        src={props.tone === "inverse" ? wordmarkInverse : wordmark}
        alt="Grip & Stance"
        width="520"
        height="72"
      />
    </span>
  );
}
