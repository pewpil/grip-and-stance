import {
  createEffect,
  createSignal,
  createStore,
  onFlush,
  onSettled,
  Show,
} from "solid-js";
import type { Signal, StoreReturn } from "solid-js";
import { useNavigate } from "@solidjs/router";
import type { Navigator } from "@solidjs/router";
import type { ZodSafeParseResult } from "zod";
import { adminProductInputSchema } from "../../lib/shop/contract";
import type { AdminCategoryView, AdminProductDeleteResult, AdminProductInput, AdminProductMutationResult, AdminProductView, FieldErrors } from "../../lib/shop/contract";
import { formatPesoInput } from "../../lib/admin/format";
import type { ProductStatusLabel, StatusTone } from "../../lib/admin/format";
import { parsePesoToCents } from "../../lib/shop/format";
import { resolveProductImage } from "../../lib/shop/imagery";
import {
  createProduct,
  deleteProduct,
  setProductActive,
  updateProduct,
} from "../../server/shop/functions";
import { StatusBadge } from "../shop/StatusBadge";
import { InlineBanner, type InlineBannerTone } from "../shop/InlineBanner";
import { AdminButton } from "./AdminButton";
import { AdminFormField } from "./AdminFormField";
import { AdminSelect, type AdminSelectOption } from "./AdminSelect";
import { AdminTextarea } from "./AdminTextarea";
import { ConfirmDialog } from "./ConfirmDialog";
import style from "../../styles/components/admin/ProductForm.module.css";
import type { JSX } from "@solidjs/web";

export type ProductFormProps = {
  initial: AdminProductView | null;
  categories: readonly AdminCategoryView[];
  mode: "create" | "edit";
};

type Banner = {
  tone: InlineBannerTone;
  title: string;
  message: string;
};

type FormErrors = {
  name: string;
  categoryId: string;
  price: string;
  stock: string;
  image: string;
  description: string;
  active: string;
};

type ValidationResult =
  | { ok: true; cents: number }
  | { ok: false; next: FormErrors };

const emptyErrors: FormErrors = {
  name: "",
  categoryId: "",
  price: "",
  stock: "",
  image: "",
  description: "",
  active: "",
};

