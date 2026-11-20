import style from "../../styles/components/admin/AdminTable.module.css";
import type { JSX } from "@solidjs/web";

export type AdminTableProps = {
  label: string;
  head: JSX.Element;
  children: JSX.Element;
};

export function AdminTable(props: AdminTableProps): JSX.Element {
  return (
    <div id={style.tableWrap}>
      <table id={style.adminTable}>
        <caption id={style.tableCaption}>{props.label}</caption>
        <thead id={style.tableHead}>{props.head}</thead>
        <tbody id={style.tableBody}>{props.children}</tbody>
      </table>
    </div>
  );
}
