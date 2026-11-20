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
import { useNavigate } from "@solidjs/router";
import { AdminButton } from "../../../components/admin/AdminButton";
import { AdminFilterBar } from "../../../components/admin/AdminFilterBar";
import { AdminFormField } from "../../../components/admin/AdminFormField";
import { AdminPageHeader } from "../../../components/admin/AdminPageHeader";
import { AdminCategoryRow } from "../../../components/admin/AdminCategoryRow";
import { AdminReadFallback } from "../../../components/admin/AdminReadFallback";
import { AdminSearchField } from "../../../components/admin/AdminSearchField";
import { AdminTable } from "../../../components/admin/AdminTable";
import { AdminTableSkeleton } from "../../../components/admin/AdminTableSkeleton";
import { ConfirmDialog } from "../../../components/admin/ConfirmDialog";
import { Toast, type ToastTone } from "../../../components/admin/Toast";
import { EmptyState } from "../../../components/shop/EmptyState";
import type { AdminCategoryView } from "../../../lib/shop/contract";
import { adminCategoryInputSchema } from "../../../lib/shop/contract";
import {
  createCategory,
  deleteCategory,
  listAdminCategories,
  updateCategory,
} from "../../../server/shop/functions";
import style from "../../../styles/pages/(gui)/admin/categories.module.css";

