import style from "../../styles/components/admin/StatCard.module.css";

export type StatCardProps = {
  label: string;
  value: string;
  meta: string;
  mono?: boolean;
};

export function StatCard(props: StatCardProps) {
  return (
    <article id={style.statCard}>
      <p id={style.statLabel}>{props.label}</p>
      <p
        id={style.statValue}
        class={{ [style.statValueMono]: props.mono === true }}
      >
        {props.value}
      </p>
      <p id={style.statMeta}>{props.meta}</p>
    </article>
  );
}
