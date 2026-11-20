/**
 * Idempotent demo seed for Grip & Stance.
 *
 * Run with `npm run db:seed`. Re-running resets the demo catalogue and the six
 * demo orders to these values. Order lines are replaced, not duplicated, and
 * every product/order keeps its identity through its unique natural key.
 *
 * All money is integer centavos. Customer details are fictional.
 */
import 'dotenv/config';
import { PrismaPg } from '@prisma/adapter-pg';
import { PrismaClient } from '@prisma/client';
import type { Category, Order, OrderStatus, PaymentMethod, Product } from '@prisma/client';
import type { DefaultArgs } from '@prisma/client/runtime/client';

const connectionString: string | undefined = process.env.DATABASE_URL;
if (!connectionString) {
  throw new Error('DATABASE_URL is not set. Copy .env.example to .env and start Postgres.');
}

const adapter: PrismaPg = new PrismaPg({ connectionString });
const db: PrismaClient<{ adapter: PrismaPg }, never, DefaultArgs> = new PrismaClient({ adapter });

type CategorySeed = {
  name: string;
  slug: string;
};

type ProductSeed = {
  name: string;
  slug: string;
  sku: string;
  categorySlug: string;
  priceCents: number;
  stock: number;
  active: boolean;
  description: string;
  care: string;
  variant: string;
  image: string;
};

type OrderLineSeed = {
  productSlug: string;
  quantity: number;
};

type OrderSeed = {
  orderNumber: string;
  customerName: string;
  email: string;
  contact: string;
  address: string;
  paymentMethod: PaymentMethod;
  notes: string | null;
  status: OrderStatus;
  createdAt: string;
  confirmedAt?: string;
  preparingAt?: string;
  shippedAt?: string;
  completedAt?: string;
  cancelledAt?: string;
  lines: OrderLineSeed[];
};

type OrderFields = {
  customerName: string;
  email: string;
  emailNormalized: string;
  contact: string;
  address: string;
  paymentMethod: PaymentMethod;
  notes: string | null;
  status: OrderStatus;
  subtotalCents: number;
  totalCents: number;
  createdAt: Date;
  confirmedAt: Date | null;
  preparingAt: Date | null;
  shippedAt: Date | null;
  completedAt: Date | null;
  cancelledAt: Date | null;
};

type SeededOrder = {
  orderNumber: string;
  emailNormalized: string;
  status: OrderStatus;
  totalCents: number;
  items: { snapshotName: string; quantity: number; lineTotalCents: number }[];
};

type SeedSummary = {
  categories: number;
  categoryCounts: Record<string, number>;
  products: number;
  activeProducts: number;
  activeInStock: number;
  activeOutOfStock: number;
  inactiveProducts: number;
  orders: number;
  orderItems: number;
  customers: string[];
  demoOrder: SeededOrder | undefined;
};

const categories: CategorySeed[] = [
  { name: 'Training', slug: 'training' },
  { name: 'Running', slug: 'running' },
  { name: 'Court', slug: 'court' },
  { name: 'Recovery', slug: 'recovery' },
  { name: 'Studio', slug: 'studio' },
];

// 11 records: 8 active in stock, 1 active out of stock, 2 inactive.
// Category split matches the admin design frames: 3 / 3 / 2 / 2 / 1.
const expectedCategoryCounts: Record<string, number> = {
  training: 3,
  running: 3,
  court: 2,
  recovery: 2,
  studio: 1,
};

