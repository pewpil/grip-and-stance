import { cleanup, fireEvent, render, screen, waitFor } from "@solidjs/testing-library";
import { afterEach, describe, expect, it, vi } from "vitest";
import type { Mock } from "vitest";
import type { Navigator } from "@solidjs/router";

const mocks: { navigate: Mock<(...args: unknown[]) => void> } = vi.hoisted<
  { navigate: Mock<(...args: unknown[]) => void> }
>(() => ({
  navigate: vi.fn<(...args: unknown[]) => unknown>(),
}));

vi.mock("@solidjs/router", () => ({
  useNavigate: (): Navigator => mocks.navigate,
}));

import { AdminReadFallback } from "./AdminReadFallback";

afterEach(() => {
  cleanup();
  mocks.navigate.mockReset();
});

describe("AdminReadFallback", () => {
  it("sends an unauthorized admin read to the login page", async () => {
    render(() => (
      <AdminReadFallback
        result={{
          ok: false,
          code: "unauthorized",
          message: "Admin session required.",
        }}
        onRetry={() => {}}
      />
    ));

    expect(screen.getByText("Admin session required")).toBeInTheDocument();
    await waitFor(() =>
      expect(mocks.navigate).toHaveBeenCalledWith("/admin/login?expired=1", {
        replace: true,
      }),
    );
  });

  it("shows the read failure and retries in place for other errors", () => {
    const retry: Mock<() => void> = vi.fn<() => void>();

    render(() => (
      <AdminReadFallback
        result={{
          ok: false,
          code: "validation",
          message: "The filter could not be read.",
          fieldErrors: {},
        }}
        onRetry={retry}
        title="Could not load the products"
      />
    ));

    expect(
      screen.getByRole("heading", { name: "Could not load the products" }),
    ).toBeInTheDocument();
    expect(screen.getByText("The filter could not be read.")).toBeInTheDocument();

    fireEvent.click(screen.getByRole("button", { name: "Try again" }));
    expect(retry).toHaveBeenCalledTimes(1);
    expect(mocks.navigate).not.toHaveBeenCalled();
  });
});
