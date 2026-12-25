"use client";

import { useEffect, useRef, useState } from "react";
import { toCartInput, type CartItem } from "@/store/cart";

export type QuoteLine = { index: number; type: string; label: string; detail: string; domain: string; termMonths: number; amount: number; error: string | null };
export type Quote = { currency: string; lines: QuoteLine[]; subtotal: number; total: number; valid: boolean };

/** Server-authoritative pricing for the current cart (debounced). */
export function useQuote(items: CartItem[]) {
  const [quote, setQuote] = useState<Quote | null>(null);
  const [loading, setLoading] = useState(false);
  const seq = useRef(0);
  const payload = JSON.stringify(toCartInput(items).map((i) => (i.type === "domain_transfer" ? { ...i, authCode: "" } : i)));

  useEffect(() => {
    const items = JSON.parse(payload);
    if (!items.length) return;
    const id = ++seq.current;
    const t = setTimeout(async () => {
      setLoading(true);
      try {
        const res = await fetch("/api/cart/quote", { method: "POST", headers: { "Content-Type": "application/json" }, body: JSON.stringify({ items }) });
        const data = await res.json();
        if (id === seq.current && res.ok) setQuote(data);
      } finally {
        if (id === seq.current) setLoading(false);
      }
    }, 250);
    return () => clearTimeout(t);
  }, [payload]);

  return items.length ? { quote, loading } : { quote: null, loading: false };
}
