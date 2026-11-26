import {
  createMemo,
  createSignal,
  Errored,
  For,
  Loading,
  refresh,
  Show,
} from "solid-js";
import type { Signal, SourceAccessor } from "solid-js";
import { useNavigate, useParams } from "@solidjs/router";
import type { Navigator } from "@solidjs/router";
import { AdminButton } from "../../../../components/admin/AdminButton";
import { AdminPageHeader } from "../../../../components/admin/AdminPageHeader";
import { AdminReadFallback } from "../../../../components/admin/AdminReadFallback";
import { AdminTable } from "../../../../components/admin/AdminTable";
import { AdminTimeline } from "../../../../components/admin/AdminTimeline";
import { ConfirmDialog } from "../../../../components/admin/ConfirmDialog";
import { Toast, type ToastMessage, type ToastTone } from "../../../../components/admin/Toast";
import { EmptyState } from "../../../../components/shop/EmptyState";
import { InlineBanner, type InlineBannerTone } from "../../../../components/shop/InlineBanner";
import { LoadingState } from "../../../../components/shop/LoadingState";
import { StatusBadge } from "../../../../components/shop/StatusBadge";
import { PAYMENT_METHOD_LABELS } from "../../../../lib/shop/contract";
import type { AdminAccessFailure, AdminOrderDetail, AdminOrderStatusResult, AdminReadResult, OrderStatus } from "../../../../lib/shop/contract";
import {
  formatAdminDate,
  orderStatusTone,
} from "../../../../lib/admin/format";
import { formatPeso } from "../../../../lib/shop/format";
import {
  cancelOrder,
  getAdminOrder,
  updateOrderStatus,
} from "../../../../server/shop/functions";
import style from "../../../../styles/pages/(gui)/admin/orders/[id].module.css";
import type { JSX } from "@solidjs/web";

type Banner = {
  tone: InlineBannerTone;
  title: string;
  message: string;
};

function staleMessage(status: OrderStatus | null): string {
  return status
    ? `It is ${status} now. Refresh to see the current status before saving.`
    : "It is now in a different state. Refresh to see the current status before saving.";
}

