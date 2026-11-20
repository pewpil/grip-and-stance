import { describe, expect, it } from 'vitest';

import { formatPeso, parsePesoToCents } from '../../lib/shop/format';

describe('money', () => {
  it('formats integer centavos with exactly two decimal places', () => {
    expect(formatPeso(0)).toBe('₱0.00');
    expect(formatPeso(5)).toBe('₱0.05');
    expect(formatPeso(32550)).toBe('₱325.50');
    expect(formatPeso(129000)).toBe('₱1,290.00');
    expect(formatPeso(466000)).toBe('₱4,660.00');
    expect(formatPeso(-5)).toBe('-₱0.05');
  });

  it('parses peso strings into integer centavos', () => {
    expect(parsePesoToCents('₱1,290.00')).toBe(129000);
    expect(parsePesoToCents('120')).toBe(12000);
    expect(parsePesoToCents('85.5')).toBe(8550);
    expect(parsePesoToCents(' 1,234.56 ')).toBe(123456);
  });

  it('rejects malformed or over-precise input instead of rounding', () => {
    expect(parsePesoToCents('abc')).toBeNull();
    expect(parsePesoToCents('1.234')).toBeNull();
    expect(parsePesoToCents('')).toBeNull();
  });

  it('the assessment example totals PHP 325.50', () => {
    const total: number = parsePesoToCents('120.00')! * 2 + parsePesoToCents('85.50')!;
    expect(total).toBe(32550);
    expect(formatPeso(total)).toBe('₱325.50');
  });
});
