/**
 * Admin display formatting.
 *
 * Dates are formatted in a fixed timezone so the server render and the
 * hydrated client render produce the same string. All money stays integer
 * centavos; nothing here calculates a total.
 */
import type { AdminProductView, OrderStatus } from "../shop/contract";

const MANILA: string = "Asia/Manila";

const dateFormatter: Intl.DateTimeFormat = new Intl.DateTimeFormat("en-GB", {
  day: "2-digit",
  month: "short",
  year: "numeric",
  timeZone: MANILA,
});

const dateLongFormatter: Intl.DateTimeFormat = new Intl.DateTimeFormat("en-GB", {
  day: "2-digit",
  month: "short",
  year: "numeric",
  timeZone: MANILA,
});

const timeFormatter: Intl.DateTimeFormat = new Intl.DateTimeFormat("en-GB", {
  hour: "2-digit",
  minute: "2-digit",
  hour12: false,
  timeZone: MANILA,
});

function toDate(iso: string): Date | null {
  const date: Date = new Date(iso);
  return Number.isNaN(date.getTime()) ? null : date;
}

/** `11 Nov 2026 · 13:02` — the admin list and detail format. */
export function formatAdminDate(iso: string): string {
  const date: Date | null = toDate(iso);
  if (!date) return "—";
  return `${dateFormatter.format(date)} · ${timeFormatter.format(date)}`;
}

/** `11 Nov 2026` without a time. */
export function formatAdminDay(iso: string): string {
  const date: Date | null = toDate(iso);
  return date ? dateLongFormatter.format(date) : "—";
}

/** `13:02` — used in the status timeline. */
export function formatAdminTime(iso: string): string {
  const date: Date | null = toDate(iso);
  return date ? timeFormatter.format(date) : "—";
}

/** `1290.00` — the editable price field without the peso sign or separators. */
export function formatPesoInput(cents: number): string {
  return (cents / 100).toFixed(2);
}

/** `A`, `AB`, `GM` — initials for the topbar avatar. */
export function initials(value: string): string {
  const parts: string[] = value
    .replace(/@.*$/, "")
    .split(/[\s._-]+/)
    .filter((part) => part.length > 0);
  const letters: string[] = parts.slice(0, 2).map((part) => part[0]?.toUpperCase() ?? "");
  return letters.join("") || "GS";
}

export type StatusTone = "neutral" | "success" | "warning" | "critical";

export function orderStatusTone(status: OrderStatus): StatusTone {
  if (status === "Completed") return "success";
  if (status === "Cancelled") return "critical";
  if (status === "Pending") return "warning";
  return "neutral";
}

export type ProductStatusLabel = "Active" | "Inactive" | "Out of stock";

export function productStatus(product: Pick<AdminProductView, "active" | "stock">): {
  label: ProductStatusLabel;
  tone: StatusTone;
} {
  if (!product.active) return { label: "Inactive", tone: "neutral" };
  if (product.stock < 1) return { label: "Out of stock", tone: "warning" };
  return { label: "Active", tone: "success" };
}
