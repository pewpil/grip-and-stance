import {
  createSignal,
  createStore,
  Errored,
  For,
  Loading,
  onFlush,
  onSettled,
  Show,
} from "solid-js";
import type { Signal, StoreSetter } from "solid-js";
import type { JSX } from "@solidjs/web";
import { useNavigate } from "@solidjs/router";
import type { Navigator } from "@solidjs/router";
import { Breadcrumb } from "../../components/shop/Breadcrumb";
import { CheckoutField } from "../../components/shop/CheckoutField";
import { EmptyState } from "../../components/shop/EmptyState";
import {
  InlineBanner,
  type InlineBannerTone,
} from "../../components/shop/InlineBanner";
import { LoadingState } from "../../components/shop/LoadingState";
import { OrderSummary } from "../../components/shop/OrderSummary";
import { PaymentOption } from "../../components/shop/PaymentOption";
import { StoreLayout } from "../../components/shop/StoreLayout";
import type {
  CartIssue,
  CheckoutResult,
  PaymentMethod,
} from "../../lib/shop/contract";
import type { CartState } from "../../lib/shop/cart-state";
import { createCartState } from "../../lib/shop/cart-state";
import {
  emptyCheckoutErrors,
  focusFirstInvalidCheckout,
  validateCheckout,
  type CheckoutErrors,
} from "../../lib/shop/checkout-form";
import { dedupeCartIssues } from "../../lib/shop/cart-issues";
import { checkout } from "../../server/shop/functions";
import style from "../../styles/pages/(gui)/checkout.module.css";

type Banner = {
  tone: InlineBannerTone;
  title: string;
  message: string;
  action?: { label: string; href: string };
};

const paymentMethods: readonly {
  value: PaymentMethod;
  label: string;
  note: string;
}[] = [
  {
    value: "cod",
    label: "Cash on delivery",
    note: "Pay the rider when the parcel arrives.",
  },
  {
    value: "ewallet",
    label: "E-wallet",
    note: "GCash or Maya. The demo store takes no payment.",
  },
  {
    value: "bank-transfer",
    label: "Bank transfer",
    note: "Send the reference number after ordering.",
  },
];

const serverFieldKeys: Partial<Record<string, keyof CheckoutErrors>> = {
  name: "name",
  email: "email",
  contact: "contact",
  address: "address",
  paymentMethod: "payment",
  notes: "notes",
};

/** Client-generated UUID so a retry cannot create a second order. */
function makeIdempotencyKey(): string {
  const cryptoRef: Crypto = globalThis.crypto;
  if (typeof cryptoRef?.randomUUID === "function") {
    return cryptoRef.randomUUID();
  }

  const bytes: Uint8Array<ArrayBuffer> = new Uint8Array(16);
  if (typeof cryptoRef?.getRandomValues === "function") {
    cryptoRef.getRandomValues(bytes);
  } else {
    for (let index: number = 0; index < bytes.length; index += 1) {
      bytes[index] = Math.floor(Math.random() * 256);
    }
  }

  bytes[6] = (bytes[6] & 0x0f) | 0x40;
  bytes[8] = (bytes[8] & 0x3f) | 0x80;
  const hex: string = Array.from<number, string>(bytes, (byte) =>
    byte.toString(16).padStart(2, "0"),
  ).join("");

  return `${hex.slice(0, 8)}-${hex.slice(8, 12)}-${hex.slice(
    12,
    16,
  )}-${hex.slice(16, 20)}-${hex.slice(20)}`;
}

