import { Show } from "solid-js";
import style from "../../styles/components/admin/AdminPagination.module.css";
import type { JSX } from "@solidjs/web";

export type AdminPaginationProps = {
  total: number;
  page: number;
  pageSize: number;
  totalPages: number;
  label: string;
  onPage: (page: number) => void;
  /** Mobile "Load more": grows the current result set instead of paging. */
  onLoadMore?: () => void;
};

export function AdminPagination(props: AdminPaginationProps): JSX.Element {
  const currentPage: () => number = () => Math.min(props.page, props.totalPages);
  const from: () => number = () =>
    props.total === 0 ? 0 : (currentPage() - 1) * props.pageSize + 1;
  const to: () => number = () => Math.min(currentPage() * props.pageSize, props.total);

  return (
    <nav id={style.adminPagination} aria-label={`${props.label} pagination`}>
      <p id={style.paginationCount} aria-live="polite">
        {props.total === 0
          ? `No ${props.label}`
          : `Showing ${from()}–${to()} of ${props.total} ${props.label}`}
      </p>
      <div id={style.paginationControls}>
        <button
          id={style.pageButton}
          type="button"
          disabled={currentPage() <= 1}
          onClick={() => props.onPage(currentPage() - 1)}
        >
          Previous
        </button>
        <p id={style.pageIndicator}>
          Page {currentPage()} of {props.totalPages}
        </p>
        <button
          id={style.pageButtonNext}
          type="button"
          disabled={currentPage() >= props.totalPages}
          onClick={() => props.onPage(currentPage() + 1)}
        >
          Next
        </button>
      </div>
      <Show when={props.onLoadMore !== undefined && to() < props.total}>
        <button
          id={style.loadMore}
          type="button"
          onClick={() => props.onLoadMore?.()}
        >
          Load more
        </button>
      </Show>
    </nav>
  );
}