const products: ProductSeed[] = [
  {
    name: 'Stance Pro Tee',
    slug: 'stance-pro-tee',
    sku: 'GS-TEE-01',
    categorySlug: 'training',
    priceCents: 129000,
    stock: 24,
    active: true,
    description:
      'Midweight loop-back knit with a boxy chest and a cropped waist. Built for lifting, cut for the street, finished with a bound neck that keeps its shape through the wash.',
    care: 'Cold wash, line dry.',
    variant: 'size M',
    image: 'src/assets/garments/garment-tee.svg',
  },
  {
    name: 'Kinetic Hoodie',
    slug: 'kinetic-hoodie',
    sku: 'GS-HOD-01',
    categorySlug: 'training',
    priceCents: 289000,
    stock: 12,
    active: true,
    description:
      'A dense brushed fleece with a dropped shoulder and a double-layer hood. Warm-up weight that holds its line from the first set to the last.',
    care: 'Cold wash inside out, line dry.',
    variant: 'size L',
    image: 'src/assets/garments/garment-hoodie.svg',
  },
  {
    name: 'Anchor Crew Sock',
    slug: 'anchor-crew-sock',
    sku: 'GS-SOCK-01',
    categorySlug: 'training',
    priceCents: 39000,
    stock: 40,
    active: true,
    description:
      'Ribbed crew sock with a cushioned heel and a compressive arch band. Stays put under a heavy session without squeezing the calf.',
    care: 'Machine wash cold, tumble dry low.',
    variant: 'one size',
    image: 'src/assets/garments/garment-tee.svg',
  },
  {
    name: 'Grid Shell Jacket',
    slug: 'grid-shell-jacket',
    sku: 'GS-SHL-01',
    categorySlug: 'running',
    priceCents: 369000,
    stock: 6,
    active: true,
    description:
      'A lightweight ripstop shell with taped seams and a packable hood. Cuts wind on the walk to the gym and folds into its own pocket.',
    care: 'Wipe clean, do not iron.',
    variant: 'size M',
    image: 'src/assets/garments/garment-shell.svg',
  },
  {
    name: 'Baseline Legging',
    slug: 'baseline-legging',
    sku: 'GS-LEG-01',
    categorySlug: 'recovery',
    priceCents: 219000,
    stock: 14,
    active: true,
    description:
      'High-rise compressive knit with a wide waistband and a hidden key pocket. Opaque through every squat, cool through every interval.',
    care: 'Cold wash, hang dry.',
    variant: 'size S',
    image: 'src/assets/garments/garment-leggings.svg',
  },
  {
    name: 'Pace 7" Short',
    slug: 'pace-7-short',
    sku: 'GS-SHT-01',
    categorySlug: 'running',
    priceCents: 149000,
    stock: 32,
    active: true,
    description:
      'A 7-inch woven short with a lined brief and a rear zip pocket. Light enough for tempo work, structured enough for the long run.',
    care: 'Cold wash, line dry.',
    variant: 'size 32',
    image: 'src/assets/garments/garment-shorts.svg',
  },
  {
    name: 'Tempo Tank',
    slug: 'tempo-tank',
    sku: 'GS-TNK-01',
    categorySlug: 'running',
    priceCents: 119000,
    stock: 18,
    active: true,
    description:
      'An open-knit tank with bonded seams that sit flat under a vest. Moves air where the run gets hottest.',
    care: 'Cold wash, line dry.',
    variant: 'size S',
    image: 'src/assets/garments/garment-tee.svg',
  },
  {
    name: 'Court Low',
    slug: 'court-low',
    sku: 'GS-SHO-01',
    categorySlug: 'court',
    priceCents: 429000,
    stock: 0,
    active: true,
    description:
      'A low-profile court shoe with a full-grain upper and a herringbone outsole. Built for hard stops on hard courts.',
    care: 'Brush clean, air dry.',
    variant: 'size 9',
    image: 'src/assets/garments/garment-shorts.svg',
  },
  {
    name: 'Court Short',
    slug: 'court-short',
    sku: 'GS-CRT-01',
    categorySlug: 'court',
    priceCents: 139000,
    stock: 10,
    active: true,
    description:
      'A relaxed court short with deep side pockets and a drawcord waist. Cut to move laterally without catching.',
    care: 'Cold wash, line dry.',
    variant: 'size M',
    image: 'src/assets/garments/garment-shorts.svg',
  },
  {
    name: 'Studio Tee',
    slug: 'studio-tee',
    sku: 'GS-STD-01',
    categorySlug: 'studio',
    priceCents: 109000,
    stock: 20,
    active: false,
    description:
      'A soft combed-cotton tee for the studio floor. Relaxed through the body with a clean, finished hem.',
    care: 'Cold wash, line dry.',
    variant: 'size M',
    image: 'src/assets/garments/garment-tee.svg',
  },
  {
    name: 'Recovery Slide',
    slug: 'recovery-slide',
    sku: 'GS-REC-01',
    categorySlug: 'recovery',
    priceCents: 189000,
    stock: 8,
    active: false,
    description:
      'A moulded footbed slide with a soft strap. For the walk home and the rest day after.',
    care: 'Wipe clean, air dry.',
    variant: 'size 9',
    image: 'src/assets/garments/garment-tee.svg',
  },
];

/**
 * GS-2026-0148 is the demo order shown across the design frames:
 * 3 lines / 4 pieces and ₱4,660.00.
 */
