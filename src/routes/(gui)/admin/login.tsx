import {
  createMemo,
  createSignal,
  createStore,
  Errored,
  Loading,
  onFlush,
  Show,
} from "solid-js";
import type { Signal, SourceAccessor, StoreReturn } from "solid-js";
import { useLocation, useNavigate } from "@solidjs/router";
import type { Location, Navigator } from "@solidjs/router";
import monogram from "../../../assets/brand/monogram.svg";
import wordmarkInverse from "../../../assets/brand/wordmark-inverse.svg";
import { AdminButton } from "../../../components/admin/AdminButton";
import { AdminFormField } from "../../../components/admin/AdminFormField";
import { AdminRedirect } from "../../../components/admin/AdminRedirect";
import { InlineBanner, type InlineBannerTone } from "../../../components/shop/InlineBanner";
import { adminLoginSchema } from "../../../lib/shop/contract";
import type { AdminLoginInput, AdminLoginResult, AdminSession } from "../../../lib/shop/contract";
import { adminLogin, getAdminSession } from "../../../server/shop/functions";
import style from "../../../styles/pages/(gui)/admin/login.module.css";
import type { ZodSafeParseResult } from "zod";
import type { JSX } from "@solidjs/web";

type LoginErrors = {
  email: string;
  password: string;
};

type Banner = {
  tone: InlineBannerTone;
  title: string;
  message: string;
};

const emptyErrors: LoginErrors = { email: "", password: "" };

