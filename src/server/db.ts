import 'server-only';

import { PrismaPg } from '@prisma/adapter-pg';
import type { Prisma } from '@prisma/client';
import { PrismaClient } from '@prisma/client';
import type { DefaultArgs } from '@prisma/client/runtime/client';

const globalForPrisma: { prisma?: PrismaClient; } = globalThis as unknown as { prisma?: PrismaClient };

const adapter: PrismaPg = new PrismaPg({
  connectionString: process.env.DATABASE_URL,
});

export const db: PrismaClient<Prisma.PrismaClientOptions, never, DefaultArgs> = globalForPrisma.prisma ?? new PrismaClient({ adapter });

if (process.env.NODE_ENV !== 'production') {
  globalForPrisma.prisma = db;
}
