/**
 * Maps the database image reference to a browser asset URL.
 *
 * Seed products store repository references such as
 * `src/assets/garments/garment-tee.svg`; admin-created products may store an
 * `https://` URL or a single-leading-slash public path. Unknown references
 * return `undefined` so the caller can render its media-slot fallback.
 */
import garmentHoodie from "../../assets/garments/garment-hoodie.svg";
import garmentLeggings from "../../assets/garments/garment-leggings.svg";
import garmentShell from "../../assets/garments/garment-shell.svg";
import garmentShorts from "../../assets/garments/garment-shorts.svg";
import garmentTee from "../../assets/garments/garment-tee.svg";

const garmentAssets: Record<string, string> = {
  "garment-hoodie.svg": garmentHoodie,
  "garment-leggings.svg": garmentLeggings,
  "garment-shell.svg": garmentShell,
  "garment-shorts.svg": garmentShorts,
  "garment-tee.svg": garmentTee,
};

export function resolveProductImage(reference: string): string | undefined {
  const value: string = reference.trim();
  if (value.length === 0) return undefined;

  if (value.startsWith("https://")) return value;
  if (value.startsWith("/") && !value.startsWith("//")) return value;

  if (value.startsWith("src/assets/garments/")) {
    const name: string = value.slice("src/assets/garments/".length);
    return garmentAssets[name];
  }

  return undefined;
}
