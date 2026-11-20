/**
 * Payment method mapping between the wire values and the Prisma enum.
 * Pure, so the mapping is unit-tested without a database.
 */
import type { PaymentMethod } from '../../lib/shop/contract';

export type DbPaymentMethod = 'COD' | 'Ewallet' | 'BankTransfer';

export const PAYMENT_TO_DB: Record<PaymentMethod, DbPaymentMethod> = {
  cod: 'COD',
  ewallet: 'Ewallet',
  'bank-transfer': 'BankTransfer',
};

export const PAYMENT_FROM_DB: Record<DbPaymentMethod, PaymentMethod> = {
  COD: 'cod',
  Ewallet: 'ewallet',
  BankTransfer: 'bank-transfer',
};

export function toDbPaymentMethod(method: PaymentMethod): DbPaymentMethod {
  return PAYMENT_TO_DB[method];
}

export function fromDbPaymentMethod(method: DbPaymentMethod): PaymentMethod {
  return PAYMENT_FROM_DB[method];
}