export default function AdminLoginPage(): JSX.Element {
  const navigate: Navigator = useNavigate();
  const location: Location<unknown> = useLocation<unknown>();
  const session: SourceAccessor<AdminSession | null> = createMemo<AdminSession | null>(() => getAdminSession());

  const [email, setEmail]: Signal<string> = createSignal<string>("");
  const [password, setPassword]: Signal<string> = createSignal<string>("");
  const [submitting, setSubmitting]: Signal<boolean> = createSignal<boolean>(false);
  const [banner, setBanner]: Signal<Banner | undefined> = createSignal<Banner>();
  const [errors, setErrors]: StoreReturn<LoginErrors> = createStore<LoginErrors>({
    ...emptyErrors,
  });

  const expired: () => boolean = () => location.query.expired === "1";

  const applyErrors: (next: LoginErrors) => void = (next: LoginErrors) => {
    setErrors((draft) => {
      draft.email = next.email;
      draft.password = next.password;
    });
  };

  const focusFirstInvalid: () => void = () => {
    onFlush(() => {
      document.querySelector<HTMLElement>('[aria-invalid="true"]')?.focus();
    });
  };

  const submit: () => Promise<void> = async () => {
    if (submitting()) return;

    const parsed: ZodSafeParseResult<AdminLoginInput> = adminLoginSchema.safeParse({
      email: email().trim(),
      password: password(),
    });

    if (!parsed.success) {
      const next: LoginErrors = { ...emptyErrors };
      parsed.error.issues.forEach((issue) => {
        const key: string = String(issue.path[0] ?? "");
        if (key === "email") next.email = issue.message;
        if (key === "password") next.password = issue.message;
      });
      applyErrors(next);
      setBanner({
        tone: "critical",
        title: "Check your details",
        message: "Enter the demo email address and password.",
      });
      focusFirstInvalid();
      return;
    }

    applyErrors({ ...emptyErrors });
    setBanner(undefined);
    setSubmitting(true);

    try {
      const result: AdminLoginResult = await adminLogin({
        email: email().trim(),
        password: password(),
      });

      if (result.ok) {
        navigate("/admin", { replace: true });
        return;
      }

      if (result.code === "not-configured") {
        setBanner({
          tone: "warning",
          title: "Demo login is not configured",
          message: result.message,
        });
      } else if (result.code === "rate-limited") {
        setBanner({
          tone: "warning",
          title: "Too many attempts",
          message: `${result.message} Try again in ${result.retryAfterSeconds} seconds.`,
        });
      } else {
        setBanner({
          tone: "critical",
          title: "Could not sign in",
          message: result.message,
        });
        setPassword("");
      }
    } catch {
      setBanner({
        tone: "critical",
        title: "Could not sign in",
        message: "The admin service is unavailable. Try again in a moment.",
      });
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <Errored
      fallback={(_error, reset) => (
        <main id={style.loginPageSingle}>
          <div id={style.loginRedirect}>
            <div id={style.loginErrorCard} role="alert">
              <h1 id={style.loginErrorTitle}>Could not check the session</h1>
              <p id={style.loginErrorBody}>
                The admin session service did not answer. Check your connection
                and try again.
              </p>
              <AdminButton variant="secondary" onClick={reset}>
                Try again
              </AdminButton>
            </div>
          </div>
        </main>
      )}
    >
      <Loading
        fallback={
          <main id={style.loginPageSingle} role="status" aria-live="polite">
            <div id={style.loginLoading}>
              <span id={style.loginSpinner} aria-hidden="true" />
              <p>Checking demo session…</p>
            </div>
          </main>
        }
      >
        <Show
          when={session()}
          fallback={
            <main id={style.loginPage}>
              <section
                id={style.loginBrand}
                aria-label="Grip & Stance admin demo"
              >
                <a id={style.brandLink} href="/">
                  <img
                    id={style.brandMonogram}
                    src={monogram}
                    alt=""
                    width="96"
                    height="96"
                  />
                  <img
                    id={style.brandWordmark}
                    src={wordmarkInverse}
                    alt="Grip & Stance"
                    width="520"
                    height="72"
                  />
                </a>
                <div id={style.brandCopy}>
                  <p id={style.brandEyebrow}>Admin</p>
                  <h1 id={style.brandTitle}>Operate the shop.</h1>
                  <p id={style.brandBody}>
                    Read the figures, manage the catalogue, and move orders
                    through their fixed status chain.
                  </p>
                </div>
                <p id={style.demoChip}>DEMO · SIMULATED LOGIN</p>
              </section>

              <section id={style.loginPanel} aria-labelledby={style.loginHeading}>
                <div id={style.loginCard}>
                  <p id={style.loginEyebrow}>Admin / Sign in</p>
                  <h2 id={style.loginHeading}>Sign in</h2>
                  <p id={style.loginLead}>
                    Use the demo credentials configured on the server.
                  </p>
                  <noscript>
                    <p id={style.loginNoScript}>
                      The admin demo needs JavaScript to sign in.
                    </p>
                  </noscript>

                  <Show when={expired()}>
                    <InlineBanner
                      tone="warning"
                      title="Session expired"
                      message="Your demo admin session ended. Sign in again to continue."
                    />
                  </Show>

                  <Show when={banner()}>
                    {(value) => (
                      <InlineBanner
                        tone={value().tone}
                        title={value().title}
                        message={value().message}
                      />
                    )}
                  </Show>

                  <form
                    id={style.loginForm}
                    novalidate
                    aria-busy={submitting() ? "true" : undefined}
                    onSubmit={(event) => {
                      event.preventDefault();
                      void submit();
                    }}
                  >
                    <AdminFormField
                      label="Email address"
                      type="email"
                      value={email()}
                      required
                      autocomplete="username"
                      inputMode="email"
                      placeholder="admin@gripandstance.demo"
                      error={errors.email || undefined}
                      onInput={(value) => {
                        setEmail(value);
                        if (errors.email.length > 0) {
                          setErrors((draft) => {
                            draft.email = "";
                          });
                        }
                      }}
                    />
                    <AdminFormField
                      label="Password"
                      type="password"
                      value={password()}
                      required
                      autocomplete="current-password"
                      placeholder="Demo password"
                      error={errors.password || undefined}
                      onInput={(value) => {
                        setPassword(value);
                        if (errors.password.length > 0) {
                          setErrors((draft) => {
                            draft.password = "";
                          });
                        }
                      }}
                    />
                    <div id={style.loginActions}>
                      <AdminButton
                        type="submit"
                        variant="primary"
                        pending={submitting()}
                      >
                        {submitting() ? "Signing in…" : "Sign in"}
                      </AdminButton>
                    </div>
                  </form>

                  <p id={style.loginNote}>
                    Simulated authentication only. No real customer accounts are
                    created, and no real credentials are stored.
                  </p>
                  <a id={style.storeLink} href="/">
                    Back to the store
                  </a>
                </div>
              </section>
            </main>
          }
        >
          <main id={style.loginPageSingle}>
            <div id={style.loginRedirect}>
              <AdminRedirect
                to="/admin"
                title="Already signed in"
                body="Taking you to the admin overview."
                label="Open overview"
              />
            </div>
          </main>
        </Show>
      </Loading>
    </Errored>
  );
}
