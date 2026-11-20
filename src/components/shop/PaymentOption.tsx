import type { JSX } from "@solidjs/web";
import type { PaymentMethod } from "../../lib/shop/contract";
import style from "../../styles/components/shop/PaymentOption.module.css";

export type PaymentOptionProps = {
  name: string;
  value: PaymentMethod;
  label: string;
  note: string;
  meta: string;
  checked: boolean;
  onSelect: (value: PaymentMethod) => void;
};

export function PaymentOption(props: PaymentOptionProps): JSX.Element {
  const select: () => void = () => props.onSelect(props.value);

  return (
    <label
      id={style.paymentOption}
      class={{ [style.paymentOptionSelected]: props.checked }}
    >
      <input
        type="radio"
        name={props.name}
        value={props.value}
        checked={props.checked}
        onChange={select}
      />
      <span id={style.paymentText}>
        <span id={style.paymentLabel}>{props.label}</span>
        <span id={style.paymentNote}>{props.note}</span>
      </span>
      <span id={style.paymentMeta}>{props.meta}</span>
    </label>
  );
}