export default function AdminOrderDetailPage(): JSX.Element {
  const params: { id: string } = useParams<{ id: string }>();
  const navigate: Navigator = useNavigate();

  const order: SourceAccessor<AdminReadResult<AdminOrderDetail | null>> = createMemo<AdminReadResult<AdminOrderDetail | null>>(() => getAdminOrder(params.id));

  const [banner, setBanner]: Signal<Banner | undefined> = createSignal<Banner>();
  const [toast, setToast]: Signal<ToastMessage | undefined> = createSignal<ToastMessage>();
  const [transitionPending, setTransitionPending]: Signal<boolean> = createSignal<boolean>(false);
  const [cancelOpen, setCancelOpen]: Signal<boolean> = createSignal<boolean>(false);
  const [cancelPending, setCancelPending]: Signal<boolean> = createSignal<boolean>(false);

  const data: () => AdminOrderDetail | null | undefined = () => {
    const result: AdminReadResult<AdminOrderDetail | null> = order();
    return result.ok ? result.data : undefined;
  };

  const failure: () => AdminAccessFailure | undefined = () => {
    const result: AdminReadResult<AdminOrderDetail | null> = order();
    return result.ok ? undefined : result;
  };

  const missing: () => boolean = () => {
    const result: AdminReadResult<AdminOrderDetail | null> = order();
    return result.ok && result.data === null;
  };

  const retry: () => Promise<AdminReadResult<AdminOrderDetail | null>> = () => refresh(order);

  const showToast: (message: string, tone?: ToastTone) => void = (message: string, tone: ToastTone = "success") => {
    setToast({ message, tone });
  };

  const advance: () => Promise<void> = async () => {
    const current: AdminOrderDetail | null | undefined = data();
    if (!current || !current.nextStatus || transitionPending()) return;

    setTransitionPending(true);
    setBanner(undefined);

    try {
      const result: AdminOrderStatusResult = await updateOrderStatus({
        orderId: current.id,
        status: current.nextStatus,
      });

      if (result.ok) {
        refresh(order);
        showToast(`Order updated to ${result.order.status}.`);
        return;
      }

      if (result.code === "unauthorized") {
        navigate("/admin/login?expired=1");
        return;
      }

      if (result.code === "stale" || result.code === "invalid-transition") {
        setBanner({
          tone: "critical",
          title: "This order already moved on",
          message: staleMessage(result.currentStatus),
        });
        refresh(order);
        return;
      }

      setBanner({
        tone: "critical",
        title: "Could not save",
        message: result.message,
      });
    } catch {
      setBanner({
        tone: "critical",
        title: "Could not save",
        message: "The order service is unavailable. Try again in a moment.",
      });
    } finally {
      setTransitionPending(false);
    }
  };

  const cancel: () => Promise<void> = async () => {
    const current: AdminOrderDetail | null | undefined = data();
    if (!current || cancelPending()) return;

    setCancelPending(true);
    setBanner(undefined);

    try {
      const result: AdminOrderStatusResult = await cancelOrder(current.id);

      if (result.ok) {
        setCancelOpen(false);
        refresh(order);
        showToast("Order cancelled.");
        return;
      }

      if (result.code === "unauthorized") {
        navigate("/admin/login?expired=1");
        return;
      }

      if (result.code === "stale" || result.code === "invalid-transition") {
        setCancelOpen(false);
        setBanner({
          tone: "critical",
          title: "This order already moved on",
          message: staleMessage(result.currentStatus),
        });
        refresh(order);
        return;
      }

      setCancelOpen(false);
      setBanner({
        tone: "critical",
        title: "Could not cancel the order",
        message: result.message,
      });
    } catch {
      setCancelOpen(false);
      setBanner({
        tone: "critical",
        title: "Could not cancel the order",
        message: "The order service is unavailable. Try again in a moment.",
      });
    } finally {
      setCancelPending(false);
    }
  };

  return (
    <Errored
      fallback={(_error, reset) => (
        <div id={style.orderDetailPage}>
          <EmptyState
            icon="search"
            title="Could not load the order"
            body="The order did not load. Check your connection and try again."
            actionLabel="Try again"
            onAction={reset}
          />
        </div>
      )}
    >
      <div id={style.orderDetailPage}>
        <Loading fallback={<LoadingState label="Loading order" />}>
          <Show when={failure()}>
            {(result) => (
              <AdminReadFallback
                result={result()}
                onRetry={retry}
                title="Could not load the order"
              />
            )}
          </Show>

          <Show when={missing()}>
            <EmptyState
              icon="search"
              title="Order not found"
              body="This order no longer exists, or its id is malformed."
              actionLabel="Back to orders"
              actionHref="/admin/orders"
            />
          </Show>

          <Show when={data()}>
            {(current) => (
              <div id={style.orderDetailContent}>
                <AdminPageHeader
                  eyebrow="Orders / Detail"
                  title={current().orderNumber}
                  meta={`Placed ${formatAdminDate(current().createdAt)} · ${
                    PAYMENT_METHOD_LABELS[current().paymentMethod]
                  } · ${current().itemCount} ${
                    current().itemCount === 1 ? "item" : "items"
                  }`}
                >
                  <AdminButton href="/admin/orders" variant="quiet">
                    Back to orders
                  </AdminButton>
                </AdminPageHeader>

                <Show when={banner()}>
                  {(value) => (
                    <InlineBanner
                      tone={value().tone}
                      title={value().title}
                      message={value().message}
                    />
                  )}
                </Show>

                <section id={style.statusBand} aria-labelledby={style.statusHeading}>
                  <div id={style.statusSummary}>
                    <h2 id={style.statusHeading}>Status</h2>
                    <StatusBadge
                      label={current().status}
                      tone={orderStatusTone(current().status)}
                    />
                    <Show when={current().cancelledAt}>
                      {(at) => (
                        <p id={style.cancelledNote}>
                          Cancelled {formatAdminDate(at())}
                        </p>
                      )}
                    </Show>
                  </div>
                  <AdminTimeline steps={current().timeline} />
                </section>

                <div id={style.detailLayout}>
                  <div id={style.detailMain}>
                    <section id={style.itemsSection} aria-labelledby={style.itemsHeading}>
                      <h2 id={style.itemsHeading}>Items</h2>
                      <AdminTable
                        label="Order items"
                        head={
                          <tr>
                            <th scope="col">Item</th>
                            <th scope="col" data-align="right">
                              Qty
                            </th>
                            <th scope="col" data-align="right">
                              Unit price
                            </th>
                            <th scope="col" data-align="right">
                              Line total
                            </th>
                          </tr>
                        }
                      >
                        <For
                          each={current().items}
                          keyed={(item) =>
                            item.productId ?? `${item.name}:${item.unitPriceCents}`
                          }
                        >
                          {(item) => (
                            <tr id={style.itemRow}>
                              <td>{item().name}</td>
                              <td data-align="right">{item().quantity}</td>
                              <td data-align="right">
                                {formatPeso(item().unitPriceCents)}
                              </td>
                              <td data-align="right">
                                {formatPeso(item().lineTotalCents)}
                              </td>
                            </tr>
                          )}
                        </For>
                      </AdminTable>

                      <dl id={style.totalsList}>
                        <div id={style.totalRow}>
                          <dt>Subtotal</dt>
                          <dd>{formatPeso(current().subtotalCents)}</dd>
                        </div>
                        <div id={style.totalRowFinal}>
                          <dt>Total</dt>
                          <dd>{formatPeso(current().totalCents)}</dd>
                        </div>
                      </dl>
                    </section>

                    <section
                      id={style.customerCard}
                      aria-labelledby={style.customerHeading}
                    >
                      <h2 id={style.customerHeading}>Customer</h2>
                      <dl id={style.customerList}>
                        <div>
                          <dt>Name</dt>
                          <dd>{current().customer.name}</dd>
                        </div>
                        <div>
                          <dt>Email</dt>
                          <dd>{current().customer.email}</dd>
                        </div>
                        <div>
                          <dt>Contact</dt>
                          <dd>{current().customer.contact}</dd>
                        </div>
                        <div>
                          <dt>Address</dt>
                          <dd>{current().customer.address}</dd>
                        </div>
                        <Show when={current().notes}>
                          {(notes) => (
                            <div>
                              <dt>Notes</dt>
                              <dd>{notes()}</dd>
                            </div>
                          )}
                        </Show>
                      </dl>
                    </section>
                  </div>

                  <aside id={style.updateCard} aria-labelledby={style.updateHeading}>
                    <h2 id={style.updateHeading}>Update order</h2>
                    <div id={style.updateStatus}>
                      <p id={style.updateLabel}>Current status</p>
                      <StatusBadge
                        label={current().status}
                        tone={orderStatusTone(current().status)}
                      />
                    </div>

                    <Show
                      when={current().nextStatus}
                      fallback={
                        <p id={style.finalNote}>
                          This order is final. No further status changes are
                          available.
                        </p>
                      }
                    >
                      {(next) => (
                        <AdminButton
                          variant="primary"
                          pending={transitionPending()}
                          onClick={() => {
                            void advance();
                          }}
                        >
                          Advance to {next()}
                        </AdminButton>
                      )}
                    </Show>

                    <Show
                      when={current().canCancel}
                      fallback={
                        <Show
                          when={current().status === "Shipped"}
                          fallback={
                            <p id={style.cancelBlocked}>
                              Cancellation is unavailable for this order.
                            </p>
                          }
                        >
                          <p id={style.cancelBlocked}>
                            Cancellation unavailable after dispatch.
                          </p>
                        </Show>
                      }
                    >
                      <AdminButton
                        variant="destructive"
                        onClick={() => setCancelOpen(true)}
                      >
                        Cancel order
                      </AdminButton>
                      <p id={style.cancelNote}>
                        You can cancel this order while it is Pending or
                        Confirmed. Cancelling restocks the items once.
                      </p>
                    </Show>

                    <p id={style.updateNote}>
                      Statuses move one step at a time. The server rejects
                      skipped or stale transitions.
                    </p>
                  </aside>
                </div>
              </div>
            )}
          </Show>
        </Loading>

        <Show when={cancelOpen()}>
          <ConfirmDialog
            title="Cancel this order?"
            message="Cancelling restores the stock for every item in this order. This cannot be undone."
            note="The order stays in the list with a Cancelled status."
            confirmLabel="Cancel order"
            tone="critical"
            pending={cancelPending()}
            onConfirm={() => {
              void cancel();
            }}
            onCancel={() => setCancelOpen(false)}
          />
        </Show>

        <Show when={toast()}>
          {(value) => (
            <Toast
              message={value().message}
              tone={value().tone}
              onDismiss={() => setToast(undefined)}
            />
          )}
        </Show>
      </div>
    </Errored>
  );
}
