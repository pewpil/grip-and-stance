import style from "../../styles/components/shop/QuantityStepper.module.css";

export type QuantityStepperProps = {
  value: number;
  max: number;
  onChange: (next: number) => void;
  label: string;
  disabled?: boolean;
};

export function QuantityStepper(props: QuantityStepperProps) {
  const decreaseDisabled = () =>
    props.disabled === true || props.value <= 1;
  const increaseDisabled = () =>
    props.disabled === true || props.value >= props.max;

  const decrease = () => {
    if (props.value > 1) props.onChange(props.value - 1);
  };

  const increase = () => {
    if (props.value < props.max) props.onChange(props.value + 1);
  };

  return (
    <div
      id={style.quantityStepper}
      role="group"
      aria-label={props.label}
      class={{ [style.quantityStepperDisabled]: props.disabled === true }}
    >
      <button
        id={style.stepperDecrease}
        type="button"
        aria-label="Decrease quantity"
        disabled={decreaseDisabled()}
        onClick={decrease}
      >
        <span aria-hidden="true">−</span>
      </button>
      <span id={style.stepperValue} aria-live="polite">
        {props.value}
      </span>
      <button
        id={style.stepperIncrease}
        type="button"
        aria-label="Increase quantity"
        disabled={increaseDisabled()}
        onClick={increase}
      >
        <span aria-hidden="true">+</span>
      </button>
    </div>
  );
}
