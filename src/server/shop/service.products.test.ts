/**
 * Product-detail query shape without a database: related products must be
 * active, in stock, same category, current excluded, and capped at two.
 */
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import type { Mock } from 'vitest';
import type { ProductDetailResult } from '../../lib/shop/contract';

type ServiceModule = typeof import('./service');

type MockCategory = {
  id: string;
  slug: string;
  name: string;
  nameNormalized: string;
  createdAt: Date;
  updatedAt: Date;
};

type MockProduct = {
  id: string;
  slug: string;
  sku: string;
  name: string;
  description: string;
  care: string;
  variant: string;
  image: string;
  priceCents: number;
  stock: number;
  active: boolean;
  categoryId: string;
  category: MockCategory;
  createdAt: Date;
  updatedAt: Date;
};

type ProductServiceMocks = {
  category: MockCategory;
  product: MockProduct;
  related: MockProduct;
  findFirst: Mock;
  findMany: Mock;
};

const mocks: ProductServiceMocks = vi.hoisted(() => {
  const now: Date = new Date('2026-11-20T00:00:00.000Z');
  const category: MockCategory = {
    id: 'cat_training',
    slug: 'training',
    name: 'Training',
    nameNormalized: 'training',
    createdAt: now,
    updatedAt: now,
  };

  const product: MockProduct = {
    id: 'product_1',
    slug: 'stance-pro-tee',
    sku: 'GS-TEE-01',
    name: 'Stance Pro Tee',
    description: 'A tee.',
    care: 'Cold wash.',
    variant: 'size M',
    image: 'src/assets/garments/garment-tee.svg',
    priceCents: 129000,
    stock: 10,
    active: true,
    categoryId: category.id,
    category,
    createdAt: now,
    updatedAt: now,
  };

  const related: MockProduct = {
    ...product,
    id: 'product_2',
    slug: 'kinetic-hoodie',
    sku: 'GS-HOD-01',
    name: 'Kinetic Hoodie',
    stock: 4,
  };

  return {
    category,
    product,
    related,
    findFirst: vi.fn(),
    findMany: vi.fn(),
  };
});

vi.mock('../db', () => ({
  db: {
    product: {
      findFirst: mocks.findFirst,
      findMany: mocks.findMany,
    },
  },
}));

async function loadService(): Promise<ServiceModule> {
  process.env.SESSION_SECRET = 'products-test-secret-value-32-chars';
  vi.resetModules();
  return import('./service');
}

beforeEach(() => {
  mocks.findFirst.mockReset();
  mocks.findMany.mockReset();
  mocks.findFirst.mockResolvedValue(mocks.product);
  mocks.findMany.mockResolvedValue([mocks.related]);
});

afterEach(() => {
  delete process.env.SESSION_SECRET;
  vi.resetModules();
});

describe('getProductBySlug related products', () => {
  it('queries at most two available same-category products, current excluded', async () => {
    const service: ServiceModule = await loadService();
    const result: ProductDetailResult | null = await service.getProductBySlug('stance-pro-tee');

    expect(result?.product.slug).toBe('stance-pro-tee');
    expect(result?.related).toHaveLength(1);
    expect(mocks.findMany).toHaveBeenCalledWith({
      where: {
        active: true,
        stock: { gt: 0 },
        categoryId: 'cat_training',
        id: { not: 'product_1' },
      },
      orderBy: [{ createdAt: 'asc' }, { name: 'asc' }],
      take: 2,
      include: { category: true },
    });
  });
});
