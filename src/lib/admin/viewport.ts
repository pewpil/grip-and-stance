import { createSignal, onSettled } from "solid-js";

/**
 * Page size follows the layout breakpoint: six rows on desktop, four on
 * mobile. The initial value is the desktop size on both server and client, so
 * hydration matches; the media query adjusts after mount.
 */
export function createAdminPageSize(desktop = 6, mobile = 4) {
  const [pageSize, setPageSize] = createSignal(desktop);

  onSettled(() => {
    if (typeof window === "undefined" || !window.matchMedia) return;

    const query = window.matchMedia("(max-width: 47.99em)");
    const update = () => setPageSize(query.matches ? mobile : desktop);
    update();
    query.addEventListener("change", update);

    return () => query.removeEventListener("change", update);
  });

  return pageSize;
}

/**
 * List paging for the admin tables: a desktop page size plus a mobile
 * "Load more" that grows the request instead of replacing the visible rows.
 */
export function createAdminPager(desktop = 6, mobile = 4) {
  const baseSize = createAdminPageSize(desktop, mobile);
  const [extra, setExtra] = createSignal(0);

  const pageSize = () => baseSize() + extra();
  const loadMore = () =>
    setExtra((current) =>
      Math.min(current + baseSize(), Math.max(0, 100 - baseSize())),
    );
  const reset = () => setExtra(0);

  return { baseSize, pageSize, loadMore, reset };
}
