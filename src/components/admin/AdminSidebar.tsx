import { For, Show } from "solid-js";
import monogram from "../../assets/brand/monogram.svg";
import wordmarkInverse from "../../assets/brand/wordmark-inverse.svg";
import style from "../../styles/components/admin/AdminSidebar.module.css";
import { adminNavItems, isAdminNavActive } from "./nav";
import { AdminNavItem } from "./AdminNavItem";
import type { JSX } from "@solidjs/web";

export type AdminSidebarProps = {
  open: boolean;
  email: string;
  currentPath: string;
  signingOut: boolean;
  sidebarRef?: (element: HTMLElement) => void;
  closeButtonRef?: (element: HTMLButtonElement) => void;
  onClose: () => void;
  onNavigate: () => void;
  onLogout: () => void;
};

export function AdminSidebar(props: AdminSidebarProps): JSX.Element {
  return (
    <aside
      id={style.adminSidebar}
      class={{ [style.drawerOpen]: props.open }}
      aria-label="Admin navigation"
      ref={(element) => props.sidebarRef?.(element)}
    >
      <div id={style.sidebarHeader}>
        <a id={style.brandLink} href="/admin" onClick={() => props.onNavigate()}>
          <img id={style.brandMonogram} src={monogram} alt="" width="96" height="96" />
          <img
            id={style.brandWordmark}
            src={wordmarkInverse}
            alt="Grip & Stance"
            width="520"
            height="72"
          />
        </a>
        <button
          id={style.drawerClose}
          type="button"
          aria-label="Close admin menu"
          ref={(element) => props.closeButtonRef?.(element)}
          onClick={() => props.onClose()}
        >
          <span aria-hidden="true">×</span>
        </button>
      </div>

      <p id={style.demoChip}>DEMO · SIMULATED LOGIN</p>

      <nav id={style.sidebarNav} aria-label="Admin">
        <ul>
          <For each={adminNavItems}>
            {(item) => (
              <AdminNavItem
                index={item.index}
                label={item.label}
                href={item.href}
                active={isAdminNavActive(item.href, props.currentPath)}
                onNavigate={() => props.onNavigate()}
              />
            )}
          </For>
        </ul>
      </nav>

      <div id={style.sidebarSpacer} />

      <div id={style.accountBlock}>
        <p id={style.accountLabel}>Signed in</p>
        <p id={style.accountEmail}>{props.email}</p>
      </div>

      <button
        id={style.logoutButton}
        type="button"
        disabled={props.signingOut}
        onClick={() => props.onLogout()}
      >
        <Show when={props.signingOut}>
          <span id={style.logoutSpinner} aria-hidden="true" />
        </Show>
        {props.signingOut ? "Signing out…" : "Log out"}
      </button>
      <p id={style.demoNote}>Simulation only. No real accounts or payments.</p>
    </aside>
  );
}