export default function CheckoutPage(): JSX.Element {
  const cartState: CartState = createCartState();
  const navigate: Navigator = useNavigate();

  const [name, setName]: Signal<string> = createSignal<string>("");
  const [email, setEmail]: Signal<string> = createSignal<string>("");
  const [contact, setContact]: Signal<string> = createSignal<string>("");
  const [address, setAddress]: Signal<string> = createSignal<string>("");
  const [payment, setPayment]: Signal<PaymentMethod> =
    createSignal<PaymentMethod>("cod");
  const [notes, setNotes]: Signal<string> = createSignal<string>("");
  const [submitting, setSubmitting]: Signal<boolean> =
    createSignal<boolean>(false);
  const [idempotencyKey, setIdempotencyKey]: Signal<string> =
    createSignal<string>("");
  const [banner, setBanner]: Signal<Banner | undefined> =
    createSignal<Banner>();

  const [errors, setErrors]: [
    get: CheckoutErrors,
    set: StoreSetter<CheckoutErrors>,
  ] = createStore<CheckoutErrors>({
    ...emptyCheckoutErrors,
  });

  let formElement: HTMLFormElement | undefined;

  onSettled(() => {
    if (idempotencyKey().length === 0) {
      setIdempotencyKey(makeIdempotencyKey());
    }
  });

  const ready: () => boolean = () => idempotencyKey().length > 0;

  const cartIssues: () => CartIssue[] = () =>
    dedupeCartIssues(cartState.cart().issues);
  const needsReview: () => boolean = () =>
    cartIssues().length > 0 || banner()?.action?.href === "/bag";

  const fieldError: (value: string) => string | undefined = (value: string) =>
    value.length > 0 ? value : undefined;

  const clearError: (key: keyof CheckoutErrors) => void = (
    key: keyof CheckoutErrors,
  ) => {
    if (errors[key].length === 0) return;
    setErrors((draft) => {
      draft[key] = "";
    });
  };

  const changeName: (value: string) => void = (value: string) => {
    setName(value);
    clearError("name");
  };

  const changeEmail: (value: string) => void = (value: string) => {
    setEmail(value);
    clearError("email");
  };

  const changeContact: (value: string) => void = (value: string) => {
    setContact(value);
    clearError("contact");
  };

  const changeAddress: (value: string) => void = (value: string) => {
    setAddress(value);
    clearError("address");
  };

  const changePayment: (value: PaymentMethod) => void = (
    value: PaymentMethod,
  ) => {
    setPayment(value);
    clearError("payment");
  };

  const changeNotes: (value: string) => void = (value: string) => {
    setNotes(value);
    clearError("notes");
  };

  const validate: () => CheckoutErrors = (): CheckoutErrors =>
    validateCheckout({
      name: name(),
      email: email(),
      contact: contact(),
      address: address(),
      notes: notes(),
    });

  const applyErrors: (next: CheckoutErrors) => void = (
    next: CheckoutErrors,
  ) => {
    setErrors((draft) => {
      draft.name = next.name;
      draft.email = next.email;
      draft.contact = next.contact;
      draft.address = next.address;
      draft.payment = next.payment;
      draft.notes = next.notes;
    });
  };

  const focusFirstInvalid: () => void = () => {
    onFlush(() => {
      focusFirstInvalidCheckout(formElement);
    });
  };

  const submitOrder: () => Promise<void> = async () => {
    if (submitting() || !ready()) return;

    if (cartIssues().length > 0 || !cartState.cart().checkoutReady) {
      setBanner({
        tone: "warning",
        title: "Review your bag",
        message:
          cartIssues()
            .map((issue) => issue.message)
            .join(" ") ||
          "Your bag changed. Review it before placing the order.",
        action: { label: "Review bag", href: "/bag" },
      });
      return;
    }

    const next: CheckoutErrors = validate();
    applyErrors(next);

    if (Object.values(next).some((message) => message.length > 0)) {
      setBanner({
        tone: "critical",
        title: "Check your details",
        message: "Some required fields are missing or invalid.",
      });
      focusFirstInvalid();
      return;
    }

    setBanner(undefined);
    setSubmitting(true);

    try {
      const result: CheckoutResult = await checkout({
        name: name().trim(),
        email: email().trim(),
        contact: contact().trim(),
        address: address().trim(),
        paymentMethod: payment(),
        notes: notes().trim(),
        idempotencyKey: idempotencyKey(),
      });

      if (result.ok) {
        setSubmitting(false);
        navigate(`/order/${result.order.orderNumber}`);
        return;
      }

      if (result.code === "validation") {
        const mapped: CheckoutErrors = { ...emptyCheckoutErrors };
        for (const [key, message] of Object.entries(result.fieldErrors)) {
          const localKey: keyof CheckoutErrors | undefined =
            serverFieldKeys[key];
          if (localKey !== undefined) mapped[localKey] = message;
        }
        applyErrors(mapped);
        setBanner({
          tone: "critical",
          title: "Check your details",
          message: result.message,
        });
        focusFirstInvalid();
      } else if (result.code === "cart-changed") {
        cartState.replaceCart(result.cart);
        setIdempotencyKey(makeIdempotencyKey());
        setBanner({
          tone: "warning",
          title: "Price or availability changed",
          message:
            result.changes.map((change) => change.message).join(" ") ||
            result.message,
          action: { label: "Review bag", href: "/bag" },
        });
      } else if (result.code === "empty-cart") {
        setBanner({
          tone: "critical",
          title: "Your bag is empty",
          message: result.message,
          action: { label: "Shop all", href: "/shop" },
        });
      } else {
        setBanner({
          tone: "critical",
          title: "Could not place order",
          message: result.message,
        });
      }
    } catch {
      setBanner({
        tone: "critical",
        title: "Could not place order",
        message: "The order service is unavailable. Try again in a moment.",
      });
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <Errored
      fallback={(_error, reset) => (
        <StoreLayout>
          <div id={style.checkoutPage}>
            <EmptyState
              icon="bag"
              title="Could not load checkout"
              body="Your bag did not load. Check your connection and try again."
              actionLabel="Try again"
              onAction={reset}
            />
          </div>
        </StoreLayout>
      )}
    >
      <Loading
        fallback={
          <StoreLayout>
            <div id={style.checkoutPage} class={style.loadingPage}>
              <LoadingState label="Loading checkout" />
            </div>
          </StoreLayout>
        }
      >
        <StoreLayout bagCount={cartState.cart().pieceCount}>
          <div id={style.checkoutPage}>
            <Breadcrumb
              items={[
                { label: "Home", href: "/" },
                { label: "Shop", href: "/shop" },
                { label: "Checkout" },
              ]}
            />

            <header id={style.checkoutHeader}>
              <p id={style.eyebrow}>Checkout</p>
              <h1>Checkout</h1>
              <p id={style.checkoutLead}>Guest checkout · no account needed</p>
            </header>

            <Show
              when={cartState.cart().lines.length > 0}
              fallback={
                <div id={style.emptyWrap}>
                  <EmptyState
                    icon="bag"
                    title="Your bag is empty"
                    body="There is nothing to check out yet. Add a product and come back."
                    actionLabel="Shop all"
                    actionHref="/shop"
                  />
                </div>
              }
            >
              <form
                id={style.checkoutForm}
                ref={(element) => {
                  formElement = element;
                }}
                novalidate
                aria-busy={submitting() ? "true" : undefined}
                onSubmit={(event) => {
                  event.preventDefault();
                  void submitOrder();
                }}
              >
                <div id={style.checkoutLayout}>
                  <div id={style.formSections}>
                    <Show
                      when={banner() !== undefined || cartIssues().length > 0}
                    >
                      <div id={style.formNotices}>
                        <Show when={banner()}>
                          {(value) => (
                            <InlineBanner
                              tone={value().tone}
                              title={value().title}
                              message={value().message}
                              action={value().action}
                            />
                          )}
                        </Show>
                        <Show when={cartIssues().length > 0}>
                          <InlineBanner
                            tone="warning"
                            title="Review your bag"
                            message={cartIssues()
                              .map((issue) => issue.message)
                              .join(" ")}
                            action={{ label: "Review bag", href: "/bag" }}
                          />
                        </Show>
                      </div>
                    </Show>

                    <section
                      id={style.formSection}
                      aria-labelledby={style.contactHeading}
                    >
                      <h2 id={style.contactHeading}>01 / Contact</h2>
                      <div id={style.fieldRow}>
                        <CheckoutField
                          name="customerName"
                          label="Customer name"
                          value={name()}
                          onInput={changeName}
                          required
                          autocomplete="name"
                          error={fieldError(errors.name)}
                          hint="As it appears on the order."
                        />
                        <CheckoutField
                          name="customerEmail"
                          label="Email address"
                          type="email"
                          value={email()}
                          onInput={changeEmail}
                          required
                          inputMode="email"
                          autocomplete="email"
                          error={fieldError(errors.email)}
                          hint="Order updates go here."
                        />
                      </div>
                      <CheckoutField
                        name="customerContact"
                        label="Contact number"
                        type="tel"
                        value={contact()}
                        onInput={changeContact}
                        required
                        inputMode="tel"
                        autocomplete="tel"
                        error={fieldError(errors.contact)}
                        hint="Mobile or landline, any common format."
                      />
                    </section>

                    <section
                      id={style.formSection}
                      aria-labelledby={style.deliveryHeading}
                    >
                      <h2 id={style.deliveryHeading}>02 / Delivery</h2>
                      <CheckoutField
                        name="customerAddress"
                        label="Delivery address"
                        value={address()}
                        onInput={changeAddress}
                        textarea
                        required
                        autocomplete="street-address"
                        error={fieldError(errors.address)}
                        hint="Unit, street, barangay, city, postal code."
                      />
                    </section>

                    <fieldset
                      id={style.paymentSection}
                      aria-labelledby={style.paymentHeading}
                    >
                      <legend id={style.paymentHeading}>03 / Payment</legend>
                      <div id={style.paymentOptions}>
                        <For each={paymentMethods}>
                          {(method) => (
                            <PaymentOption
                              name="paymentMethod"
                              value={method.value}
                              label={method.label}
                              note={method.note}
                              meta="No fee"
                              checked={payment() === method.value}
                              onSelect={changePayment}
                            />
                          )}
                        </For>
                      </div>
                      <Show when={errors.payment.length > 0}>
                        <p id={style.paymentError} role="alert">
                          {errors.payment}
                        </p>
                      </Show>
                    </fieldset>

                    <section
                      id={style.formSection}
                      aria-labelledby={style.notesHeading}
                    >
                      <h2 id={style.notesHeading}>04 / Order notes</h2>
                      <CheckoutField
                        name="orderNotes"
                        label="Order notes (optional)"
                        value={notes()}
                        onInput={changeNotes}
                        textarea
                        error={fieldError(errors.notes)}
                        hint="Optional. Delivery instructions only."
                      />
                    </section>
                  </div>

                  <OrderSummary
                    lines={cartState.cart().lines}
                    lineCount={cartState.cart().itemCount}
                    pieceCount={cartState.cart().pieceCount}
                    subtotalCents={cartState.cart().subtotalCents}
                    totalCents={cartState.cart().totalCents}
                    submitting={submitting()}
                    disabled={
                      !ready() ||
                      !cartState.cart().checkoutReady ||
                      needsReview()
                    }
                    reviewHref={needsReview() ? "/bag" : undefined}
                  />
                </div>
              </form>
            </Show>
          </div>
        </StoreLayout>
      </Loading>
    </Errored>
  );
}
