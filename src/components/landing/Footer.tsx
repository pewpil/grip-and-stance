import { createSignal, For, onSettled, Show } from "solid-js";
import {
  footerColumns,
  legalLinks,
  socialLinks,
  type FooterColumn,
} from "../../data/landing";
import style from "../../styles/components/landing/Footer.module.css";
import { BrandMark } from "./BrandMark";

export function Footer() {
  const [isDesktop, setIsDesktop] = createSignal(false);

  onSettled(() => {
    const query = window.matchMedia("(min-width: 64em)");
    const update = () => setIsDesktop(query.matches);

    update();
    query.addEventListener("change", update);

    return () => query.removeEventListener("change", update);
  });

  const isColumnOpen = (column: FooterColumn) =>
    column.openOnMobile === true || isDesktop();

  const keepOpenOnDesktop = (event: MouseEvent) => {
    if (isDesktop()) {
      event.preventDefault();
    }
  };

  return (
    <footer id={style.footer}>
      <div id={style.footerInner}>
        <div id={style.footerTop}>
          <div id={style.footerBrand}>
            <BrandMark tone="inverse" size="footer" />
            <p id={style.footerDescription}>
              Performance sportswear for the work that counts. Built in Manila.
            </p>
            <ul id={style.footerSocial}>
              <For each={socialLinks}>
                {(link) => (
                  <li>
                    <a href={link.href}>{link.label}</a>
                  </li>
                )}
              </For>
            </ul>
          </div>

          <div id={style.footerColumns}>
            <For each={footerColumns}>
              {(column) => (
                <details open={isColumnOpen(column)}>
                  <summary
                    tabindex={isDesktop() ? -1 : undefined}
                    onClick={keepOpenOnDesktop}
                  >
                    {column.title}
                  </summary>
                  <Show
                    when={column.links}
                    fallback={
                      <ul id={style.footerContact}>
                        <For each={column.contact}>
                          {(item) => (
                            <li>
                              <Show
                                when={item.href}
                                fallback={<span>{item.label}</span>}
                              >
                                {(href) => <a href={href()}>{item.label}</a>}
                              </Show>
                            </li>
                          )}
                        </For>
                      </ul>
                    }
                  >
                    {(links) => (
                      <ul>
                        <For each={links()}>
                          {(link) => (
                            <li>
                              <a href={link.href}>{link.label}</a>
                            </li>
                          )}
                        </For>
                      </ul>
                    )}
                  </Show>
                </details>
              )}
            </For>
          </div>
        </div>

        <div id={style.footerLegal}>
          <p>© 2026 Grip &amp; Stance</p>
          <p id={style.footerNote}>Prices in PHP, VAT included</p>
          <ul id={style.footerLegalLinks}>
            <For each={legalLinks}>
              {(link) => (
                <li>
                  <a href={link.href}>{link.label}</a>
                </li>
              )}
            </For>
          </ul>
        </div>
      </div>
    </footer>
  );
}