const orders: OrderSeed[] = [
  {
    orderNumber: 'GS-2026-0148',
    customerName: 'Mara Reyes',
    email: 'Mara.Reyes@Example.com',
    contact: '+63 917 555 0148',
    address: 'Unit 12B, Lumen Residences, 221 Del Monte Ave, Quezon City',
    paymentMethod: 'COD',
    notes: "Leave with the building concierge if I'm out.",
    status: 'Shipped',
    createdAt: '2026-11-11T13:02:00+08:00',
    confirmedAt: '2026-11-11T13:40:00+08:00',
    preparingAt: '2026-11-11T14:12:00+08:00',
    shippedAt: '2026-11-11T15:20:00+08:00',
    lines: [
      { productSlug: 'pace-7-short', quantity: 2 },
      { productSlug: 'stance-pro-tee', quantity: 1 },
      { productSlug: 'anchor-crew-sock', quantity: 1 },
    ],
  },
  {
    orderNumber: 'GS-2026-0149',
    customerName: 'Diego Villanueva',
    email: 'diego.villanueva@example.com',
    contact: '+63 918 555 0192',
    address: '48 Mabini St, Barangay Poblacion, Makati City',
    paymentMethod: 'Ewallet',
    notes: null,
    status: 'Completed',
    createdAt: '2026-10-28T10:24:00+08:00',
    confirmedAt: '2026-10-28T10:40:00+08:00',
    preparingAt: '2026-10-28T11:05:00+08:00',
    shippedAt: '2026-10-29T08:30:00+08:00',
    completedAt: '2026-10-30T14:10:00+08:00',
    lines: [
      { productSlug: 'kinetic-hoodie', quantity: 1 },
      { productSlug: 'baseline-legging', quantity: 1 },
    ],
  },
  {
    orderNumber: 'GS-2026-0150',
    customerName: 'Camille Bautista',
    email: 'camille.bautista@example.com',
    contact: '+63 916 555 0133',
    address: '7F Summit Tower, 1502 Ortigas Ave, Pasig City',
    paymentMethod: 'BankTransfer',
    notes: 'Please call before delivery.',
    status: 'Cancelled',
    createdAt: '2026-11-09T16:45:00+08:00',
    confirmedAt: '2026-11-09T17:02:00+08:00',
    cancelledAt: '2026-11-09T17:30:00+08:00',
    lines: [
      { productSlug: 'grid-shell-jacket', quantity: 1 },
      { productSlug: 'tempo-tank', quantity: 1 },
    ],
  },
  {
    orderNumber: 'GS-2026-0151',
    customerName: 'Noel Aquino',
    email: 'noel.aquino@example.com',
    contact: '+63 920 555 0164',
    address: '22 Sampaguita St, Barangay San Antonio, Pasig City',
    paymentMethod: 'COD',
    notes: null,
    status: 'Preparing',
    createdAt: '2026-11-12T08:40:00+08:00',
    confirmedAt: '2026-11-12T09:05:00+08:00',
    preparingAt: '2026-11-12T09:30:00+08:00',
    lines: [
      { productSlug: 'baseline-legging', quantity: 2 },
      { productSlug: 'anchor-crew-sock', quantity: 2 },
    ],
  },
  {
    orderNumber: 'GS-2026-0152',
    customerName: 'Mara Reyes',
    email: 'MARA.REYES@example.com',
    contact: '+63 917 555 0148',
    address: 'Unit 12B, Lumen Residences, 221 Del Monte Ave, Quezon City',
    paymentMethod: 'Ewallet',
    notes: null,
    status: 'Confirmed',
    createdAt: '2026-11-12T08:05:00+08:00',
    confirmedAt: '2026-11-12T08:20:00+08:00',
    lines: [
      { productSlug: 'tempo-tank', quantity: 1 },
      { productSlug: 'court-short', quantity: 1 },
    ],
  },
  {
    orderNumber: 'GS-2026-0153',
    customerName: 'Elena Cruz',
    email: 'elena.cruz@example.com',
    contact: '+63 915 555 0177',
    address: '31 Estrella St, Barangay Bel-Air, Makati City',
    paymentMethod: 'COD',
    notes: null,
    status: 'Pending',
    createdAt: '2026-11-12T09:15:00+08:00',
    lines: [
      { productSlug: 'grid-shell-jacket', quantity: 1 },
      { productSlug: 'pace-7-short', quantity: 2 },
    ],
  },
];

function normalizeEmail(email: string): string {
  return email.trim().toLowerCase();
}

function normalizeName(name: string): string {
  return name.trim().toLowerCase();
}

function at(iso: string): Date {
  return new Date(iso);
}

