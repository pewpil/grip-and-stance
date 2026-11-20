/**
 * Money helpers. All amounts are integer centavos so totals never drift.
 *
 * Pure and isomorphic: the storefront, the admin, and the server service all
 * format the same centavos with the same rules.
 */

const pesoFormatter = new Intl.NumberFormat("en-PH", {
  minimumFractionDigits: 0,
  maximumFractionDigits: 0,
});

/** Format integer centavos as `₱1,290.00`. */
export function formatPeso(cents: number): string {
  const rounded = Math.round(cents);
  const sign = rounded < 0 ? "-" : "";
  const absolute = Math.abs(rounded);
  const pesos = Math.floor(absolute / 100);
  const centavos = String(absolute % 100).padStart(2, "0");
  return `${sign}₱${pesoFormatter.format(pesos)}.${centavos}`;
}

/** Parse a `₱1,290.00`-style string into integer centavos, or null. */
export function parsePesoToCents(input: string): number | null {
  const normalised = input.replace(/[₱,\s]/g, "");
  if (!/^\d+(\.\d{1,2})?$/.test(normalised)) return null;

  const [pesos, fraction = ""] = normalised.split(".");
  const centavos = Number(`${fraction}00`.slice(0, 2));
  return Number(pesos) * 100 + centavos;
}
