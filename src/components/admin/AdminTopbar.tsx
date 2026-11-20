import style from "../../styles/components/admin/AdminTopbar.module.css";
import { initials } from "../../lib/admin/format";
import type { JSX } from "@solidjs/web";

export type AdminTopbarProps = {
  title: string;
  email: string;
  menuOpen: boolean;
  menuButtonRef?: (element: HTMLButtonElement) => void;
  onMenu: () => void;
};

export function AdminTopbar(props: AdminTopbarProps): JSX.Element {
  return (
    <header id={style.adminTopbar}>
      <button
        id={style.menuButton}
        type="button"
        aria-label="Open admin menu"
        aria-expanded={props.menuOpen ? "true" : "false"}
        ref={(element) => props.menuButtonRef?.(element)}
        onClick={() => props.onMenu()}
      >
        <span id={style.menuIcon} aria-hidden="true" />
      </button>

      <p id={style.topbarContext}>
        <span id={style.topbarLabel}>Admin</span>
        <span id={style.topbarDivider} aria-hidden="true">
          /
        </span>
        <span id={style.topbarTitle}>{props.title}</span>
      </p>

      <div id={style.topbarAccount}>
        <span id={style.topbarChip}>DEMO</span>
        <span
          id={style.avatar}
          role="img"
          aria-label={`Signed in as ${props.email}`}
          title={props.email}
        >
          {initials(props.email)}
        </span>
      </div>
    </header>
  );
}
