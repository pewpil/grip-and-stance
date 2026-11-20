import { createSignal, onSettled } from "solid-js";
import type { Signal, SourceAccessor } from "solid-js";

/**
 * Page size follows the layout breakpoint: six rows on desktop, four on
 * mobile. The initial value is the desktop size on both server and client, so
 * hydration matches; the media query adjusts after mount.
 */
export function createAdminPageSize(desktop: number = 6, mobile: number = 4): SourceAccessor<number> {
  const [pageSize, setPageSize]: Signal<number> = createSignal<number>(desktop);

  onSettled(() => {
    if (typeof window === "undefined" || !window.matchMedia) return;

    const query: MediaQueryList = window.matchMedia("(max-width: 47.99em)");
    const update: () => number = () => setPageSize(query.matches ? mobile : desktop);
    update();
    query.addEventListener("change", update);

    return () => query.removeEventListener("change", update);
  });

  return pageSize;
}

export type AdminPager = {
  baseSize: SourceAccessor<number>;
  pageSize: () => number;
  loadMore: () => number;
  reset: () => void;
};

/**
 * List paging for the admin tables: a desktop page size plus a mobile
 * "Load more" that grows the request instead of replacing the visible rows.
 */
export function createAdminPager(desktop: number = 6, mobile: number = 4): AdminPager {
  const baseSize: SourceAccessor<number> = createAdminPageSize(desktop, mobile);
  const [extra, setExtra]: Signal<number> = createSignal<number>(0);

  const pageSize: () => number = () => baseSize() + extra();
  const loadMore: () => number = () =>
    setExtra((current) =>
      Math.min(current + baseSize(), Math.max(0, 100 - baseSize())),
    );
  const reset: () => void = () => {
    setExtra(0);
  };

  return { baseSize, pageSize, loadMore, reset };
}