export default function AdminCategoriesPage() {
  const navigate = useNavigate();

  const [queryDraft, setQueryDraft] = createSignal("");
  const [query, setQuery] = createSignal("");

  const [toast, setToast] = createSignal<{ message: string; tone: ToastTone }>();
  const [editorOpen, setEditorOpen] = createSignal(false);
  const [editingCategory, setEditingCategory] = createSignal<AdminCategoryView>();
  const [nameDraft, setNameDraft] = createSignal("");
  const [nameError, setNameError] = createSignal("");
  const [dialogError, setDialogError] = createSignal("");
  const [saving, setSaving] = createSignal(false);
  const [deleteTarget, setDeleteTarget] = createSignal<AdminCategoryView>();
  const [blockedTarget, setBlockedTarget] = createSignal<AdminCategoryView>();
  const [blockedCount, setBlockedCount] = createSignal(0);
  const [deletePending, setDeletePending] = createSignal(false);

  let editorPanel: HTMLElement | undefined;
  let lastTrigger: HTMLElement | null = null;

  const categories = createMemo(() => listAdminCategories());

  const data = () => {
    const result = categories();
    return result.ok ? result.data : undefined;
  };

  const failure = () => {
    const result = categories();
    return result.ok ? undefined : result;
  };

  const filtered = createMemo(() => {
    const all = data();
    if (!all) return [];
    const needle = query().trim().toLowerCase();
    if (needle.length === 0) return all;
    return all.filter((category) =>
      category.name.toLowerCase().includes(needle),
    );
  });

  const total = () => filtered().length;
  const unfilteredTotal = () => data()?.length ?? 0;
  const totalLabel = () =>
    `${unfilteredTotal()} ${unfilteredTotal() === 1 ? "category" : "categories"}`;

  const retry = () => refresh(categories);

  const showToast = (message: string, tone: ToastTone = "success") => {
    setToast({ message, tone });
  };

  createEffect(
    () => editorOpen(),
    (open) => {
      if (!open) return;
      if (typeof document === "undefined") return;
      const previousOverflow = document.body.style.overflow;
      document.body.style.overflow = "hidden";
      const timer = setTimeout(() => {
        editorPanel?.querySelector<HTMLInputElement>("input")?.focus();
      }, 0);
      return () => {
        clearTimeout(timer);
        document.body.style.overflow = previousOverflow;
      };
    },
  );

  onSettled(() => {
    if (typeof document === "undefined") return;

    const onKeyDown = (event: KeyboardEvent) => {
      if (!editorOpen()) return;

      if (event.key === "Escape") {
        event.preventDefault();
        closeEditor();
        return;
      }

      if (event.key !== "Tab" || !editorPanel) return;

      const focusable = Array.from(
        editorPanel.querySelectorAll<HTMLElement>(
          'button:not([disabled]), input:not([disabled]), a[href], [tabindex]:not([tabindex="-1"])',
        ),
      ).filter((element) => element.offsetParent !== null);

      if (focusable.length === 0) return;

      const first = focusable[0];
      const last = focusable[focusable.length - 1];
      const active = document.activeElement;

      if (event.shiftKey && active === first) {
        event.preventDefault();
        last.focus();
      } else if (!event.shiftKey && active === last) {
        event.preventDefault();
        first.focus();
      }
    };

    document.addEventListener("keydown", onKeyDown);
    return () => document.removeEventListener("keydown", onKeyDown);
  });

  const filtersActive = () =>
    queryDraft().trim().length > 0 || query().trim().length > 0;

  const commitSearch = () => {
    setQuery(queryDraft());
  };

  const clearFilters = () => {
    setQueryDraft("");
    setQuery("");
  };

  const closeEditor = (force = false) => {
    if (saving() && !force) return;
    setEditorOpen(false);
    setEditingCategory(undefined);
    setNameDraft("");
    setNameError("");
    setDialogError("");
    setTimeout(() => lastTrigger?.focus(), 0);
  };

  const openCreate = () => {
    lastTrigger = document.activeElement as HTMLElement | null;
    setEditingCategory(undefined);
    setNameDraft("");
    setNameError("");
    setDialogError("");
    setEditorOpen(true);
  };

  const openEdit = (category: AdminCategoryView) => {
    lastTrigger = document.activeElement as HTMLElement | null;
    setEditingCategory(category);
    setNameDraft(category.name);
    setNameError("");
    setDialogError("");
    setEditorOpen(true);
  };

  const saveCategory = async () => {
    if (saving()) return;

    const parsed = adminCategoryInputSchema.safeParse({ name: nameDraft() });
    if (!parsed.success) {
      setNameError(
        parsed.error.issues[0]?.message ?? "Enter a category name.",
      );
      return;
    }

    setSaving(true);
    setNameError("");
    setDialogError("");

    try {
      const editing = editingCategory();
      const result = editing
        ? await updateCategory(editing.id, { name: parsed.data.name })
        : await createCategory({ name: parsed.data.name });

      if (result.ok) {
        setSaving(false);
        closeEditor(true);
        refresh(categories);
        showToast("Category saved.");
        return;
      }

      if (result.code === "unauthorized") {
        navigate("/admin/login?expired=1");
        return;
      }

      if (result.code === "validation") {
        setNameError(result.fieldErrors.name ?? result.message);
        return;
      }

      if (result.code === "conflict") {
        setNameError(result.message);
        return;
      }

      setDialogError(result.message);
    } catch {
      setDialogError("Could not save the category. Try again.");
    } finally {
      setSaving(false);
    }
  };

  const confirmDelete = async () => {
    const target = deleteTarget();
    if (!target || deletePending()) return;

    setDeletePending(true);
    try {
      const result = await deleteCategory(target.id);
      if (result.ok) {
        setDeleteTarget(undefined);
        refresh(categories);
        showToast("Category deleted.");
        return;
      }

      if (result.code === "unauthorized") {
        navigate("/admin/login?expired=1");
        return;
      }

      if (result.code === "blocked") {
        setDeleteTarget(undefined);
        setBlockedCount(result.productCount);
        setBlockedTarget(target);
        return;
      }

      setDeleteTarget(undefined);
      showToast(result.message, "error");
    } catch {
      setDeleteTarget(undefined);
      showToast("Could not delete the category. Try again.", "error");
    } finally {
      setDeletePending(false);
    }
  };

  return (
    <Errored
      fallback={(_error, reset) => (
        <div id={style.categoriesPage}>
          <EmptyState
            icon="search"
            title="Could not load the categories"
            body="The category list did not load. Check your connection and try again."
            actionLabel="Try again"
            onAction={reset}
          />
        </div>
      )}
    >
      <div id={style.categoriesPage}>
        <Loading fallback={<AdminTableSkeleton />}>
          <Show when={failure()}>
            {(result) => (
              <AdminReadFallback
                result={result()}
                onRetry={retry}
                title="Could not load the categories"
              />
            )}
          </Show>

          <Show when={data()}>
            {(_current) => (
              <div id={style.categoriesContent}>
                <AdminPageHeader
                  eyebrow="Categories"
                  title="Categories"
                  meta={totalLabel()}
                >
                  <AdminButton variant="primary" onClick={openCreate}>
                    New category
                  </AdminButton>
                </AdminPageHeader>

                <AdminFilterBar
                  label="Filter categories"
                  canClear={filtersActive()}
                  onClear={clearFilters}
                >
                  <AdminSearchField
                    label="Search categories"
                    placeholder="Search categories"
                    value={queryDraft()}
                    onInput={setQueryDraft}
                    onCommit={commitSearch}
                  />
                </AdminFilterBar>

                <Show
                  when={total() > 0}
                  fallback={
                    <div id={style.categoriesEmpty}>
                      <EmptyState
                        icon="search"
                        title={
                          filtersActive()
                            ? "No categories match"
                            : "No categories yet"
                        }
                        body={
                          filtersActive()
                            ? "Try a different search. Clear the filters to see every category."
                            : "Create the first category, then assign products to it."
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
                    label="Categories"
                    head={
                      <tr>
                        <th scope="col">Category</th>
                        <th scope="col" data-align="right">
                          Products
                        </th>
                        <th scope="col">Actions</th>
                      </tr>
                    }
                  >
                    <For each={filtered()}>
                      {(category) => (
                        <AdminCategoryRow
                          category={category}
                          onEdit={openEdit}
                          onDelete={setDeleteTarget}
                        />
                      )}
                    </For>
                  </AdminTable>
                </Show>
              </div>
            )}
          </Show>
        </Loading>

        <Show when={editorOpen()}>
          <div
            id={style.editorOverlay}
            onClick={(event) => {
              if (event.target === event.currentTarget) closeEditor();
            }}
          >
            <section
              id={style.editorPanel}
              role="dialog"
              aria-modal="true"
              aria-labelledby={style.editorTitle}
              ref={(element) => {
                editorPanel = element;
              }}
            >
              <h2 id={style.editorTitle}>
                {editingCategory() ? "Edit category" : "New category"}
              </h2>
              <p id={style.editorNote}>Names are compared ignoring case.</p>

              <Show when={dialogError()}>
                {(message) => (
                  <p id={style.editorError} role="alert">
                    {message()}
                  </p>
                )}
              </Show>

              <form
                id={style.editorForm}
                novalidate
                aria-busy={saving() ? "true" : undefined}
                onSubmit={(event) => {
                  event.preventDefault();
                  void saveCategory();
                }}
              >
                <AdminFormField
                  label="Category name"
                  value={nameDraft()}
                  required
                  maxLength={60}
                  error={nameError() || undefined}
                  hint="A short name, up to 60 characters."
                  onInput={(value) => {
                    setNameDraft(value);
                    if (nameError().length > 0) setNameError("");
                    if (dialogError().length > 0) setDialogError("");
                  }}
                />

                <div id={style.editorActions}>
                  <button
                    id={style.editorCancel}
                    type="button"
                    disabled={saving()}
                    onClick={() => closeEditor()}
                  >
                    Cancel
                  </button>
                  <AdminButton type="submit" variant="primary" pending={saving()}>
                    Save category
                  </AdminButton>
                </div>
              </form>
            </section>
          </div>
        </Show>

        <Show when={deleteTarget()}>
          {(target) => (
            <ConfirmDialog
              title="Delete category?"
              message={`${target().name} will be removed. Categories with products assigned cannot be deleted.`}
              note="This cannot be undone."
              confirmLabel="Delete category"
              tone="critical"
              pending={deletePending()}
              onConfirm={() => {
                void confirmDelete();
              }}
              onCancel={() => setDeleteTarget(undefined)}
            />
          )}
        </Show>

        <Show when={blockedTarget()}>
          {(target) => (
            <ConfirmDialog
              title="Can't delete this category"
              message={`${target().name} has ${blockedCount()} ${
                blockedCount() === 1 ? "product" : "products"
              } assigned. Move or delete those products before deleting the category.`}
              note="Categories have no inactive state, so the category stays until its products move."
              confirmLabel="View products"
              confirmHref="/admin/products"
              onCancel={() => setBlockedTarget(undefined)}
            />
          )}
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
