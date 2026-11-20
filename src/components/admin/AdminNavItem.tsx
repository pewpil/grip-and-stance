import style from "../../styles/components/admin/AdminNavItem.module.css";

export type AdminNavItemProps = {
  index: string;
  label: string;
  href: string;
  active: boolean;
  onNavigate?: () => void;
};

export function AdminNavItem(props: AdminNavItemProps) {
  return (
    <li id={style.navItem}>
      <a
        id={style.navLink}
        href={props.href}
        class={{ [style.navLinkActive]: props.active }}
        aria-current={props.active ? "page" : undefined}
        onClick={() => props.onNavigate?.()}
      >
        <span id={style.navIndex}>{props.index}</span>
        <span id={style.navLabel}>{props.label}</span>
      </a>
    </li>
  );
}
