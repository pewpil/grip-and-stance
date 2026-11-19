import { createSignal, For, Show } from "solid-js";
import closeIcon from "../../assets/icons/icon-close.svg";
import bagIcon from "../../assets/icons/icon-bag.svg";
import menuIcon from "../../assets/icons/icon-menu.svg";
import searchIcon from "../../assets/icons/icon-search.svg";
import userIcon from "../../assets/icons/icon-user.svg";
import { navItems } from "../../data/landing";
import style from "../../styles/components/landing/Header.module.css";
import { AnnouncementBar } from "./AnnouncementBar";
import { BrandMark } from "./BrandMark";

export function Header() {
  const [menuOpen, setMenuOpen] = createSignal(false);

  return (
    <header id={style.header}>
      <AnnouncementBar />
      <div id={style.headerBar}>
        <button
          id={style.menuButton}
          type="button"
          aria-expanded={menuOpen() ? "true" : "false"}
          aria-controls={style.mobileMenu}
          aria-label={menuOpen() ? "Close menu" : "Open menu"}
          onClick={() => {
            setMenuOpen((open) => !open);
          }}
        >
          <img
            src={menuOpen() ? closeIcon : menuIcon}
            alt=""
            width="24"
            height="24"
          />
        </button>

        <a id={style.brandLink} href="/">
          <BrandMark />
        </a>

        <nav id={style.primaryNav} aria-label="Primary">
          <ul>
            <For each={navItems}>
              {(item) => (
                <li>
                  <a
                    href={item.href}
                    class={{ [style.navLinkSale]: item.sale === true }}
                  >
                    {item.label}
                  </a>
                </li>
              )}
            </For>
          </ul>
        </nav>

        <div id={style.headerActions}>
          <a href="/search" aria-label="Search">
            <img src={searchIcon} alt="" width="24" height="24" />
          </a>
          <a href="/account" aria-label="Account">
            <img src={userIcon} alt="" width="24" height="24" />
          </a>
          <a href="/cart" aria-label="Bag">
            <img src={bagIcon} alt="" width="24" height="24" />
          </a>
        </div>
      </div>

      <div id={style.mobileMenu}>
        <Show when={menuOpen()}>
          <nav id={style.mobileNav} aria-label="Mobile">
            <ul>
              <For each={navItems}>
                {(item) => (
                  <li>
                    <a
                      href={item.href}
                      class={{ [style.navLinkSale]: item.sale === true }}
                      onClick={() => {
                        setMenuOpen(false);
                      }}
                    >
                      {item.label}
                    </a>
                  </li>
                )}
              </For>
            </ul>
            <div id={style.mobileUtilities}>
              <a
                href="/search"
                onClick={() => {
                  setMenuOpen(false);
                }}
              >
                Search
              </a>
              <a
                href="/account"
                onClick={() => {
                  setMenuOpen(false);
                }}
              >
                Account
              </a>
            </div>
          </nav>
        </Show>
      </div>
    </header>
  );
}
