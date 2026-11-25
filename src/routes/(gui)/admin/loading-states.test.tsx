import { cleanup, render, screen } from "@solidjs/testing-library";
import { afterEach, describe, expect, it, vi } from "vitest";
import type { Mock } from "vitest";
import type { Navigator } from "@solidjs/router";

type AdminLoadingMocks = {
  navigate: Mock<(...args: unknown[]) => void>;
  listAdminOrders: Mock<(...args: unknown[]) => Promise<unknown>>;
  listAdminCustomers: Mock<(...args: unknown[]) => Promise<unknown>>;
  listAdminCategories: Mock<(...args: unknown[]) => Promise<unknown>>;
  createCategory: Mock<(...args: unknown[]) => Promise<unknown>>;
  deleteCategory: Mock<(...args: unknown[]) => Promise<unknown>>;
  updateCategory: Mock<(...args: unknown[]) => Promise<unknown>>;
};

const mocks: AdminLoadingMocks = vi.hoisted<AdminLoadingMocks>(() => ({
  navigate: vi.fn<(...args: unknown[]) => unknown>(),
  listAdminOrders: vi.fn<(...args: unknown[]) => Promise<unknown>>(),
  listAdminCustomers: vi.fn<(...args: unknown[]) => Promise<unknown>>(),
  listAdminCategories: vi.fn<(...args: unknown[]) => Promise<unknown>>(),
  createCategory: vi.fn<(...args: unknown[]) => Promise<unknown>>(),
  deleteCategory: vi.fn<(...args: unknown[]) => Promise<unknown>>(),
  updateCategory: vi.fn<(...args: unknown[]) => Promise<unknown>>(),
}));

vi.mock("@solidjs/router", () => ({
  useNavigate: (): Navigator => mocks.navigate,
}));

vi.mock("../../../server/shop/functions", () => ({
  listAdminOrders: mocks.listAdminOrders,
  listAdminCustomers: mocks.listAdminCustomers,
  listAdminCategories: mocks.listAdminCategories,
  createCategory: mocks.createCategory,
  deleteCategory: mocks.deleteCategory,
  updateCategory: mocks.updateCategory,
}));

import AdminOrdersPage from "./orders/index";
import AdminCustomersPage from "./customers";
import AdminCategoriesPage from "./categories";

/** A promise that never settles, so the route stays in its loading branch. */
function forever(): Promise<unknown> {
  return new Promise<unknown>(() => {});
}

afterEach(() => {
  cleanup();
  for (const mock of Object.values(mocks)) {
    mock.mockReset();
  }
});

describe("admin list loading branches", () => {
  it("keeps the orders header meta, filters and skeleton while loading", () => {
    mocks.listAdminOrders.mockReturnValue(forever());

    render(() => <AdminOrdersPage />);

    expect(
      screen.getByRole("heading", { name: "Orders" }),
    ).toBeInTheDocument();
    expect(
      screen.getByText("Loading the order list and newest-first figures…"),
    ).toBeInTheDocument();
    expect(screen.getByLabelText("Search orders")).toBeInTheDocument();
    expect(screen.getByRole("button", { name: "Refresh" })).toBeInTheDocument();
    expect(screen.getByText("Loading records")).toBeInTheDocument();
  });

  it("keeps the customers header meta and note while loading", () => {
    mocks.listAdminCustomers.mockReturnValue(forever());

    render(() => <AdminCustomersPage />);

    expect(
      screen.getByRole("heading", { name: "Customers" }),
    ).toBeInTheDocument();
    expect(
      screen.getByText(
        "Loading the customer list and derived order figures…",
      ),
    ).toBeInTheDocument();
    expect(
      screen.getByText(/Total value counts Completed orders only/),
    ).toBeInTheDocument();
    expect(screen.getByText("Loading records")).toBeInTheDocument();
  });

  it("keeps the categories header action and filter while loading", () => {
    mocks.listAdminCategories.mockReturnValue(forever());

    render(() => <AdminCategoriesPage />);

    expect(
      screen.getByRole("heading", { name: "Categories" }),
    ).toBeInTheDocument();
    expect(
      screen.getByText("Loading the category list and product counts…"),
    ).toBeInTheDocument();
    expect(
      screen.getByRole("button", { name: "New category" }),
    ).toBeInTheDocument();
    expect(screen.getByLabelText("Search categories")).toBeInTheDocument();
    expect(screen.getByText("Loading records")).toBeInTheDocument();
  });
});
