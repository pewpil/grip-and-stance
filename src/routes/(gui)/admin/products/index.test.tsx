import { cleanup, render, screen, waitFor } from "@solidjs/testing-library";
import { afterEach, describe, expect, it, vi } from "vitest";
import type { Mock } from "vitest";
import type { Location, Navigator } from "@solidjs/router";
import type {
  AdminCategoryView,
  AdminProductListResult,
  AdminReadResult,
} from "../../../../lib/shop/contract";

type ProductsPageMocks = {
  navigate: Mock<(...args: unknown[]) => void>;
  listAdminProducts: Mock<
    () => Promise<AdminReadResult<AdminProductListResult>>
  >;
  listAdminCategories: Mock<
    () => Promise<AdminReadResult<AdminCategoryView[]>>
  >;
};

const mocks: ProductsPageMocks = vi.hoisted<ProductsPageMocks>(() => ({
  navigate: vi.fn<(...args: unknown[]) => unknown>(),
  listAdminProducts: vi.fn<
    () => Promise<AdminReadResult<AdminProductListResult>>
  >(),
  listAdminCategories: vi.fn<
    () => Promise<AdminReadResult<AdminCategoryView[]>>
  >(),
}));

vi.mock("@solidjs/router", () => ({
  useNavigate: (): Navigator => mocks.navigate,
  useLocation: (): Partial<Location<{ toast?: string }>> => ({
    pathname: "/admin/products",
    search: "",
    state: {},
  }),
}));

vi.mock("../../../../server/shop/functions", () => ({
  listAdminProducts: mocks.listAdminProducts,
  listAdminCategories: mocks.listAdminCategories,
}));

import AdminProductsPage from "./index";

const emptyResult: AdminProductListResult = {
  items: [],
  total: 0,
  page: 1,
  pageSize: 6,
  totalPages: 0,
  totals: { total: 0, active: 0, inactive: 0, outOfStock: 0 },
};

afterEach(() => {
  cleanup();
  mocks.navigate.mockReset();
  mocks.listAdminProducts.mockReset();
  mocks.listAdminCategories.mockReset();
});

describe("AdminProductsPage", () => {
  it("keeps the header, filters and CTA visible while the list is loading", () => {
    mocks.listAdminProducts.mockReturnValue(
      new Promise<AdminReadResult<AdminProductListResult>>(() => {}),
    );
    mocks.listAdminCategories.mockReturnValue(
      new Promise<AdminReadResult<AdminCategoryView[]>>(() => {}),
    );

    render(() => <AdminProductsPage />);

    expect(
      screen.getByRole("heading", { name: "Products" }),
    ).toBeInTheDocument();
    expect(
      screen.getByText("Loading products, statuses, and stock…"),
    ).toBeInTheDocument();
    expect(screen.getByLabelText("Search products")).toBeInTheDocument();
    expect(screen.getByRole("link", { name: "Add product" })).toHaveAttribute(
      "href",
      "/admin/products/new",
    );
    expect(screen.getByText("Loading records")).toBeInTheDocument();
    expect(
      screen.queryByRole("navigation", { name: "products pagination" }),
    ).not.toBeInTheDocument();
  });

  it("does not render the pagination when no products exist", async () => {
    mocks.listAdminProducts.mockResolvedValue({ ok: true, data: emptyResult });
    mocks.listAdminCategories.mockResolvedValue({ ok: true, data: [] });

    render(() => <AdminProductsPage />);

    await waitFor(() =>
      expect(screen.getByText("No products yet")).toBeInTheDocument(),
    );
    expect(
      screen.queryByRole("navigation", { name: "products pagination" }),
    ).not.toBeInTheDocument();
  });
});
