import { cleanup, render, screen } from "@solidjs/testing-library";
import { afterEach, describe, expect, it } from "vitest";
import { CheckoutField } from "../../components/shop/CheckoutField";
import {
  emptyCheckoutErrors,
  firstInvalidCheckoutField,
  focusFirstInvalidCheckout,
  validateCheckout,
  type CheckoutErrors,
} from "./checkout-form";
import { dedupeCartIssues } from "./cart-issues";
import type { CartIssue } from "./contract";

afterEach(cleanup);

describe("checkout validation", () => {
  it("reports each missing contact field with its form copy", () => {
    const errors: CheckoutErrors = validateCheckout({
      name: "",
      email: "not-an-email",
      contact: "12",
      address: "",
      notes: "x".repeat(501),
    });

    expect(errors.name).toBe("Enter a full name.");
    expect(errors.email).toBe("Enter an email like name@example.com.");
    expect(errors.contact).toBe("Enter a contact number.");
    expect(errors.address).toBe("Enter the delivery address.");
    expect(errors.notes).toBe("Keep order notes under 500 characters.");
  });

  it("accepts a complete customer with a loosely formatted contact number", () => {
    const errors: CheckoutErrors = validateCheckout({
      name: "Ada Reyes",
      email: "ada@example.com",
      contact: "+63 917 555 0148",
      address: "1 Ayala Avenue, Makati",
      notes: "",
    });

    expect(errors).toEqual(emptyCheckoutErrors);
  });

  it("names the first invalid contact field in form order", () => {
    expect(
      firstInvalidCheckoutField({
        ...emptyCheckoutErrors,
        name: "Enter a full name.",
        email: "Enter an email like name@example.com.",
      }),
    ).toBe("name");

    expect(
      firstInvalidCheckoutField({
        ...emptyCheckoutErrors,
        contact: "Enter a contact number.",
        address: "Enter the delivery address.",
      }),
    ).toBe("contact");

    expect(firstInvalidCheckoutField(emptyCheckoutErrors)).toBeUndefined();
  });

  it("focuses the first control marked invalid inside the form", () => {
    const form: HTMLFormElement = document.createElement("form");
    form.innerHTML = `
      <input id="valid" />
      <input id="first-invalid" aria-invalid="true" />
      <input id="second-invalid" aria-invalid="true" />
    `;
    document.body.append(form);

    expect(focusFirstInvalidCheckout(form)).toBe(true);
    expect(document.activeElement?.id).toBe("first-invalid");

    form.remove();
  });
});

describe("CheckoutField", () => {
  it("announces its error and links it to the input", () => {
    render(() => (
      <CheckoutField
        name="customerName"
        label="Customer name"
        value=""
        required
        error="Enter a full name."
        onInput={() => {}}
      />
    ));

    const input: HTMLElement = screen.getByLabelText(/Customer name/);
    expect(input).toHaveAttribute("aria-invalid", "true");

    const error: HTMLElement = screen.getByRole("alert");
    expect(error).toHaveTextContent("Enter a full name.");
    expect(input.getAttribute("aria-describedby")).toBe(error.id);
  });
});

describe("dedupeCartIssues", () => {
  const makeIssue: (kind: CartIssue["kind"], productId?: string) => CartIssue = (
    kind: CartIssue["kind"],
    productId = "p1",
  ): CartIssue => ({
    productId,
    name: "Kinetic Hoodie",
    kind,
    message: `${kind} message`,
    requestedQuantity: 1,
    availableStock: 0,
    previousPriceCents: null,
    currentPriceCents: 129000,
  });

  it("keeps inactive and drops a duplicate out-of-stock issue", () => {
    const issues: CartIssue[] = dedupeCartIssues([
      makeIssue("inactive"),
      makeIssue("out-of-stock"),
    ]);

    expect(issues).toHaveLength(1);
    expect(issues[0]?.kind).toBe("inactive");
  });

  it("keeps a price change alongside the unavailable reason", () => {
    const issues: CartIssue[] = dedupeCartIssues([
      makeIssue("out-of-stock"),
      makeIssue("price-change"),
    ]);

    expect(issues.map((issue) => issue.kind)).toEqual([
      "out-of-stock",
      "price-change",
    ]);
  });
});
