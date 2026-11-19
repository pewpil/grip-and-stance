import garmentHoodie from "../../assets/garments/garment-hoodie.svg";
import garmentLeggings from "../../assets/garments/garment-leggings.svg";
import garmentShell from "../../assets/garments/garment-shell.svg";
import garmentShorts from "../../assets/garments/garment-shorts.svg";
import garmentTee from "../../assets/garments/garment-tee.svg";
import type { Category, Product } from "./types";

/**
 * Seed catalog for the temporary UI adapter.
 *
 * 11 product records: 9 active (8 in stock, 1 out of stock) and 2 inactive.
 * Prices are integer centavos.
 */

export const seedCategories: readonly Category[] = [
  { slug: "training", name: "Training" },
  { slug: "running", name: "Running" },
  { slug: "court", name: "Court" },
  { slug: "studio", name: "Studio" },
  { slug: "recovery", name: "Recovery" },
];

export const seedProducts: readonly Product[] = [
  {
    id: "stance-pro-tee",
    slug: "stance-pro-tee",
    sku: "GS-TEE-01",
    name: "Stance Pro Tee",
    category: "training",
    priceCents: 129000,
    stock: 24,
    active: true,
    description:
      "Midweight loop-back knit with a boxy chest and a cropped waist. Built for lifting, cut for the street, finished with a bound neck that keeps its shape through the wash.",
    care: "Cold wash, line dry.",
    variant: "size M",
    garment: garmentTee,
  },
  {
    id: "kinetic-hoodie",
    slug: "kinetic-hoodie",
    sku: "GS-HOD-01",
    name: "Kinetic Hoodie",
    category: "training",
    priceCents: 289000,
    stock: 12,
    active: true,
    isNew: true,
    description:
      "A dense brushed fleece with a dropped shoulder and a double-layer hood. Warm-up weight that holds its line from the first set to the last.",
    care: "Cold wash inside out, line dry.",
    variant: "size L",
    garment: garmentHoodie,
  },
  {
    id: "anchor-crew-sock",
    slug: "anchor-crew-sock",
    sku: "GS-SOCK-01",
    name: "Anchor Crew Sock",
    category: "training",
    priceCents: 39000,
    stock: 40,
    active: true,
    description:
      "Ribbed crew sock with a cushioned heel and a compressive arch band. Stays put under a heavy session without squeezing the calf.",
    care: "Machine wash cold, tumble dry low.",
    variant: "one size",
  },
  {
    id: "grid-shell-jacket",
    slug: "grid-shell-jacket",
    sku: "GS-SHL-01",
    name: "Grid Shell Jacket",
    category: "training",
    priceCents: 369000,
    stock: 6,
    active: true,
    description:
      "A lightweight ripstop shell with taped seams and a packable hood. Cuts wind on the walk to the gym and folds into its own pocket.",
    care: "Wipe clean, do not iron.",
    variant: "size M",
    garment: garmentShell,
  },
  {
    id: "baseline-legging",
    slug: "baseline-legging",
    sku: "GS-LEG-01",
    name: "Baseline Legging",
    category: "training",
    priceCents: 219000,
    stock: 14,
    active: true,
    description:
      "High-rise Compressive knit with a wide waistband and a hidden key pocket. Opaque through every squat, cool through every interval.",
    care: "Cold wash, hang dry.",
    variant: "size S",
    garment: garmentLeggings,
  },
  {
    id: "pace-7-short",
    slug: "pace-7-short",
    sku: "GS-SHT-01",
    name: 'Pace 7" Short',
    category: "running",
    priceCents: 149000,
    stock: 32,
    active: true,
    description:
      "A 7-inch woven short with a lined brief and a rear zip pocket. Light enough for tempo work, structured enough for the long run.",
    care: "Cold wash, line dry.",
    variant: "size 32",
    garment: garmentShorts,
  },
  {
    id: "tempo-tank",
    slug: "tempo-tank",
    sku: "GS-TNK-01",
    name: "Tempo Tank",
    category: "running",
    priceCents: 119000,
    stock: 18,
    active: true,
    description:
      "An open-knit tank with bonded seams that sit flat under a vest. Moves air where the run gets hottest.",
    care: "Cold wash, line dry.",
    variant: "size S",
    garment: garmentTee,
  },
  {
    id: "court-low",
    slug: "court-low",
    sku: "GS-SHO-01",
    name: "Court Low",
    category: "court",
    priceCents: 429000,
    stock: 0,
    active: true,
    description:
      "A low-profile court shoe with a full-grain upper and a herringbone outsole. Built for hard stops on hard courts.",
    care: "Brush clean, air dry.",
    variant: "size 9",
  },
  {
    id: "court-short",
    slug: "court-short",
    sku: "GS-CRT-01",
    name: "Court Short",
    category: "court",
    priceCents: 139000,
    stock: 10,
    active: true,
    description:
      "A relaxed court short with deep side pockets and a drawcord waist. Cut to move laterally without catching.",
    care: "Cold wash, line dry.",
    variant: "size M",
    garment: garmentShorts,
  },
  {
    id: "studio-tee",
    slug: "studio-tee",
    sku: "GS-STD-01",
    name: "Studio Tee",
    category: "studio",
    priceCents: 109000,
    stock: 20,
    active: false,
    description:
      "A soft combed-cotton tee for the studio floor. Relaxed through the body with a clean, finished hem.",
    care: "Cold wash, line dry.",
    variant: "size M",
    garment: garmentTee,
  },
  {
    id: "recovery-slide",
    slug: "recovery-slide",
    sku: "GS-REC-01",
    name: "Recovery Slide",
    category: "recovery",
    priceCents: 189000,
    stock: 8,
    active: false,
    description:
      "A moulded footbed slide with a soft strap. For the walk home and the rest day after.",
    care: "Wipe clean, air dry.",
    variant: "size 9",
  },
];
