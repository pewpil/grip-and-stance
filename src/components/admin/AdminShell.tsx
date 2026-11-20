import {
  createEffect,
  createMemo,
  createSignal,
  Errored,
  Loading,
  onFlush,
  onSettled,
  Show,
  untrack,
} from "solid-js";
import type { ParentProps } from "solid-js";
import { useLocation, useNavigate } from "@solidjs/router";
import { EmptyState } from "../shop/EmptyState";
import { adminLogout, getAdminSession } from "../../server/shop/functions";
import style from "../../styles/components/admin/AdminShell.module.css";
import { AdminRedirect } from "./AdminRedirect";
import { adminSectionTitle } from "./nav";
import { AdminSidebar } from "./AdminSidebar";
import { AdminTopbar } from "./AdminTopbar";

export type AdminShellProps = ParentProps;

export function AdminShell(props: AdminShellProps) {
  const location = useLocation();
  const navigate = useNavigate();

  const session = createMemo(() => getAdminSession());
  const [drawerOpen, setDrawerOpen] = createSignal(false);
  const [signingOut, setSigningOut] = createSignal(false);
  const [logoutError, setLogoutError] = createSignal<string>();

  let sidebarElement: HTMLElement | undefined;
  let menuButton: HTMLButtonElement | undefined;
  let closeButton: HTMLButtonElement | undefined;

  const closeDrawer = (returnFocus = true) => {
    setDrawerOpen(false);
    if (returnFocus) {
      onFlush(() => {
        if (typeof requestAnimationFrame === "undefined") return;
        requestAnimationFrame(() => menuButton?.focus());
      });
    }
  };

  const openDrawer = () => {
    setDrawerOpen(true);
    setTimeout(() => {
      const target =
        closeButton ??
        sidebarElement?.querySelector<HTMLButtonElement>(
          'button[aria-label="Close admin menu"]',
        );
      target?.focus();
    }, 0);
  };

  const closeDrawerAfterNavigate = () => {
    setDrawerOpen(false);
    onFlush(() => {
      if (typeof requestAnimationFrame === "undefined") return;
      requestAnimationFrame(() =>
        document.getElementById(style.adminMain)?.focus(),
      );
    });
  };

  createEffect(
    () => drawerOpen(),
    (open) => {
      if (typeof document === "undefined") return;
      document.body.style.overflow = open ? "hidden" : "";
      return () => {
        document.body.style.overflow = "";
      };
    },
  );

  createEffect(
    () => location.pathname,
    () => {
      if (untrack(() => drawerOpen())) closeDrawerAfterNavigate();
    },
  );

  onSettled(() => {
    if (typeof document === "undefined") return;

    const onKeyDown = (event: KeyboardEvent) => {
      if (!drawerOpen()) return;

      if (event.key === "Escape") {
        event.preventDefault();
        closeDrawer();
        return;
      }

      if (event.key !== "Tab" || !sidebarElement) return;

      const focusable = Array.from(
        sidebarElement.querySelectorAll<HTMLElement>(
          'a[href], button:not([disabled]), [tabindex]:not([tabindex="-1"])',
        ),
      ).filter((element) => element.offsetParent !== null);

      if (focusable.length === 0) return;

      const first = focusable[0];
      const last = focusable[focusable.length - 1];
      const active = document.activeElement;

      if (event.shiftKey && active === first) {
        event.preventDefault();
        last.focus();
      } else if (!event.shiftKey && active === last) {
        event.preventDefault();
        first.focus();
      }
    };

    document.addEventListener("keydown", onKeyDown);
    return () => document.removeEventListener("keydown", onKeyDown);
  });

  onSettled(() => {
    if (typeof window === "undefined" || !window.matchMedia) return;

    const desktop = window.matchMedia("(min-width: 64em)");
    const closeOnDesktop = () => {
      if (desktop.matches) setDrawerOpen(false);
    };
    desktop.addEventListener("change", closeOnDesktop);

    return () => desktop.removeEventListener("change", closeOnDesktop);
  });

  const logout = async () => {
    if (signingOut()) return;

    setSigningOut(true);
    setLogoutError(undefined);

    try {
      await adminLogout();
      navigate("/admin/login", { replace: true });
    } catch {
      setSigningOut(false);
      setDrawerOpen(false);
      setLogoutError("Could not sign out. Try again.");
    }
  };

  return (
    <Errored
      fallback={(_error, reset) => (
        <main id={style.sessionGate}>
          <EmptyState
            icon="search"
            title="Could not check the admin session"
            body="The session service did not answer. Check your connection and try again."
            actionLabel="Try again"
            onAction={reset}
          />
        </main>
      )}
    >
      <Loading
        fallback={
          <main id={style.sessionGate} role="status" aria-live="polite">
            <span id={style.sessionSpinner} aria-hidden="true" />
            <p id={style.sessionGateText}>Checking admin session…</p>
          </main>
        }
      >
        <Show
          when={session()}
          fallback={
            <main id={style.sessionGate}>
              <AdminRedirect
                to="/admin/login"
                title="Admin session required"
                body="This page needs the demo admin session. Sign in to continue."
                label="Go to sign in"
              />
            </main>
          }
        >
          {(admin) => (
            <div id={style.adminShell}>
              <a id={style.skipLink} href={`#${style.adminMain}`}>
                Skip to admin content
              </a>

              <AdminSidebar
                open={drawerOpen()}
                email={admin().email}
                currentPath={location.pathname}
                signingOut={signingOut()}
                sidebarRef={(element) => {
                  sidebarElement = element;
                }}
                closeButtonRef={(element) => {
                  closeButton = element;
                }}
                onClose={() => closeDrawer()}
                onNavigate={closeDrawerAfterNavigate}
                onLogout={() => {
                  void logout();
                }}
              />

              <Show when={drawerOpen()}>
                <button
                  id={style.scrim}
                  type="button"
                  aria-label="Close admin menu"
                  onClick={() => closeDrawer()}
                />
              </Show>

              <div
                id={style.adminColumn}
                inert={drawerOpen() ? true : undefined}
              >
                <AdminTopbar
                  title={adminSectionTitle(location.pathname)}
                  email={admin().email}
                  menuOpen={drawerOpen()}
                  menuButtonRef={(element) => {
                    menuButton = element;
                  }}
                  onMenu={openDrawer}
                />
                <Show when={logoutError()}>
                  {(message) => (
                    <p id={style.logoutError} role="alert">
                      {message()}
                    </p>
                  )}
                </Show>
                <main id={style.adminMain} tabindex="-1">
                  {props.children}
                </main>
              </div>
            </div>
          )}
        </Show>
      </Loading>
    </Errored>
  );
}
