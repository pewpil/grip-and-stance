import { createSignal, For, Show } from "solid-js";
import { createStore } from "solid-js";
import { useNavigate } from "@solidjs/router";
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
import { useShop } from "../../lib/shop/store";
import type { PaymentMethod } from "../../lib/shop/types";
import style from "../../styles/pages/(gui)/checkout.module.css";

type CheckoutErrors = {
  name: string;
  email: string;
  contact: string;
  address: string;
  payment: string;
  notes: string;
};

type Banner = {
  tone: InlineBannerTone;
  title: string;
  message: string;
  action?: { label: string; href: string };
};

const emptyErrors: CheckoutErrors = {
  name: "",
  email: "",
  contact: "",
  address: "",
  payment: "",
  notes: "",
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

export default function CheckoutPage() {
  const shop = useShop();
  const navigate = useNavigate();

  const [name, setName] = createSignal("");
  const [email, setEmail] = createSignal("");
  const [contact, setContact] = createSignal("");
  const [address, setAddress] = createSignal("");
  const [payment, setPayment] = createSignal<PaymentMethod>("cod");
  const [notes, setNotes] = createSignal("");
  const [submitting, setSubmitting] = createSignal(false);
  const [banner, setBanner] = createSignal<Banner>();

  const [errors, setErrors] = createStore<CheckoutErrors>({ ...emptyErrors });

  const fieldError = (value: string) =>
    value.length > 0 ? value : undefined;

  const clearError = (key: keyof CheckoutErrors) => {
    if (errors[key].length === 0) return;
    setErrors((draft) => {
      draft[key] = "";
    });
  };

  const changeName = (value: string) => {
    setName(value);
    clearError("name");
  };

  const changeEmail = (value: string) => {
    setEmail(value);
    clearError("email");
  };

  const changeContact = (value: string) => {
    setContact(value);
    clearError("contact");
  };

  const changeAddress = (value: string) => {
    setAddress(value);
    clearError("address");
  };

  const changePayment = (value: PaymentMethod) => {
    setPayment(value);
    clearError("payment");
  };

  const changeNotes = (value: string) => {
    setNotes(value);
    clearError("notes");
  };

  const validate = (): CheckoutErrors => {
    const next: CheckoutErrors = { ...emptyErrors };

    if (name().trim().length === 0) {
      next.name = "Enter a full name.";
    }

    const emailValue = email().trim();
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailValue)) {
      next.email = "Enter an email like name@example.com.";
    }

    const digits = contact().replace(/\D/g, "");
    if (contact().trim().length === 0 || digits.length < 7) {
      next.contact = "Enter a contact number.";
    }

    if (address().trim().length === 0) {
      next.address = "Enter the delivery address.";
    }

    if (
      payment() !== "cod" &&
      payment() !== "ewallet" &&
      payment() !== "bank-transfer"
    ) {
      next.payment = "Choose a payment method.";
    }

    if (notes().trim().length > 500) {
      next.notes = "Keep order notes under 500 characters.";
    }

    return next;
  };

  const applyErrors = (next: CheckoutErrors) => {
    setErrors((draft) => {
      draft.name = next.name;
      draft.email = next.email;
      draft.contact = next.contact;
      draft.address = next.address;
      draft.payment = next.payment;
      draft.notes = next.notes;
    });
  };

  const focusFirstInvalid = (next: CheckoutErrors) => {
    const fieldIds: Record<string, string> = {
      name: "customerName",
      email: "customerEmail",
      contact: "customerContact",
      address: "customerAddress",
    };
    const key = Object.keys(fieldIds).find(
      (field) => next[field as keyof CheckoutErrors].length > 0,
    );
    if (!key) return;
    document.getElementById(fieldIds[key])?.focus();
  };

  const submitOrder = async () => {
    if (submitting()) return;

    const next = validate();
    applyErrors(next);

    if (Object.values(next).some((message) => message.length > 0)) {
      setBanner({
        tone: "critical",
        title: "Check your details",
        message: "Some required fields are missing or invalid.",
      });
      focusFirstInvalid(next);
      return;
    }

    setBanner(undefined);
    setSubmitting(true);

    // Yield one task so the disabled/loading state paints before the mock saves.
    await new Promise<void>((resolve) => {
      setTimeout(resolve, 0);
    });

    const result = shop.createOrder({
      name: name().trim(),
      email: email().trim(),
      contact: contact().trim(),
      address: address().trim(),
      paymentMethod: payment(),
      notes: notes().trim(),
    });

    if (!result.ok) {
      if (result.reason === "price-change") {
        setBanner({
          tone: "warning",
          title: "Price or availability changed",
          message:
            "Review your bag to accept the new price, then check out again.",
          action: { label: "Review bag", href: "/bag" },
        });
      } else if (result.reason === "availability") {
        setBanner({
          tone: "warning",
          title: "Price or availability changed",
          message:
            "One or more items in your bag are no longer available. Review your bag to continue.",
          action: { label: "Review bag", href: "/bag" },
        });
      } else {
        setBanner({
          tone: "critical",
          title: "Your bag is empty",
          message: "Add something to your bag before checking out.",
          action: { label: "Shop all", href: "/shop" },
        });
      }
      setSubmitting(false);
      return;
    }

    setSubmitting(false);
    navigate(`/order/${result.order.orderNumber}`);
  };

  return (
    <StoreLayout>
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
          when={shop.hydrated()}
          fallback={
            <div id={style.emptyWrap}>
              <LoadingState label="Loading checkout" />
            </div>
          }
        >
          <Show
            when={shop.cartLines().length > 0}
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
            novalidate
            aria-busy={submitting() ? "true" : undefined}
            onSubmit={(event) => {
              event.preventDefault();
              void submitOrder();
            }}
          >
            <div id={style.checkoutLayout}>
              <div id={style.formSections}>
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

                <section
                  id={style.formSection}
                  aria-labelledby={style.contactHeading}
                >
                  <h2 id={style.contactHeading}>01 / Contact</h2>
                  <div id={style.fieldRow}>
                    <CheckoutField
                      id="customerName"
                      label="Customer name"
                      value={name()}
                      onInput={changeName}
                      required
                      autocomplete="name"
                      error={fieldError(errors.name)}
                      hint="As it appears on the order."
                    />
                    <CheckoutField
                      id="customerEmail"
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
                    id="customerContact"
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
                    id="customerAddress"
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
                    id="orderNotes"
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
                lines={shop.cartLines()}
                lineCount={shop.cartLineCount()}
                pieceCount={shop.cartPieceCount()}
                subtotalCents={shop.subtotalCents()}
                totalCents={shop.totalCents()}
                submitting={submitting()}
                disabled={submitting()}
              />
            </div>
          </form>
          </Show>
        </Show>
      </div>
    </StoreLayout>
  );
}
