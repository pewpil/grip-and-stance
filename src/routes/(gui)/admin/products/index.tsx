import {
  createEffect,
  createMemo,
  createSignal,
  Errored,
  For,
  Loading,
  onSettled,
  refresh,
  Show,
} from "solid-js";
import type { Signal, SourceAccessor } from "solid-js";
import { useLocation, useNavigate } from "@solidjs/router";
import type { Location, Navigator } from "@solidjs/router";
import { AdminButton } from "../../../../components/admin/AdminButton";
import { AdminFilterBar } from "../../../../components/admin/AdminFilterBar";
import { AdminPageHeader } from "../../../../components/admin/AdminPageHeader";
import { AdminPagination } from "../../../../components/admin/AdminPagination";
import { AdminProductRow } from "../../../../components/admin/AdminProductRow";
import { AdminReadFallback } from "../../../../components/admin/AdminReadFallback";
import { AdminSearchField } from "../../../../components/admin/AdminSearchField";
import { AdminSelect } from "../../../../components/admin/AdminSelect";
import type { AdminSelectOption } from "../../../../components/admin/AdminSelect";
import { AdminTable } from "../../../../components/admin/AdminTable";
import { AdminTableSkeleton } from "../../../../components/admin/AdminTableSkeleton";
import { Toast, type ToastMessage, type ToastTone } from "../../../../components/admin/Toast";
import { EmptyState } from "../../../../components/shop/EmptyState";
import { createAdminPager, type AdminPager } from "../../../../lib/admin/viewport";
import {
  listAdminCategories,
  listAdminProducts,
} from "../../../../server/shop/functions";
import { ADMIN_PRODUCT_STATUSES } from "../../../../lib/shop/contract";
import type { AdminAccessFailure, AdminCategoryView, AdminProductListResult, AdminProductStatus, AdminReadResult } from "../../../../lib/shop/contract";
import style from "../../../../styles/pages/(gui)/admin/products/index.module.css";
import type { JSX } from "@solidjs/web";

const statusOptions: readonly AdminSelectOption[] = [
  { value: "all", label: "All statuses" },
  { value: "active", label: "Active" },
  { value: "inactive", label: "Inactive" },
  { value: "out-of-stock", label: "Out of stock" },
];

function isAdminProductStatus(value: string): value is AdminProductStatus {
  return ADMIN_PRODUCT_STATUSES.some((status) => status === value);
}

