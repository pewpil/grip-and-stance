import type { JSX } from "@solidjs/web";
import type { Category } from "../../data/landing";
import style from "../../styles/components/landing/CategoryTile.module.css";

export type CategoryTileProps = {
  category: Category;
};

export function CategoryTile(props: CategoryTileProps): JSX.Element {
  return (
    <a id={style.categoryTile} href={props.category.href}>
      <figure>
        <img
          src={props.category.garment}
          alt={props.category.imageAlt}
          width="216"
          height="300"
          loading="lazy"
        />
      </figure>
      <div>
        <span>
          {props.category.index} / {props.category.label}
        </span>
        <h3>{props.category.label}</h3>
        <p>{props.category.descriptor}</p>
        <span>
          Shop <span aria-hidden="true">→</span>
        </span>
      </div>
    </a>
  );
}
