import style from "../../styles/components/admin/AdminCategoryRow.module.css";
import type { AdminCategoryView } from "../../lib/shop/contract";
import type { JSX } from "@solidjs/web";

export type AdminCategoryRowProps = {
  category: AdminCategoryView;
  onEdit: (category: AdminCategoryView) => void;
  onDelete: (category: AdminCategoryView) => void;
};

export function AdminCategoryRow(props: AdminCategoryRowProps): JSX.Element {
  return (
    <tr id={style.categoryRow}>
      <td>
        <p id={style.categoryName}>{props.category.name}</p>
      </td>
      <td data-align="right">{props.category.productCount}</td>
      <td id={style.categoryActionsCell}>
        <div id={style.categoryActions}>
          <button
            id={style.editButton}
            type="button"
            aria-label={`Edit ${props.category.name}`}
            onClick={() => props.onEdit(props.category)}
          >
            Edit
          </button>
          <button
            id={style.deleteButton}
            type="button"
            aria-label={`Delete ${props.category.name}`}
            onClick={() => props.onDelete(props.category)}
          >
            Delete
          </button>
        </div>
      </td>
    </tr>
  );
}
