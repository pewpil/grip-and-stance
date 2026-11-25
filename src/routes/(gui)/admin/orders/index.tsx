import {
  createEffect,
  createMemo,
  createSignal,
  Errored,
  For,
  Loading,
  refresh,
  Show,
} from "solid-js";
import type { Signal, SourceAccessor } from "solid-js";
import { AdminButton } from "../../../../components/admin/AdminButton";
import { AdminFilterBar } from "../../../../components/admin/AdminFilterBar";
import { AdminOrderRow } from "../../../../components/admin/AdminOrderRow";
import { AdminPageHeader } from "../../../../components/admin/AdminPageHeader";
import { AdminPagination } from "../../../../components/admin/AdminPagination";
import { AdminReadFallback } from "../../../../components/admin/AdminReadFallback";
import { AdminSearchField } from "../../../../components/admin/AdminSearchField";
import { AdminSelect } from "../../../../components/admin/AdminSelect";
import type { AdminSelectOption } from "../../../../components/admin/AdminSelect";
import { AdminTable } from "../../../../components/admin/AdminTable";
import { AdminTableSkeleton } from "../../../../components/admin/AdminTableSkeleton";
import { EmptyState } from "../../../../components/shop/EmptyState";
import {
  ORDER_STATUSES,
  type OrderStatus,
} from "../../../../lib/shop/contract";
import type { AdminAccessFailure, AdminOrderSummary, AdminReadResult, Paginated } from "../../../../lib/shop/contract";
import { createAdminPager, type AdminPager } from "../../../../lib/admin/viewport";
import { listAdminOrders } from "../../../../server/shop/functions";
import style from "../../../../styles/pages/(gui)/admin/orders/index.module.css";
import type { JSX } from "@solidjs/web";

type OrderStatusFilter = OrderStatus | "all";

const statusOptions: readonly AdminSelectOption[] = [
  { value: "all", label: "All statuses" },
  ...ORDER_STATUSES.map((status) => ({ value: status, label: status })),
];

function isOrderStatusFilter(value: string): value is OrderStatusFilter {
  return value === "all" || ORDER_STATUSES.some((status) => status === value);
}

