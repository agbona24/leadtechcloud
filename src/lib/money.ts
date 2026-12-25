/** All money is stored and computed as integer minor units (kobo, cents). */
export type Minor = number;

const ZERO_DECIMAL = new Set(["JPY", "KRW", "VND", "XOF", "XAF", "UGX", "RWF"]);

export function minorPerMajor(currency: string) {
  return ZERO_DECIMAL.has(currency.toUpperCase()) ? 1 : 100;
}

export function toMajor(amount: Minor, currency: string) {
  return amount / minorPerMajor(currency);
}

export function toMinor(amount: number, currency: string): Minor {
  return Math.round(amount * minorPerMajor(currency));
}

export function formatMoney(amount: Minor, currency: string, opts: { compact?: boolean } = {}) {
  const major = toMajor(amount, currency);
  return new Intl.NumberFormat("en-NG", {
    style: "currency",
    currency,
    maximumFractionDigits: opts.compact || Number.isInteger(major) ? 0 : 2,
    minimumFractionDigits: 0,
  }).format(major);
}
