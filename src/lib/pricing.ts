import "server-only";
import { inArray } from "drizzle-orm";
import { db } from "@/lib/db";
import { products, tlds } from "@/lib/db/schema";
import { isValidDomain, splitDomain } from "@/lib/domains";
import { env } from "@/lib/env";
import type { CartItemInput } from "@/lib/cart-schema";

export type PricedLine = {
  index: number;
  type: CartItemInput["type"];
  label: string;
  detail: string;
  domain: string;
  termMonths: number;
  amount: number;
  productId: string | null;
  providerPlanId: string | null;
  authCode: string | null;
  error: string | null;
};

export type Quote = { currency: string; lines: PricedLine[]; subtotal: number; total: number; valid: boolean };

const termLabel = (m: number) => (m === 1 ? "1 month" : m % 12 === 0 ? `${m / 12} year${m > 12 ? "s" : ""}` : `${m} months`);

/**
 * Prices a cart from the database. Client-supplied prices are never used.
 * `strict` (checkout) additionally requires every field needed to provision.
 */
export async function priceCart(items: CartItemInput[], { strict = false } = {}): Promise<Quote> {
  const productIds = items.flatMap((i) => (i.type === "hosting" ? [i.productId] : []));
  const [productRows, tldRows] = await Promise.all([
    productIds.length ? db.select().from(products).where(inArray(products.id, productIds)) : Promise.resolve([]),
    db.select().from(tlds),
  ]);
  const productMap = new Map(productRows.map((p) => [p.id, p]));
  const activeTlds = tldRows.filter((t) => t.active);
  const tldMap = new Map(activeTlds.map((t) => [t.tld, t]));
  const tldNames = activeTlds.map((t) => t.tld);
  const seenDomains = new Set<string>();

  const lines = items.map((item, index): PricedLine => {
    const base = { index, type: item.type, productId: null, providerPlanId: null, authCode: null, error: null } as const;

    if (item.type === "hosting") {
      const p = productMap.get(item.productId);
      const domain = item.domain.trim().toLowerCase();
      if (!p || !p.active) return { ...base, label: "Unavailable plan", detail: "", domain, termMonths: item.termMonths, amount: 0, error: "This plan is no longer available." };
      const monthly = item.termMonths === 1;
      if (monthly && p.priceMonthly <= 0)
        return { ...base, label: p.name, detail: "Monthly", domain, termMonths: 1, amount: 0, productId: p.id, error: "Monthly billing isn't offered for this plan." };
      const amount = (monthly ? p.priceMonthly : p.priceAnnual * (item.termMonths / 12)) + p.setupFee;
      let error: string | null = null;
      if (strict && !isValidDomain(domain)) error = "Enter the domain this hosting is for.";
      else if (domain && !isValidDomain(domain)) error = "That domain doesn't look valid.";
      return {
        ...base,
        label: `${p.name} hosting`,
        detail: termLabel(item.termMonths),
        domain,
        termMonths: item.termMonths,
        amount,
        productId: p.id,
        providerPlanId: p.providerPlanId,
        error,
      };
    }

    const domain = item.domain.trim().toLowerCase();
    const parts = splitDomain(domain, tldNames);
    const t = parts ? tldMap.get(parts.tld) : undefined;
    const duplicate = seenDomains.has(`${item.type}:${domain}`);
    seenDomains.add(`${item.type}:${domain}`);

    if (!parts || !t || !isValidDomain(domain))
      return { ...base, label: domain, detail: "", domain, termMonths: 12, amount: 0, error: "This domain extension isn't available." };

    if (item.type === "domain_register") {
      const amount = t.registerPrice + t.renewPrice * (item.years - 1);
      return {
        ...base,
        label: "Domain registration",
        detail: termLabel(item.years * 12),
        domain,
        termMonths: item.years * 12,
        amount,
        error: duplicate ? "This domain is already in your cart." : null,
      };
    }

    const authCode = item.authCode.trim();
    return {
      ...base,
      label: "Domain transfer",
      detail: "Includes 1 year renewal",
      domain,
      termMonths: 12,
      amount: t.transferPrice,
      authCode: authCode || null,
      error: duplicate ? "This domain is already in your cart." : strict && authCode.length < 4 ? "Enter the transfer authorisation (EPP) code." : null,
    };
  });

  const subtotal = lines.reduce((sum, l) => sum + (l.error ? 0 : l.amount), 0);
  return { currency: env.STORE_CURRENCY, lines, subtotal, total: subtotal, valid: lines.every((l) => !l.error) && lines.length > 0 };
}
