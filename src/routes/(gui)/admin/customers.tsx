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
import { AdminCustomerRow } from "../../../components/admin/AdminCustomerRow";
import { AdminPageHeader } from "../../../components/admin/AdminPageHeader";
import { AdminPagination } from "../../../components/admin/AdminPagination";
import { AdminReadFallback } from "../../../components/admin/AdminReadFallback";
import { AdminTable } from "../../../components/admin/AdminTable";
import { AdminTableSkeleton } from "../../../components/admin/AdminTableSkeleton";
import { EmptyState } from "../../../components/shop/EmptyState";
import { createAdminPager, type AdminPager } from "../../../lib/admin/viewport";
import { listAdminCustomers } from "../../../server/shop/functions";
import style from "../../../styles/pages/(gui)/admin/customers.module.css";
import type { AdminAccessFailure, AdminCustomerView, AdminReadResult } from "../../../lib/shop/contract";
import type { JSX } from "@solidjs/web";

export default function AdminCustomersPage(): JSX.Element {
  const [page, setPage]: Signal<number> = createSignal<number>(1);
  const { baseSize, pageSize, loadMore, reset: resetLoadMore }: AdminPager = createAdminPager();

  const customers: SourceAccessor<AdminReadResult<AdminCustomerView[]>> = createMemo<AdminReadResult<AdminCustomerView[]>>(() => listAdminCustomers());

  const data: () => AdminCustomerView[] | undefined = () => {
    const result: AdminReadResult<AdminCustomerView[]> = customers();
    return result.ok ? result.data : undefined;
  };

  const failure: () => AdminAccessFailure | undefined = () => {
    const result: AdminReadResult<AdminCustomerView[]> = customers();
    return result.ok ? undefined : result;
  };

  const total: () => number = () => data()?.length ?? 0;
  const totalPages: () => number = () => Math.max(1, Math.ceil(total() / pageSize()));
  const currentPage: () => number = () => Math.min(page(), totalPages());
  const pageItems: () => AdminCustomerView[] = () =>
    (data() ?? []).slice(
      (currentPage() - 1) * pageSize(),
      currentPage() * pageSize(),
    );

  const retry: () => Promise<AdminReadResult<AdminCustomerView[]>> = () => refresh(customers);

  createEffect<number>(
    () => baseSize(),
    () => {
      resetLoadMore();
      setPage(1);
    },
  );

  return (
    <Errored
      fallback={(_error, reset) => (
        <div id={style.customersPage}>
          <EmptyState
            icon="search"
            title="Could not load the customers"
            body="The customer list did not load. Check your connection and try again."
            actionLabel="Try again"
            onAction={reset}
          />
        </div>
      )}
    >
      <div id={style.customersPage}>
        <Loading
          fallback={
            <div id={style.customersContent}>
              <AdminPageHeader
                eyebrow="Customers"
                title="Customers"
                meta="Loading the customer list and derived order figures…"
              />

              <p id={style.customersNote}>
                Total value counts Completed orders only. Cancelled orders
                still count as orders. The latest submitted contact wins.
              </p>

              <AdminTableSkeleton />
            </div>
          }
        >
          <Show when={failure()}>
            {(result) => (
              <AdminReadFallback
                result={result()}
                onRetry={retry}
                title="Could not load the customers"
              />
            )}
          </Show>

          <Show when={data()}>
            {(_current) => (
              <div id={style.customersContent}>
                <AdminPageHeader
                  eyebrow="Customers"
                  title="Customers"
                  meta={`${total()} customers · derived from orders by normalised email`}
                />

                <p id={style.customersNote}>
                  Total value counts Completed orders only. Cancelled orders
                  still count as orders. The latest submitted contact wins.
                </p>

                <Show
                  when={total() > 0}
                  fallback={
                    <EmptyState
                      icon="search"
                      title="No customers yet"
                      body="Customers are derived from saved orders. They appear after the first checkout."
                      actionLabel="Back to overview"
                      actionHref="/admin"
                    />
                  }
                >
                  <AdminTable
                    label="Customers"
                    head={
                      <tr>
                        <th scope="col">Customer</th>
                        <th scope="col">Contact</th>
                        <th scope="col" data-align="right">
                          Orders
                        </th>
                        <th scope="col" data-align="right">
                          Completed total
                        </th>
                      </tr>
                    }
                  >
                    <For each={pageItems()}>
                      {(customer) => (
                        <AdminCustomerRow customer={customer} />
                      )}
                    </For>
                  </AdminTable>
                </Show>

                <Show when={total() > 0}>
                  <AdminPagination
                    total={total()}
                    page={currentPage()}
                    pageSize={pageSize()}
                    totalPages={totalPages()}
                    label="customers"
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
