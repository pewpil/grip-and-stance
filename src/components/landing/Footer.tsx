import { createSignal, For, onSettled, Show } from "solid-js";
import type { Signal } from "solid-js";
import type { JSX } from "@solidjs/web";
import {
  footerColumns,
  socialLinks,
  type ContactItem,
  type FooterColumn,
} from "../../data/landing";
import style from "../../styles/components/landing/Footer.module.css";
import { BrandMark } from "./BrandMark";

/** The footer's single sample note, rendered outside the accordion rows. */
const footerNote: string | undefined = footerColumns
  .flatMap((column: FooterColumn) => column.contact ?? [])
  .find((item: ContactItem) => item.note === true)?.label;

/** Contact rows only; the sample note is not a 44 px disclosure row. */
const contactRows: (column: FooterColumn) => readonly ContactItem[] = (
  column: FooterColumn,
) => (column.contact ?? []).filter((item: ContactItem) => item.note !== true);

export function Footer(): JSX.Element {
  const [isDesktop, setIsDesktop]: Signal<boolean> = createSignal<boolean>(false);

  onSettled(() => {
    const query: MediaQueryList = window.matchMedia("(min-width: 64em)");
    const update: () => boolean = () => setIsDesktop(query.matches);

    update();
    query.addEventListener("change", update);

    return () => query.removeEventListener("change", update);
  });

  const isColumnOpen: (column: FooterColumn) => boolean = (column: FooterColumn) =>
    column.openOnMobile === true || isDesktop();

  const keepOpenOnDesktop: (event: MouseEvent) => void = (event: MouseEvent) => {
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
                      <Show when={column.contact}>
                        <ul id={style.footerContact}>
                          <For each={contactRows(column)}>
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
                        <Show when={footerNote}>
                          {(note) => (
                            <p id={style.footerContactNote}>{note()}</p>
                          )}
                        </Show>
                      </Show>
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

        <Show when={footerNote}>
          {(note) => <p id={style.footerSampleNote}>{note()}</p>}
        </Show>

        <div id={style.footerLegal}>
          {/* Design-record exception: the footer data has no Help/Company
              columns or Privacy/Terms destinations, so those links are not
              rendered. See design/customer-ui.md §11.22. */}
          <p>© 2026 Grip &amp; Stance</p>
          <p id={style.footerNote}>Prices in PHP, VAT included</p>
        </div>
      </div>
    </footer>
  );
}
