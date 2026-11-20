import { createMemo, Errored, Loading, refresh, Show } from "solid-js";
import type { SourceAccessor } from "solid-js";
import { useParams } from "@solidjs/router";
import { AdminButton } from "../../../../components/admin/AdminButton";
import { AdminPageHeader } from "../../../../components/admin/AdminPageHeader";
import { AdminReadFallback } from "../../../../components/admin/AdminReadFallback";
import { ProductForm } from "../../../../components/admin/ProductForm";
import { EmptyState } from "../../../../components/shop/EmptyState";
import { LoadingState } from "../../../../components/shop/LoadingState";
import {
  getAdminProduct,
  listAdminCategories,
} from "../../../../server/shop/functions";
import style from "../../../../styles/pages/(gui)/admin/products/[id].module.css";
import type { AdminAccessFailure, AdminCategoryView, AdminProductView, AdminReadResult } from "../../../../lib/shop/contract";
import type { JSX } from "@solidjs/web";

export default function AdminProductFormPage(): JSX.Element {
  const params: { id: string } = useParams<{ id: string }>();

  const editing: () => boolean = () => {
    const id: string = params.id;
    return id.length > 0 && id !== "new";
  };

  const product: SourceAccessor<AdminReadResult<AdminProductView | null>> = createMemo<AdminReadResult<AdminProductView | null>>(() =>
    editing()
      ? getAdminProduct(params.id)
      : Promise.resolve<AdminReadResult<AdminProductView | null>>({
          ok: true,
          data: null,
        }),
  );

  const categories: SourceAccessor<AdminReadResult<AdminCategoryView[]>> = createMemo<AdminReadResult<AdminCategoryView[]>>(() => listAdminCategories());

  const failure: () => AdminAccessFailure | undefined = () => {
    const productResult: AdminReadResult<AdminProductView | null> = product();
    if (!productResult.ok) return productResult;
    const categoryResult: AdminReadResult<AdminCategoryView[]> = categories();
    return categoryResult.ok ? undefined : categoryResult;
  };

  const loaded: () => { product: AdminProductView | null; categories: AdminCategoryView[]; } | undefined = () => {
    const productResult: AdminReadResult<AdminProductView | null> = product();
    const categoryResult: AdminReadResult<AdminCategoryView[]> = categories();
    if (!productResult.ok || !categoryResult.ok) return undefined;
    return { product: productResult.data, categories: categoryResult.data };
  };

  const missing: () => boolean = () => {
    const result: AdminReadResult<AdminProductView | null> = product();
    return result.ok && editing() && result.data === null;
  };

  const retry: () => void = () => {
    refresh(product);
    refresh(categories);
  };

  const formMeta: (productValue: AdminProductView | null) => string = (productValue: AdminProductView | null) =>
    editing() && productValue
      ? `${productValue.name} · ${productValue.sku}`
      : "Add a product to the shared catalogue.";

  return (
    <Errored
      fallback={(_error, reset) => (
        <div id={style.formPage}>
          <EmptyState
            icon="search"
            title="Could not load the product"
            body="The product did not load. Check your connection and try again."
            actionLabel="Try again"
            onAction={reset}
          />
        </div>
      )}
    >
      <div id={style.formPage}>
        <Loading fallback={<LoadingState label="Loading product" />}>
          <Show when={failure()}>
            {(result) => (
              <AdminReadFallback
                result={result()}
                onRetry={retry}
                title="Could not load the product"
              />
            )}
          </Show>

          <Show when={missing()}>
            <EmptyState
              icon="search"
              title="Product not found"
              body="This product no longer exists. It may have been deleted from another session."
              actionLabel="Back to products"
              actionHref="/admin/products"
            />
          </Show>

          <Show when={loaded()}>
            {(current) => (
              <Show when={current().product?.id ?? "new"} keyed={true}>
                {(_key) => (
                  <div id={style.formContent}>
                    <AdminPageHeader
                      eyebrow={editing() ? "Products / Edit" : "Products / New"}
                      title={editing() ? "Edit product" : "New product"}
                      meta={formMeta(current().product)}
                    >
                      <AdminButton href="/admin/products" variant="quiet">
                        Back to products
                      </AdminButton>
                    </AdminPageHeader>

                    <ProductForm
                      initial={current().product}
                      categories={current().categories}
                      mode={editing() ? "edit" : "create"}
                    />
                  </div>
                )}
              </Show>
            )}
          </Show>
        </Loading>
      </div>
    </Errored>
  );
}