export function ProductForm(props: ProductFormProps): JSX.Element {
  const navigate: Navigator = useNavigate();

  const [name, setName]: Signal<string> = createSignal<string>("");
  const [categoryId, setCategoryId]: Signal<string> = createSignal<string>("");
  const [price, setPrice]: Signal<string> = createSignal<string>("");
  const [stock, setStock]: Signal<string> = createSignal<string>("0");
  const [image, setImage]: Signal<string> = createSignal<string>("");
  const [description, setDescription]: Signal<string> = createSignal<string>("");
  const [active, setActive]: Signal<boolean> = createSignal<boolean>(true);

  const [errors, setErrors]: StoreReturn<FormErrors> = createStore<FormErrors>({
    ...emptyErrors,
  });
  const [banner, setBanner]: Signal<Banner | undefined> = createSignal<Banner>();
  const [saving, setSaving]: Signal<boolean> = createSignal<boolean>(false);
  const [deleteOpen, setDeleteOpen]: Signal<boolean> = createSignal<boolean>(false);
  const [blockedOpen, setBlockedOpen]: Signal<boolean> = createSignal<boolean>(false);
  const [blockedCount, setBlockedCount]: Signal<number> = createSignal<number>(0);
  const [deletePending, setDeletePending]: Signal<boolean> = createSignal<boolean>(false);

  /**
   * The route remounts this form per product id. Signals still start empty so
   * nothing reads `props.initial` in the component body; the first settle (and
   * any later product change, should the route keep the instance) seeds the
   * fields from the product passed by the caller instead of a value captured at
   * creation time.
   */
  const seedFromProduct: (product: AdminProductView | null) => void = (
    product: AdminProductView | null,
  ) => {
    setName(product?.name ?? "");
    setCategoryId(product?.category.id ?? "");
    setPrice(product ? formatPesoInput(product.priceCents) : "");
    setStock(product ? String(product.stock) : "0");
    setImage(product?.image ?? "");
    setDescription(product?.description ?? "");
    setActive(product?.active ?? true);
    setErrors((draft) => {
      draft.name = "";
      draft.categoryId = "";
      draft.price = "";
      draft.stock = "";
      draft.image = "";
      draft.description = "";
      draft.active = "";
    });
    setBanner(undefined);
  };

  onSettled(() => seedFromProduct(props.initial));

  createEffect<AdminProductView | null>(
    () => props.initial,
    (product) => {
      seedFromProduct(product);
    },
    { defer: true },
  );

  const categoryOptions: () => AdminSelectOption[] = () => [
    { value: "", label: "Choose a category" },
    ...props.categories.map((category) => ({
      value: category.id,
      label: category.name,
    })),
  ];

  const preview: () => string | undefined = () => resolveProductImage(image());

  const status: () => { label: ProductStatusLabel; tone: StatusTone } = () => {
    if (!active()) return { label: "Inactive", tone: "neutral" };
    if (Number(stock()) < 1) {
      return { label: "Out of stock", tone: "warning" };
    }
    return { label: "Active", tone: "success" };
  };

  const clearError: (key: keyof FormErrors) => void = (key: keyof FormErrors) => {
    if (errors[key].length === 0) return;
    setErrors((draft) => {
      draft[key] = "";
    });
  };

  const applyErrors: (next: FormErrors) => void = (next: FormErrors) => {
    setErrors((draft) => {
      draft.name = next.name;
      draft.categoryId = next.categoryId;
      draft.price = next.price;
      draft.stock = next.stock;
      draft.image = next.image;
      draft.description = next.description;
      draft.active = next.active;
    });
  };

  const mapServerErrors: (fieldErrors: FieldErrors) => void = (fieldErrors: FieldErrors) => {
    setErrors((draft) => {
      draft.name = fieldErrors.name ?? "";
      draft.categoryId = fieldErrors.categoryId ?? "";
      draft.price = fieldErrors.priceCents ?? "";
      draft.stock = fieldErrors.stock ?? "";
      draft.image = fieldErrors.image ?? "";
      draft.description = fieldErrors.description ?? "";
      draft.active = fieldErrors.active ?? "";
    });
  };

  const focusFirstInvalid: () => void = () => {
    onFlush(() => {
      document.querySelector<HTMLElement>('[aria-invalid="true"]')?.focus();
    });
  };

  const validate: () => ValidationResult = (): ValidationResult => {
    const next: FormErrors = { ...emptyErrors };
    const cents: number | null = parsePesoToCents(price().trim());
    const stockValue: number = Number(stock().trim());
    const stockValid: boolean =
      stock().trim().length > 0 &&
      Number.isInteger(stockValue) &&
      stockValue >= 0;

    if (name().trim().length === 0) {
      next.name = "Enter a product name.";
    }

    if (categoryId().length === 0) {
      next.categoryId = "Choose a category.";
    }

    if (cents === null) {
      next.price = "Enter a price like 1290.00.";
    }

    if (!stockValid) {
      next.stock = "Enter a whole stock count of 0 or more.";
    }

    if (image().trim().length === 0) {
      next.image = "Add an image reference.";
    }

    if (description().trim().length === 0) {
      next.description = "Enter a description.";
    }

    const parsed: ZodSafeParseResult<AdminProductInput> = adminProductInputSchema.safeParse({
      name: name().trim(),
      categoryId: categoryId(),
      priceCents: cents ?? 1,
      stock: stockValid ? stockValue : 0,
      active: active(),
      image: image().trim(),
      description: description().trim(),
    });

    if (!parsed.success) {
      parsed.error.issues.forEach((issue) => {
        const key: string = String(issue.path[0] ?? "");
        if (key === "priceCents") {
          next.price = issue.message;
        } else if (key === "categoryId") {
          next.categoryId = issue.message;
        } else if (key === "image") {
          next.image = issue.message;
        } else if (key === "description") {
          next.description = issue.message;
        } else if (key === "stock") {
          next.stock = issue.message;
        } else if (key === "name") {
          next.name = issue.message;
        } else if (key === "active") {
          next.active = issue.message;
        }
      });
    }

    if (Object.values(next).some((message) => message.length > 0)) {
      return { ok: false, next };
    }

    return { ok: true, cents: cents ?? 0 };
  };

  const save: () => Promise<void> = async () => {
    if (saving()) return;

    const checked: ValidationResult = validate();
    if (!checked.ok) {
      applyErrors(checked.next);
      setBanner({
        tone: "critical",
        title: "Check the highlighted fields",
        message: "Some required fields are missing or invalid.",
      });
      focusFirstInvalid();
      return;
    }

    setSaving(true);
    setBanner(undefined);

    const input: AdminProductInput = {
      name: name().trim(),
      categoryId: categoryId(),
      priceCents: checked.cents,
      stock: Number(stock().trim()),
      active: active(),
      image: image().trim(),
      description: description().trim(),
      ...(props.initial?.care ? { care: props.initial.care } : {}),
      ...(props.initial?.variant ? { variant: props.initial.variant } : {}),
    };

    try {
      const result: AdminProductMutationResult =
        props.mode === "edit" && props.initial
          ? await updateProduct(props.initial.id, input)
          : await createProduct(input);

      if (result.ok) {
        navigate("/admin/products", {
          state: {
            toast:
              props.mode === "create" ? "Product created." : "Product saved.",
          },
        });
        return;
      }

      if (result.code === "unauthorized") {
        navigate("/admin/login?expired=1");
        return;
      }

      if (result.code === "validation") {
        mapServerErrors(result.fieldErrors);
        setBanner({
          tone: "critical",
          title: "Check the highlighted fields",
          message: result.message,
        });
        focusFirstInvalid();
        return;
      }

      setBanner({
        tone: "critical",
        title: "Could not save the product",
        message: result.message,
      });
    } catch {
      setBanner({
        tone: "critical",
        title: "Could not save the product",
        message: "The product service is unavailable. Try again in a moment.",
      });
    } finally {
      setSaving(false);
    }
  };

  const askDelete: () => void = () => {
    if (!props.initial || deletePending()) return;
    if (props.initial.orderItemCount > 0) {
      setBlockedCount(props.initial.orderItemCount);
      setBlockedOpen(true);
      return;
    }
    setDeleteOpen(true);
  };

  const confirmDelete: () => Promise<void> = async () => {
    if (!props.initial || deletePending()) return;

    setDeletePending(true);
    try {
      const result: AdminProductDeleteResult = await deleteProduct(props.initial.id);
      if (result.ok) {
        setDeleteOpen(false);
        navigate("/admin/products", { state: { toast: "Product deleted." } });
        return;
      }

      if (result.code === "unauthorized") {
        navigate("/admin/login?expired=1");
        return;
      }

      if (result.code === "blocked") {
        setDeleteOpen(false);
        setBlockedCount(result.orderItemCount);
        setBlockedOpen(true);
        return;
      }

      setDeleteOpen(false);
      setBanner({
        tone: "critical",
        title: "Could not delete the product",
        message: result.message,
      });
    } catch {
      setDeleteOpen(false);
      setBanner({
        tone: "critical",
        title: "Could not delete the product",
        message: "The product service is unavailable. Try again in a moment.",
      });
    } finally {
      setDeletePending(false);
    }
  };

  const markInactive: () => Promise<void> = async () => {
    if (!props.initial || deletePending()) return;

    setDeletePending(true);
    try {
      const result: AdminProductMutationResult = await setProductActive(props.initial.id, false);
      if (result.ok) {
        setBlockedOpen(false);
        navigate("/admin/products", {
          state: { toast: "Product marked inactive." },
        });
        return;
      }

      if (result.code === "unauthorized") {
        navigate("/admin/login?expired=1");
        return;
      }

      setBlockedOpen(false);
      setBanner({
        tone: "critical",
        title: "Could not update the product",
        message: result.message,
      });
    } catch {
      setBlockedOpen(false);
      setBanner({
        tone: "critical",
        title: "Could not update the product",
        message: "The product service is unavailable. Try again in a moment.",
      });
    } finally {
      setDeletePending(false);
    }
  };

  return (
    <form
      id={style.productForm}
      novalidate
      aria-busy={saving() ? "true" : undefined}
      onSubmit={(event) => {
        event.preventDefault();
        void save();
      }}
    >
      <div id={style.formLayout}>
        <div id={style.formMain}>
          <Show when={banner()}>
            {(value) => (
              <InlineBanner
                tone={value().tone}
                title={value().title}
                message={value().message}
              />
            )}
          </Show>

          <section id={style.formSection} aria-labelledby={style.detailsHeading}>
            <h2 id={style.detailsHeading}>01 / Product details</h2>
            <AdminFormField
              label="Product name"
              value={name()}
              required
              maxLength={120}
              error={errors.name || undefined}
              onInput={(value) => {
                setName(value);
                clearError("name");
              }}
            />
            <AdminSelect
              label="Category"
              value={categoryId()}
              options={categoryOptions()}
              required
              hint={
                props.categories.length === 0
                  ? "Create a category first."
                  : "Choose a category."
              }
              error={errors.categoryId || undefined}
              onChange={(value) => {
                setCategoryId(value);
                clearError("categoryId");
              }}
            />
            <div id={style.fieldRow}>
              <AdminFormField
                label="Price (₱)"
                value={price()}
                required
                inputMode="decimal"
                placeholder="1290.00"
                hint="Pesos and centavos, for example 1290.00."
                error={errors.price || undefined}
                onInput={(value) => {
                  setPrice(value);
                  clearError("price");
                }}
              />
              <AdminFormField
                label="Stock"
                value={stock()}
                required
                type="number"
                inputMode="numeric"
                min="0"
                step="1"
                hint="Whole units available."
                error={errors.stock || undefined}
                onInput={(value) => {
                  setStock(value);
                  clearError("stock");
                }}
              />
            </div>
            <AdminFormField
              label="Image reference"
              value={image()}
              required
              maxLength={500}
              placeholder="src/assets/garments/garment-tee.svg"
              hint="Use an https URL, a /path, or a src/assets/ reference."
              error={errors.image || undefined}
              onInput={(value) => {
                setImage(value);
                clearError("image");
              }}
            />
            <Show when={preview()}>
              {(src) => (
                <div id={style.imagePreview}>
                  <img src={src()} alt="Product image preview" width="96" height="120" />
                </div>
              )}
            </Show>
            <AdminTextarea
              label="Description"
              value={description()}
              required
              rows={6}
              maxLength={4000}
              hint="Shown on the product page."
              error={errors.description || undefined}
              onInput={(value) => {
                setDescription(value);
                clearError("description");
              }}
            />
          </section>

          <fieldset id={style.visibilitySection}>
            <legend id={style.visibilityHeading}>02 / Visibility</legend>
            <div id={style.visibilityChips}>
              <button
                id={style.visibilityChip}
                type="button"
                class={{ [style.visibilityChipSelected]: active() }}
                aria-pressed={active() ? "true" : "false"}
                onClick={() => setActive(true)}
              >
                Active
              </button>
              <button
                id={style.visibilityChipInactive}
                type="button"
                class={{ [style.visibilityChipSelected]: !active() }}
                aria-pressed={!active() ? "true" : "false"}
                onClick={() => setActive(false)}
              >
                Inactive
              </button>
            </div>
            <p id={style.visibilityHint}>
              Inactive products stay in the admin and in past orders, but leave
              the shop.
            </p>
            <Show when={errors.active}>
              {(error) => (
                <p id={style.visibilityError} role="alert">
                  {error()}
                </p>
              )}
            </Show>
          </fieldset>
        </div>

        <aside id={style.publishCard} aria-labelledby={style.publishHeading}>
          <h2 id={style.publishHeading}>Publishing</h2>
          <StatusBadge label={status().label} tone={status().tone} />
          <p id={style.publishNote}>
            {active()
              ? "Active products appear in the shop while stock remains."
              : "Inactive products are hidden from the shop until activated."}
          </p>
          <Show when={props.categories.length === 0}>
            <p id={style.publishWarning}>
              Create a category before saving a product.
            </p>
          </Show>
          <AdminButton
            type="submit"
            variant="primary"
            pending={saving()}
            disabled={props.categories.length === 0}
          >
            {props.mode === "create" ? "Create product" : "Save product"}
          </AdminButton>
          <Show when={props.mode === "edit"}>
            <AdminButton
              variant="destructive"
              onClick={askDelete}
              disabled={saving()}
            >
              Delete product
            </AdminButton>
            <Show when={props.initial}>
              {(product) => (
                <p id={style.deleteNote}>
                  {product().orderItemCount > 0
                    ? `${product().orderItemCount} order ${
                        product().orderItemCount === 1
                          ? "line references"
                          : "lines reference"
                      } this product, so it can only be marked inactive.`
                    : "Deleting is permanent. Products in past orders cannot be deleted."}
                </p>
              )}
            </Show>
          </Show>
        </aside>
      </div>

      <Show when={deleteOpen()}>
        <ConfirmDialog
          title="Delete product?"
          message={`${props.initial?.name ?? "This product"} will be removed from the catalogue. This cannot be undone.`}
          note="Products referenced by past orders cannot be deleted."
          confirmLabel="Delete product"
          tone="critical"
          pending={deletePending()}
          onConfirm={() => {
            void confirmDelete();
          }}
          onCancel={() => setDeleteOpen(false)}
        />
      </Show>

      <Show when={blockedOpen()}>
        <ConfirmDialog
          title="Can't delete this product"
          message={`${blockedCount()} order ${
            blockedCount() === 1 ? "line references" : "lines reference"
          } this product. Deleting it would break order history.`}
          note="Mark the product inactive instead so it leaves the shop but stays in past orders."
          confirmLabel="Mark inactive"
          pending={deletePending()}
          onConfirm={() => {
            void markInactive();
          }}
          onCancel={() => setBlockedOpen(false)}
        />
      </Show>
    </form>
  );
}
