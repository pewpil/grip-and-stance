/**
 * Local demo catalog used as the DEV server fallback for the featured products.
 *
 * DEVELOPMENT ONLY. `src/routes/(gui)/index.tsx` reaches for this catalog only
 * when the featured server call rejects in development, so the landing page can
 * still render four real product cards while Postgres is unavailable. The
 * production path always uses `listProducts` and never imports a fallback.
 */
import garmentShorts from "../assets/garments/garment-shorts.svg";
import garmentShell from "../assets/garments/garment-shell.svg";
import garmentTee from "../assets/garments/garment-tee.svg";
import type {
  CategoryView,
  ProductListResult,
  ProductView,
  StorefrontCategory,
} from "../lib/shop/contract";

const trainingCategory: CategoryView = {
  id: "demo-category-training",
  slug: "training",
  name: "Training",
};

const runningCategory: CategoryView = {
  id: "demo-category-running",
  slug: "running",
  name: "Running",
};

const courtCategory: CategoryView = {
  id: "demo-category-court",
  slug: "court",
  name: "Court",
};

const demoCategories: StorefrontCategory[] = [
  { ...trainingCategory, productCount: 2 },
  { ...runningCategory, productCount: 1 },
  { ...courtCategory, productCount: 1 },
];

const demoProducts: ProductView[] = [
  {
    id: "demo-stance-pro-tee",
    slug: "stance-pro-tee",
    sku: "GS-TEE-01",
    name: "Stance Pro Tee",
    category: trainingCategory,
    priceCents: 129000,
    stock: 24,
    active: true,
    description:
      "Midweight loop-back knit with a boxy chest and a cropped waist. Built for lifting, cut for the street, finished with a bound neck that keeps its shape through the wash.",
    care: "Cold wash, line dry.",
    variant: "size M",
    image: garmentTee,
    available: true,
  },
  {
    id: "demo-tempo-training-tank",
    slug: "tempo-training-tank",
    sku: "GS-TNK-01",
    name: "Tempo Training Tank",
    category: trainingCategory,
    priceCents: 119000,
    stock: 18,
    active: true,
    description:
      "An open-knit tank with bonded seams that sit flat under a vest. Moves air where the session gets hottest.",
    care: "Cold wash, line dry.",
    variant: "size S",
    image: garmentTee,
    available: true,
  },
  {
    id: "demo-court-short",
    slug: "court-short",
    sku: "GS-CRT-01",
    name: "Court Short",
    category: courtCategory,
    priceCents: 159000,
    stock: 21,
    active: true,
    description:
      "A 7-inch woven short with a gusseted liner and a ball pocket that stays flat through a slide. Cut for the baseline, light enough for the walk home.",
    care: "Cold wash, line dry.",
    variant: "size 32",
    image: garmentShorts,
    available: true,
  },
  {
    id: "demo-shell-running-jacket",
    slug: "shell-running-jacket",
    sku: "GS-SHL-01",
    name: "Shell Running Jacket",
    category: runningCategory,
    priceCents: 349000,
    stock: 9,
    active: true,
    description:
      "A lightweight ripstop shell with taped seams and a packable hood. Cuts wind on the warm-up and folds into its own pocket for the run home.",
    care: "Wipe clean, do not iron.",
    variant: "size M",
    image: garmentShell,
    available: true,
  },
];

export const demoFeaturedProducts: ProductListResult = {
  items: demoProducts,
  total: 4,
  categories: demoCategories,
};