export default function AdminProductsPage(): JSX.Element {
  const navigate: Navigator = useNavigate();
  const location: Location<{ toast?: string }> = useLocation<{ toast?: string }>();

  const [queryDraft, setQueryDraft]: Signal<string> = createSignal<string>("");
  const [query, setQuery]: Signal<string> = createSignal<string>("");
  const [categoryId, setCategoryId]: Signal<string> = createSignal<string>("");
  const [status, setStatus]: Signal<AdminProductStatus> = createSignal<AdminProductStatus>("all");
  const [page, setPage]: Signal<number> = createSignal<number>(1);
  const { baseSize, pageSize, loadMore, reset: resetLoadMore }: AdminPager = createAdminPager();

  const [toast, setToast]: Signal<ToastMessage | undefined> = createSignal<ToastMessage>();

  const products: SourceAccessor<AdminReadResult<AdminProductListResult>> = createMemo<AdminReadResult<AdminProductListResult>>(() =>
    listAdminProducts({
      ...(query().trim().length > 0 ? { search: query().trim() } : {}),
      ...(categoryId().length > 0 ? { categoryId: categoryId() } : {}),
      status: status(),
      page: page(),
      pageSize: pageSize(),
    }),
  );

  const categories: SourceAccessor<AdminReadResult<AdminCategoryView[]>> = createMemo<AdminReadResult<AdminCategoryView[]>>(() => listAdminCategories());

  const data: () => AdminProductListResult | undefined = () => {
    const result: AdminReadResult<AdminProductListResult> = products();
    return result.ok ? result.data : undefined;
  };

  const failure: () => AdminAccessFailure | undefined = () => {
    const result: AdminReadResult<AdminProductListResult> = products();
    return result.ok ? undefined : result;
  };

  const categoryList: () => readonly AdminCategoryView[] = (): readonly AdminCategoryView[] => {
    const result: AdminReadResult<AdminCategoryView[]> = categories();
    return result.ok ? result.data : [];
  };

  const retry: () => void = () => {
    refresh(products);
    refresh(categories);
  };

  const showToast: (message: string, tone?: ToastTone) => void = (message: string, tone: ToastTone = "success") => {
    setToast({ message, tone });
  };

  createEffect<number>(
    () => baseSize(),
    () => {
      resetLoadMore();
      setPage(1);
    },
  );

  onSettled(() => {
    const state: Readonly<Partial<{ toast?: string }>> | null = location.state;
    if (state?.toast) {
      showToast(state.toast);
      navigate(`${location.pathname}${location.search}`, {
        replace: true,
        scroll: false,
        state: {},
      });
    }
  });

  const filtersActive: () => boolean = () =>
    queryDraft().trim().length > 0 ||
    query().trim().length > 0 ||
    categoryId().length > 0 ||
    status() !== "all";

  const commitSearch: () => void = () => {
    setQuery(queryDraft());
    setPage(1);
    resetLoadMore();
  };

  const clearFilters: () => void = () => {
    setQueryDraft("");
    setQuery("");
    setCategoryId("");
    setStatus("all");
    setPage(1);
    resetLoadMore();
  };

  return (
    <Errored
      fallback={(_error, reset) => (
        <div id={style.productsPage}>
          <EmptyState
            icon="search"
            title="Could not load the products"
            body="The product list did not load. Check your connection and try again."
            actionLabel="Try again"
            onAction={reset}
          />
        </div>
      )}
    >
      <div id={style.productsPage}>
        <Loading
          fallback={
            <div id={style.productsContent}>
              <AdminPageHeader
                eyebrow="Products"
                title="Products"
                meta="Loading products, statuses, and stock…"
              />

              <div id={style.productsFilterRow}>
                <div id={style.productsFilterBar}>
                  <AdminFilterBar
                    label="Filter products"
                    canClear={filtersActive()}
                    onClear={clearFilters}
                  >
                    <AdminSearchField
                      label="Search products"
                      placeholder="Search products"
                      value={queryDraft()}
                      onInput={setQueryDraft}
                      onCommit={commitSearch}
                    />
                    <AdminSelect
                      label="Category"
                      value={categoryId()}
                      options={[{ value: "", label: "All categories" }]}
                      onChange={(value) => {
                        setCategoryId(value);
                        setPage(1);
                        resetLoadMore();
                      }}
                    />
                    <AdminSelect
                      label="Status"
                      value={status()}
                      options={statusOptions}
                      onChange={(value) => {
                        if (!isAdminProductStatus(value)) return;
                        setStatus(value);
                        setPage(1);
                        resetLoadMore();
                      }}
                    />
                  </AdminFilterBar>
                </div>

                <div id={style.productsAddAction}>
                  <AdminButton href="/admin/products/new" variant="primary">
                    Add product
                  </AdminButton>
                </div>
              </div>

              <AdminTableSkeleton />
            </div>
          }
        >
          <Show when={failure()}>
            {(result) => (
              <AdminReadFallback
                result={result()}
                onRetry={retry}
                title="Could not load the products"
              />
            )}
          </Show>

          <Show when={data()}>
            {(current) => (
              <div id={style.productsContent}>
                <AdminPageHeader
                  eyebrow="Products"
                  title="Products"
                  meta={`${current().totals.total} products · ${current().totals.active} active · ${current().totals.inactive} inactive · ${current().totals.outOfStock} out of stock`}
                />

                <div id={style.productsFilterRow}>
                  <div id={style.productsFilterBar}>
                    <AdminFilterBar
                      label="Filter products"
                      canClear={filtersActive()}
                      onClear={clearFilters}
                    >
                      <AdminSearchField
                        label="Search products"
                        placeholder="Search products"
                        value={queryDraft()}
                        onInput={setQueryDraft}
                        onCommit={commitSearch}
                      />
                      <AdminSelect
                        label="Category"
                        value={categoryId()}
                        options={[
                          { value: "", label: "All categories" },
                          ...categoryList().map((category) => ({
                            value: category.id,
                            label: category.name,
                          })),
                        ]}
                        onChange={(value) => {
                          setCategoryId(value);
                          setPage(1);
                          resetLoadMore();
                        }}
                      />
                      <AdminSelect
                        label="Status"
                        value={status()}
                        options={statusOptions}
                        onChange={(value) => {
                          if (!isAdminProductStatus(value)) return;
                          setStatus(value);
                          setPage(1);
                          resetLoadMore();
                        }}
                      />
                    </AdminFilterBar>
                  </div>

                  <div id={style.productsAddAction}>
                    <AdminButton href="/admin/products/new" variant="primary">
                      Add product
                    </AdminButton>
                  </div>
                </div>

                <Show
                  when={current().items.length > 0}
                  fallback={
                    <div id={style.productsEmpty}>
                      <EmptyState
                        icon="search"
                        title={
                          filtersActive()
                            ? "No products match"
                            : "No products yet"
                        }
                        body={
                          filtersActive()
                            ? "Try a different search, category, or status. Clear the filters to see every product."
                            : "Add the first product to the shared catalogue."
                        }
                        actionLabel=""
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
                    label="Products"
                    head={
                      <tr>
                        <th scope="col" colspan={2}>
                          Product
                        </th>
                        <th scope="col">Category</th>
                        <th scope="col" data-align="right">
                          Price
                        </th>
                        <th scope="col" data-align="right">
                          Stock
                        </th>
                        <th scope="col">Status</th>
                        <th scope="col">Action</th>
                      </tr>
                    }
                  >
                    <For each={current().items}>
                      {(product) => <AdminProductRow product={product} />}
                    </For>
                  </AdminTable>
                </Show>

                <Show when={current().total > 0}>
                  <AdminPagination
                    total={current().total}
                    page={current().page}
                    pageSize={current().pageSize}
                    totalPages={current().totalPages}
                    label="products"
                    onPage={setPage}
                    onLoadMore={loadMore}
                  />
                </Show>
              </div>
            )}
          </Show>
        </Loading>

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
