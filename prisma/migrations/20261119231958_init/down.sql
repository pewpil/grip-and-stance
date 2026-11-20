-- Manual rollback for this migration. Prisma does not run down migrations;
-- apply with `psql "$DATABASE_URL" -f prisma/migrations/20261119231958_init/down.sql`.
-- Destructive: drops all Grip & Stance tables, enums and data.
DROP TABLE IF EXISTS "order_items";
DROP TABLE IF EXISTS "orders";
DROP TABLE IF EXISTS "products";
DROP TABLE IF EXISTS "categories";
DROP TYPE IF EXISTS "PaymentMethod";
DROP TYPE IF EXISTS "OrderStatus";
-- If Prisma recorded this migration, remove its bookkeeping row too:
-- DELETE FROM "_prisma_migrations" WHERE migration_name = '20261119231958_init';