async function main(): Promise<void> {
  const productBySlug: Map<string, ProductSeed> = new Map<string, ProductSeed>(
    products.map((product): [string, ProductSeed] => [product.slug, product]),
  );

  const summary: SeedSummary = await db.$transaction(
    async (tx) => {
      const categoryIds: Map<string, string> = new Map<string, string>();

      for (const category of categories) {
        const row: Category = await tx.category.upsert({
          where: { slug: category.slug },
          create: {
            name: category.name,
            nameNormalized: normalizeName(category.name),
            slug: category.slug,
          },
          update: {
            name: category.name,
            nameNormalized: normalizeName(category.name),
          },
        });
        categoryIds.set(category.slug, row.id);
      }

      const productIds: Map<string, string> = new Map<string, string>();

      for (const product of products) {
        const categoryId: string | undefined = categoryIds.get(product.categorySlug);
        if (!categoryId) {
          throw new Error(`Unknown category slug "${product.categorySlug}" for ${product.slug}`);
        }

        const row: Product = await tx.product.upsert({
          where: { slug: product.slug },
          create: {
            name: product.name,
            slug: product.slug,
            sku: product.sku,
            description: product.description,
            care: product.care,
            variant: product.variant,
            image: product.image,
            priceCents: product.priceCents,
            stock: product.stock,
            active: product.active,
            categoryId,
          },
          update: {
            name: product.name,
            sku: product.sku,
            description: product.description,
            care: product.care,
            variant: product.variant,
            image: product.image,
            priceCents: product.priceCents,
            stock: product.stock,
            active: product.active,
            categoryId,
          },
        });
        productIds.set(product.slug, row.id);
      }

      for (const order of orders) {
        const lines: { productId: string | null; snapshotName: string; snapshotPriceCents: number; quantity: number; lineTotalCents: number; }[] = order.lines.map((line) => {
          const product: ProductSeed | undefined = productBySlug.get(line.productSlug);
          if (!product) {
            throw new Error(`Unknown product slug "${line.productSlug}" in ${order.orderNumber}`);
          }
          return {
            productId: productIds.get(product.slug) ?? null,
            snapshotName: product.name,
            snapshotPriceCents: product.priceCents,
            quantity: line.quantity,
            lineTotalCents: product.priceCents * line.quantity,
          };
        });

        const subtotalCents: number = lines.reduce((sum, line) => sum + line.lineTotalCents, 0);

        const fields: OrderFields = {
          customerName: order.customerName,
          email: order.email,
          emailNormalized: normalizeEmail(order.email),
          contact: order.contact,
          address: order.address,
          paymentMethod: order.paymentMethod,
          notes: order.notes,
          status: order.status,
          subtotalCents,
          totalCents: subtotalCents,
          createdAt: at(order.createdAt),
          confirmedAt: order.confirmedAt ? at(order.confirmedAt) : null,
          preparingAt: order.preparingAt ? at(order.preparingAt) : null,
          shippedAt: order.shippedAt ? at(order.shippedAt) : null,
          completedAt: order.completedAt ? at(order.completedAt) : null,
          cancelledAt: order.cancelledAt ? at(order.cancelledAt) : null,
        };

        const saved: Order = await tx.order.upsert({
          where: { orderNumber: order.orderNumber },
          create: { orderNumber: order.orderNumber, ...fields },
          update: fields,
        });

        // Seed orders are owned by this script; replacing lines keeps re-runs
        // idempotent without touching any real order.
        await tx.orderItem.deleteMany({ where: { orderId: saved.id } });
        await tx.orderItem.createMany({
          data: lines.map((line) => ({ ...line, orderId: saved.id })),
        });
      }

      const seededCategories: { slug: string; }[] = await tx.category.findMany({
        where: { slug: { in: categories.map((category) => category.slug) } },
        select: { slug: true },
      });
      const seededProducts: { active: boolean; category: { slug: string; }; slug: string; stock: number; }[] = await tx.product.findMany({
        where: { slug: { in: products.map((product) => product.slug) } },
        select: {
          slug: true,
          active: true,
          stock: true,
          category: { select: { slug: true } },
        },
      });
      const seededOrders: SeededOrder[] = await tx.order.findMany({
        where: { orderNumber: { in: orders.map((order) => order.orderNumber) } },
        select: {
          orderNumber: true,
          emailNormalized: true,
          status: true,
          totalCents: true,
          items: {
            select: { snapshotName: true, quantity: true, lineTotalCents: true },
            orderBy: [{ createdAt: 'asc' }, { id: 'asc' }],
          },
        },
      });

      const activeProducts: number = seededProducts.filter((product) => product.active).length;
      const activeInStock: number = seededProducts.filter(
        (product) => product.active && product.stock > 0,
      ).length;
      const activeOutOfStock: number = seededProducts.filter(
        (product) => product.active && product.stock === 0,
      ).length;
      const inactiveProducts: number = seededProducts.filter((product) => !product.active).length;
      const categoryCounts: Map<string, number> = new Map<string, number>();
      for (const product of seededProducts) {
        const slug: string = product.category.slug;
        categoryCounts.set(slug, (categoryCounts.get(slug) ?? 0) + 1);
      }
      const customers: Set<string> = new Set<string>(
        seededOrders.map((order) => order.emailNormalized),
      );
      const demoOrder: SeededOrder | undefined = seededOrders.find(
        (order) => order.orderNumber === 'GS-2026-0148',
      );
      const demoPieces: number =
        demoOrder?.items.reduce((sum, item) => sum + item.quantity, 0) ?? 0;

      // Assertions run INSIDE the transaction, against the seeded subset only,
      // so unrelated demo changes cannot fail a re-seed and a failed assertion
      // rolls the whole seed back.
      if (seededCategories.length !== categories.length) {
        throw new Error(
          `Seed categories are wrong: ${seededCategories.length} of ${categories.length}.`,
        );
      }
      if (seededProducts.length !== products.length) {
        throw new Error(
          `Seed products are wrong: ${seededProducts.length} of ${products.length}.`,
        );
      }
      if (activeInStock !== 8 || activeOutOfStock !== 1 || inactiveProducts !== 2) {
        throw new Error(
          `Seed product mix is wrong: ${activeInStock} active in stock, ` +
            `${activeOutOfStock} active out of stock, ${inactiveProducts} inactive.`,
        );
      }
      for (const [slug, expected] of Object.entries(expectedCategoryCounts)) {
        const actual: number = categoryCounts.get(slug) ?? 0;
        if (actual !== expected) {
          throw new Error(
            `Seed category split is wrong: ${slug} has ${actual} products, expected ${expected}.`,
          );
        }
      }
      if (seededOrders.length !== orders.length) {
        throw new Error(`Seed orders are wrong: ${seededOrders.length} of ${orders.length}.`);
      }
      if (customers.size !== 5) {
        throw new Error(`Seed customers are wrong: ${customers.size} unique emails.`);
      }
      if (!demoOrder || demoOrder.totalCents !== 466000) {
        throw new Error('GS-2026-0148 must total ₱4,660.00.');
      }
      if (demoOrder.items.length !== 3 || demoPieces !== 4) {
        throw new Error(
          `GS-2026-0148 must have 3 lines / 4 pieces, got ` +
            `${demoOrder.items.length} lines / ${demoPieces} pieces.`,
        );
      }

      return {
        categories: seededCategories.length,
        categoryCounts: Object.fromEntries(categoryCounts),
        products: seededProducts.length,
        activeProducts,
        activeInStock,
        activeOutOfStock,
        inactiveProducts,
        orders: seededOrders.length,
        orderItems: seededOrders.reduce((sum, order) => sum + order.items.length, 0),
        customers: [...customers],
        demoOrder,
      };
    },
    { timeout: 20_000 },
  );

  const demoOrder: SeededOrder | undefined = summary.demoOrder;
  if (!demoOrder) {
    throw new Error('GS-2026-0148 is missing from the seed summary.');
  }

  const pieces: number = demoOrder.items.reduce((sum, item) => sum + item.quantity, 0);

  console.log('Seed complete (idempotent).');
  console.log(
    `Categories ${summary.categories} · products ${summary.products} ` +
      `(${summary.activeProducts} active, ${summary.activeInStock} in stock, ` +
      `${summary.activeOutOfStock} out of stock, ${summary.inactiveProducts} inactive) · ` +
      `orders ${summary.orders} · order items ${summary.orderItems} · ` +
      `unique customers ${summary.customers.length}`,
  );
  console.log(
    `Category split ${categories
      .map((category) => `${category.name} ${summary.categoryCounts[category.slug] ?? 0}`)
      .join(' / ')}`,
  );
  console.log(
    `Demo ${demoOrder.orderNumber}: ${demoOrder.status}, ` +
      `${demoOrder.items.length} lines / ${pieces} pieces, ` +
      `₱${(demoOrder.totalCents / 100).toFixed(2)}`,
  );
}

main()
  .catch((error: unknown) => {
    console.error(error);
    process.exitCode = 1;
  })
  .finally(async () => {
    await db.$disconnect();
  });
