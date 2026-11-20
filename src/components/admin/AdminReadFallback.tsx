import { Show } from "solid-js";
import { EmptyState } from "../shop/EmptyState";
import { AdminRedirect } from "./AdminRedirect";
import type { AdminAccessFailure } from "../../lib/shop/contract";
import type { JSX } from "@solidjs/web";

export type AdminReadFallbackProps = {
  result: AdminAccessFailure;
  onRetry: () => void;
  title?: string;
};

export function AdminReadFallback(props: AdminReadFallbackProps): JSX.Element {
  return (
    <Show
      when={props.result.code === "unauthorized"}
      fallback={
        <EmptyState
          icon="search"
          title={props.title ?? "Could not load this page"}
          body={props.result.message}
          actionLabel="Try again"
          onAction={props.onRetry}
        />
      }
    >
      <AdminRedirect
        to="/admin/login?expired=1"
        title="Admin session required"
        body="Your demo session expired. Sign in again to continue."
        label="Go to sign in"
      />
    </Show>
  );
}
