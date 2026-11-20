/**
 * Client-side checkout validation and focus helpers.
 *
 * Pure and isomorphic: the server re-validates every field, so this module
 * only decides which message to show first. It never calculates money, stock,
 * or order state.
 */

export type CheckoutDraft = {
  name: string;
  email: string;
  contact: string;
  address: string;
  notes: string;
};

export type CheckoutErrors = {
  name: string;
  email: string;
  contact: string;
  address: string;
  payment: string;
  notes: string;
};

export const emptyCheckoutErrors: CheckoutErrors = {
  name: "",
  email: "",
  contact: "",
  address: "",
  payment: "",
  notes: "",
};

/** Contact fields in the order they appear in the form. */
export const checkoutFieldOrder: readonly ["name", "email", "contact", "address"] = [
  "name",
  "email",
  "contact",
  "address",
] as const;

export type CheckoutContactField = (typeof checkoutFieldOrder)[number];

export function validateCheckout(draft: CheckoutDraft): CheckoutErrors {
  const next: CheckoutErrors = { ...emptyCheckoutErrors };

  if (draft.name.trim().length === 0) {
    next.name = "Enter a full name.";
  }

  const emailValue: string = draft.email.trim();
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailValue)) {
    next.email = "Enter an email like name@example.com.";
  }

  const digits: string = draft.contact.replace(/\D/g, "");
  if (draft.contact.trim().length === 0 || digits.length < 7) {
    next.contact = "Enter a contact number.";
  }

  if (draft.address.trim().length === 0) {
    next.address = "Enter the delivery address.";
  }

  if (draft.notes.trim().length > 500) {
    next.notes = "Keep order notes under 500 characters.";
  }

  return next;
}

export function firstInvalidCheckoutField(
  errors: CheckoutErrors,
): CheckoutContactField | undefined {
  return checkoutFieldOrder.find((field) => errors[field].length > 0);
}

/** Focus the first control the form marked invalid, after pending writes land. */
export function focusFirstInvalidCheckout(
  root: ParentNode | null | undefined,
): boolean {
  const element: HTMLElement | null | undefined = root?.querySelector<HTMLElement>('[aria-invalid="true"]');
  if (!element) return false;
  element.focus();
  return true;
}