export default function AdminOrdersPage(): JSX.Element {
  const [queryDraft, setQueryDraft]: Signal<string> = createSignal<string>("");
  const [query, setQuery]: Signal<string> = createSignal<string>("");
  const [status, setStatus]: Signal<OrderStatusFilter> = createSignal<OrderStatusFilter>("all");
  const [page, setPage]: Signal<number> = createSignal<number>(1);
  const { baseSize, pageSize, loadMore, reset: resetLoadMore }: AdminPager = createAdminPager();

  const orders: SourceAccessor<AdminReadResult<Paginated<AdminOrderSummary>>> =
    createMemo<AdminReadResult<Paginated<AdminOrderSummary>>>(() => {
      const selected: OrderStatusFilter = status();
      const statusFilter: OrderStatus | undefined =
        selected === "all" ? undefined : selected;
      return listAdminOrders({
        ...(query().trim().length > 0 ? { search: query().trim() } : {}),
        ...(statusFilter !== undefined ? { status: statusFilter } : {}),
        page: page(),
        pageSize: pageSize(),
      });
    });

  const data: () => Paginated<AdminOrderSummary> | undefined = () => {
    const result: AdminReadResult<Paginated<AdminOrderSummary>> = orders();
    return result.ok ? result.data : undefined;
  };

  const failure: () => AdminAccessFailure | undefined = () => {
    const result: AdminReadResult<Paginated<AdminOrderSummary>> = orders();
    return result.ok ? undefined : result;
  };

  const retry: () => Promise<AdminReadResult<Paginated<AdminOrderSummary>>> = () => refresh(orders);

  createEffect<number>(
    () => baseSize(),
    () => {
      resetLoadMore();
      setPage(1);
    },
  );

  const filtersActive: () => boolean = () =>
    queryDraft().trim().length > 0 ||
    query().trim().length > 0 ||
    status() !== "all";

  const commitSearch: () => void = () => {
    setQuery(queryDraft());
    setPage(1);
    resetLoadMore();
  };

  const clearFilters: () => void = () => {
    setQueryDraft("");
    setQuery("");
    setStatus("all");
    setPage(1);
    resetLoadMore();
  };

  return (
    <Errored
      fallback={(_error, reset) => (
        <div id={style.ordersPage}>
          <EmptyState
            icon="bag"
            title="Could not load the orders"
            body="The order list did not load. Check your connection and try again."
            actionLabel="Try again"
            onAction={reset}
          />
        </div>
      )}
    >
      <div id={style.ordersPage}>
        <Loading
          fallback={
            <div id={style.ordersContent}>
              <AdminPageHeader
                eyebrow="Orders"
                title="Orders"
                meta="Loading the order list and newest-first figures…"
              />

              <AdminFilterBar
                label="Filter orders"
                canClear={filtersActive()}
                onClear={clearFilters}
              >
                <AdminSearchField
                  label="Search orders"
                  placeholder="Search orders"
                  value={queryDraft()}
                  onInput={setQueryDraft}
                  onCommit={commitSearch}
                />
                <AdminSelect
                  label="Status"
                  value={status()}
                  options={statusOptions}
                  onChange={(value) => {
                    if (!isOrderStatusFilter(value)) return;
                    setStatus(value);
                    setPage(1);
                    resetLoadMore();
                  }}
                />
                <AdminButton variant="secondary" onClick={retry}>
                  Refresh
                </AdminButton>
              </AdminFilterBar>

              <AdminTableSkeleton />
            </div>
          }
        >
          <Show when={failure()}>
            {(result) => (
              <AdminReadFallback
                result={result()}
                onRetry={retry}
                title="Could not load the orders"
              />
            )}
          </Show>

          <Show when={data()}>
            {(current) => (
              <div id={style.ordersContent}>
                <AdminPageHeader
                  eyebrow="Orders"
                  title="Orders"
                  meta={`${current().total} orders · newest first · manual refresh`}
                />

                <AdminFilterBar
                  label="Filter orders"
                  canClear={filtersActive()}
                  onClear={clearFilters}
                >
                  <AdminSearchField
                    label="Search orders"
                    placeholder="Search orders"
                    value={queryDraft()}
                    onInput={setQueryDraft}
                    onCommit={commitSearch}
                  />
                  <AdminSelect
                    label="Status"
                    value={status()}
                    options={statusOptions}
                    onChange={(value) => {
                      if (!isOrderStatusFilter(value)) return;
                      setStatus(value);
                      setPage(1);
                      resetLoadMore();
                    }}
                  />
                  <AdminButton variant="secondary" onClick={retry}>
                    Refresh
                  </AdminButton>
                </AdminFilterBar>

                <Show
                  when={current().items.length > 0}
                  fallback={
                    <div id={style.ordersEmpty}>
                      <EmptyState
                        icon="bag"
                        title={
                          filtersActive()
                            ? "No orders match"
                            : "No orders yet"
                        }
                        body={
                          filtersActive()
                            ? "Try a different search or status. Clear the filters to see every order."
                            : "Orders appear here after a checkout. This list is newest first."
                        }
                        actionLabel={filtersActive() ? "" : "Back to overview"}
                        actionHref="/admin"
                      />
                      <Show when={filtersActive()}>
                        <button
                          id={style.clearEmptyButton}
                          type="button"
                          onClick={clearFilters}
                        >
                          Clear filters
                        </button>
                      </Show>
                    </div>
                  }
                >
                  <AdminTable
                    label="Orders"
                    head={
                      <tr>
                        <th scope="col">Order</th>
                        <th scope="col">Customer</th>
                        <th scope="col" data-align="right">
                          Total
                        </th>
                        <th scope="col">Payment</th>
                        <th scope="col">Status</th>
                        <th scope="col">Action</th>
                      </tr>
                    }
                  >
                    <For each={current().items}>
                      {(order) => <AdminOrderRow order={order} />}
                    </For>
                  </AdminTable>
                </Show>

                <Show when={current().total > 0}>
                  <AdminPagination
                    total={current().total}
                    page={current().page}
                    pageSize={current().pageSize}
                    totalPages={current().totalPages}
                    label="orders"
                    onPage={setPage}
                    onLoadMore={loadMore}
                  />
                </Show>
              </div>
            )}
          </Show>
        </Loading>
      </div>
    </Errored>
  );
}
