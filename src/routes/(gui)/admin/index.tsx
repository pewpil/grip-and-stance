import { createMemo, createSignal, Errored, For, Loading, onSettled, refresh, Show } from "solid-js";
import type { Signal, SourceAccessor } from "solid-js";
import { AdminButton } from "../../../components/admin/AdminButton";
import { AdminPageHeader } from "../../../components/admin/AdminPageHeader";
import { AdminReadFallback } from "../../../components/admin/AdminReadFallback";
import { AdminTable } from "../../../components/admin/AdminTable";
import { AdminOrderRow } from "../../../components/admin/AdminOrderRow";
import { StatCard } from "../../../components/admin/StatCard";
import { EmptyState } from "../../../components/shop/EmptyState";
import { LoadingState } from "../../../components/shop/LoadingState";
import { formatAdminDay } from "../../../lib/admin/format";
import { formatPeso } from "../../../lib/shop/format";
import { getAdminOverview } from "../../../server/shop/functions";
import style from "../../../styles/pages/(gui)/admin/index.module.css";
import type { AdminAccessFailure, AdminOverview, AdminReadResult } from "../../../lib/shop/contract";
import type { JSX } from "@solidjs/web";

export default function AdminOverviewPage(): JSX.Element {
  const overview: SourceAccessor<AdminReadResult<AdminOverview>> = createMemo<AdminReadResult<AdminOverview>>(() => getAdminOverview());
  const [eyebrow, setEyebrow]: Signal<string> = createSignal<string>("Overview");

  onSettled(() => {
    setEyebrow(`Overview / ${formatAdminDay(new Date().toISOString())}`);
  });

  const data: () => AdminOverview | undefined = () => {
    const result: AdminReadResult<AdminOverview> = overview();
    return result.ok ? result.data : undefined;
  };

  const failure: () => AdminAccessFailure | undefined = () => {
    const result: AdminReadResult<AdminOverview> = overview();
    return result.ok ? undefined : result;
  };

  const retry: () => Promise<AdminReadResult<AdminOverview>> = () => refresh(overview);

  return (
    <div id={style.overviewPage}>
      <AdminPageHeader
        eyebrow={eyebrow()}
        title="Overview"
        meta="Manual refresh · figures update when this page loads"
      >
        <AdminButton href="/admin/products/new" variant="primary">
          Add product
        </AdminButton>
        <AdminButton href="/admin/orders" variant="secondary">
          View all orders
        </AdminButton>
      </AdminPageHeader>

      <Errored
        fallback={(_error, reset) => (
          <section id={style.overviewError} aria-label="Overview error">
            <h2 id={style.overviewErrorTitle}>Could not load the overview</h2>
            <p id={style.overviewErrorBody}>
              The dashboard data did not load. Check your connection and try
              again.
            </p>
            <AdminButton variant="secondary" onClick={reset}>
              Try again
            </AdminButton>
          </section>
        )}
      >
        <Loading fallback={<LoadingState label="Loading overview" />}>
          <Show when={failure()}>
            {(result) => (
              <AdminReadFallback result={result()} onRetry={retry} />
            )}
          </Show>

          <Show when={data()}>
            {(current) => (
              <div id={style.overviewContent}>
                <section id={style.statsGrid} aria-label="Shop figures">
                  <StatCard
                    label="Total products"
                    value={String(current().totalProducts)}
                    meta="All records, including inactive"
                  />
                  <StatCard
                    label="Total orders"
                    value={String(current().totalOrders)}
                    meta="All saved orders"
                  />
                  <StatCard
                    label="Pending"
                    value={String(current().pendingOrders)}
                    meta="Awaiting confirmation"
                  />
                  <StatCard
                    label="Completed"
                    value={String(current().completedOrders)}
                    meta="Completed only"
                  />
                  <StatCard
                    label="Total customers"
                    value={String(current().totalCustomers)}
                    meta="Unique normalised emails"
                  />
                  <StatCard
                    label="Total sales"
                    value={formatPeso(current().totalSalesCents)}
                    meta="Completed orders only"
                    mono
                  />
                </section>

                <section id={style.recentSection} aria-labelledby={style.recentHeading}>
                  <div id={style.recentHeader}>
                    <div>
                      <h2 id={style.recentHeading}>Recent orders</h2>
                      <p id={style.recentMeta}>
                        Showing {current().recentOrders.length} most recent
                        orders
                      </p>
                    </div>
                    <a id={style.viewAllLink} href="/admin/orders">
                      View all orders
                      <span aria-hidden="true"> →</span>
                    </a>
                  </div>

                  <Show
                    when={current().recentOrders.length > 0}
                    fallback={
                      <EmptyState
                        icon="bag"
                        title="No orders yet"
                        body="Orders appear here after a checkout. The most recent five stay in view."
                        actionLabel=""
                      />
                    }
                  >
                    <AdminTable
                      label="Five most recent orders"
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
                      <For each={current().recentOrders}>
                        {(order) => <AdminOrderRow order={order} />}
                      </For>
                    </AdminTable>
                  </Show>
                </section>
              </div>
            )}
          </Show>
        </Loading>
      </Errored>
    </div>
  );
}
