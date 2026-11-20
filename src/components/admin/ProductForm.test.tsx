import { createSignal, flush } from "solid-js";
import { cleanup, fireEvent, render, screen, waitFor } from "@solidjs/testing-library";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import type { AdminCategoryView, AdminProductView } from "../../lib/shop/contract";

const mocks = vi.hoisted(() => ({
  navigate: vi.fn(),
  createProduct: vi.fn(),
  updateProduct: vi.fn(),
  deleteProduct: vi.fn(),
  setProductActive: vi.fn(),
}));

vi.mock("@solidjs/router", () => ({
  useNavigate: () => mocks.navigate,
}));

vi.mock("../../server/shop/functions", () => ({
  createProduct: mocks.createProduct,
  updateProduct: mocks.updateProduct,
  deleteProduct: mocks.deleteProduct,
  setProductActive: mocks.setProductActive,
}));

import { ProductForm } from "./ProductForm";

const category: AdminCategoryView = {
  id: "cat-training",
  slug: "training",
  name: "Training",
  productCount: 3,
  createdAt: "2026-01-01T00:00:00.000Z",
  updatedAt: "2026-01-01T00:00:00.000Z",
};

const productA: AdminProductView = {
  id: "product-a",
  slug: "alpha-tee",
  sku: "GS-ALPHA",
  name: "Alpha Tee",
  category,
  priceCents: 129000,
  stock: 10,
  active: true,
  description: "A training tee.",
  care: "Cold wash.",
  variant: "Black",
  image: "src/assets/garments/garment-tee.svg",
  available: true,
  createdAt: "2026-01-01T00:00:00.000Z",
  updatedAt: "2026-01-01T00:00:00.000Z",
  orderItemCount: 0,
};

const productB: AdminProductView = {
  ...productA,
  id: "product-b",
  slug: "beta-hoodie",
  sku: "GS-BETA",
  name: "Beta Hoodie",
  category: { ...category, id: "cat-running", slug: "running", name: "Running" },
  priceCents: 289000,
  stock: 4,
  description: "A running hoodie.",
};

beforeEach(() => {
  mocks.navigate.mockReset();
  mocks.createProduct.mockReset();
  mocks.updateProduct.mockReset();
  mocks.deleteProduct.mockReset();
  mocks.setProductActive.mockReset();
});

afterEach(cleanup);

describe("ProductForm", () => {
  it("creates a product without preselecting a category", async () => {
    mocks.createProduct.mockResolvedValue({ ok: true, product: productA });

    render(() => (
      <ProductForm initial={null} categories={[category]} mode="create" />
    ));

    flush();

    const categorySelect = screen.getByLabelText(/Category/) as HTMLSelectElement;
    expect(categorySelect.value).toBe("");

    fireEvent.input(screen.getByLabelText(/Product name/), {
      target: { value: "Court Tee" },
    });
    fireEvent.change(categorySelect, {
      target: { value: "cat-training" },
    });
    fireEvent.input(screen.getByLabelText(/Price/), {
      target: { value: "1290.00" },
    });
    fireEvent.input(screen.getByLabelText(/Stock/), {
      target: { value: "4" },
    });
    fireEvent.input(screen.getByLabelText(/Image reference/), {
      target: { value: "src/assets/garments/garment-tee.svg" },
    });
    fireEvent.input(screen.getByLabelText(/Description/), {
      target: { value: "Lightweight court tee." },
    });

    flush();
    fireEvent.click(screen.getByRole("button", { name: "Create product" }));

    await waitFor(() =>
      expect(mocks.createProduct).toHaveBeenCalledTimes(1),
    );
    expect(mocks.createProduct).toHaveBeenCalledWith({
      name: "Court Tee",
      categoryId: "cat-training",
      priceCents: 129000,
      stock: 4,
      active: true,
      image: "src/assets/garments/garment-tee.svg",
      description: "Lightweight court tee.",
    });
    expect(mocks.navigate).toHaveBeenCalledWith("/admin/products", {
      state: { toast: "Product created." },
    });
  });

  it("seeds an edit form from the product and updates the same id", async () => {
    mocks.updateProduct.mockResolvedValue({
      ok: true,
      product: { ...productA, name: "Alpha Tee 2" },
    });

    render(() => (
      <ProductForm initial={productA} categories={[category]} mode="edit" />
    ));

    const nameInput = await screen.findByDisplayValue("Alpha Tee");
    expect(screen.getByLabelText(/Category/)).toHaveValue("cat-training");
    expect(screen.getByLabelText(/Price/)).toHaveValue("1290.00");
    expect(screen.getByLabelText(/Stock/)).toHaveValue(10);

    fireEvent.input(nameInput, { target: { value: "Alpha Tee 2" } });
    flush();
    fireEvent.click(screen.getByRole("button", { name: "Save product" }));

    await waitFor(() =>
      expect(mocks.updateProduct).toHaveBeenCalledWith(
        "product-a",
        expect.objectContaining({ name: "Alpha Tee 2" }),
      ),
    );
    expect(mocks.navigate).toHaveBeenCalledWith("/admin/products", {
      state: { toast: "Product saved." },
    });
  });

  it("re-seeds when the product id changes instead of keeping stale props", async () => {
    mocks.updateProduct.mockResolvedValue({ ok: true, product: productB });
    const [initial, setInitial] = createSignal<AdminProductView | null>(productA);

    render(() => (
      <ProductForm initial={initial()} categories={[category]} mode="edit" />
    ));

    await screen.findByDisplayValue("Alpha Tee");

    setInitial(productB);
    flush();

    const nameInput = await screen.findByDisplayValue("Beta Hoodie");
    fireEvent.click(screen.getByRole("button", { name: "Save product" }));

    await waitFor(() =>
      expect(mocks.updateProduct).toHaveBeenCalledWith(
        "product-b",
        expect.objectContaining({ name: "Beta Hoodie" }),
      ),
    );
    expect(mocks.updateProduct).not.toHaveBeenCalledWith(
      "product-a",
      expect.anything(),
    );
    expect(nameInput).toHaveValue("Beta Hoodie");
  });
});
