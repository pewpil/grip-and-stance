import { createSignal, Show } from "solid-js";
import type { Signal } from "solid-js";
import type { JSX } from "@solidjs/web";
import style from "../../styles/components/landing/Newsletter.module.css";

type NewsletterStatus = "idle" | "error" | "success";

const emailPattern: RegExp = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

export function Newsletter(): JSX.Element {
  const [email, setEmail]: Signal<string> = createSignal<string>("");
  const [status, setStatus]: Signal<NewsletterStatus> =
    createSignal<NewsletterStatus>("idle");
  const [message, setMessage]: Signal<string> = createSignal<string>("");

  const handleSubmit: (
    event: SubmitEvent & { currentTarget: HTMLFormElement },
  ) => void = (event: SubmitEvent & { currentTarget: HTMLFormElement }) => {
    event.preventDefault();
    const value: string = email().trim();

    if (!value) {
      setStatus("error");
      setMessage("Enter your email to join the list.");
      return;
    }

    if (!emailPattern.test(value)) {
      setStatus("error");
      setMessage("Enter an email like ana.reyes@email.com.");
      return;
    }

    setStatus("success");
    setMessage("You are on the list. Watch your inbox for the next drop.");
  };

  const handleInput: (
    event: InputEvent & { currentTarget: HTMLInputElement },
  ) => void = (event: InputEvent & { currentTarget: HTMLInputElement }) => {
    setEmail(event.currentTarget.value);

    if (status() !== "idle") {
      setStatus("idle");
      setMessage("");
    }
  };

  return (
    <section id={style.newsletter} aria-labelledby={style.newsletterTitle}>
      <div id={style.newsletterInner}>
        <div id={style.newsletterCopy}>
          <h2 id={style.newsletterTitle}>Join the stance.</h2>
          <p>
            Early access to drops, training notes, and Manila community runs.
          </p>
        </div>
        <form id={style.newsletterForm} onSubmit={handleSubmit} novalidate>
          <label for={style.newsletterEmail}>Email address</label>
          <div id={style.newsletterFields}>
            <input
              id={style.newsletterEmail}
              name="email"
              type="email"
              autocomplete="email"
              inputmode="email"
              placeholder="you@example.com"
              value={email()}
              aria-invalid={status() === "error" ? "true" : "false"}
              aria-describedby={
                status() === "idle"
                  ? style.newsletterHelper
                  : `${style.newsletterHelper} ${style.newsletterStatus}`
              }
              onInput={handleInput}
            />
            <button id={style.newsletterSubmit} type="submit">
              Join
            </button>
          </div>
          <p id={style.newsletterHelper}>No spam. Unsubscribe at any time.</p>
          <p
            id={style.newsletterStatus}
            class={{
              [style.newsletterStatusError]: status() === "error",
              [style.newsletterStatusSuccess]: status() === "success",
            }}
            aria-live="polite"
            aria-atomic="true"
          >
            <Show when={status() !== "idle"}>{message()}</Show>
          </p>
        </form>
      </div>
    </section>
  );
}
