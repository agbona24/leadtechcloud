"use client";

import { create } from "zustand";
import { createJSONStorage, persist } from "zustand/middleware";
import type { CartItemInput } from "@/lib/cart-schema";

/** Display-only snapshot fields; the server always re-prices. */
export type NewCartItem = CartItemInput & { name: string; priceHint: number };
export type CartItem = NewCartItem & { key: string };

type CartState = {
  items: CartItem[];
  open: boolean;
  add: (item: NewCartItem) => void;
  update: (key: string, patch: Partial<CartItemInput>) => void;
  remove: (key: string) => void;
  clear: () => void;
  setOpen: (open: boolean) => void;
};

const keyFor = (i: NewCartItem) =>
  i.type === "hosting" ? `hosting:${i.productId}:${Date.now().toString(36)}` : `${i.type}:${i.domain}`;

export const useCart = create<CartState>()(
  persist(
    (set) => ({
      items: [],
      open: false,
      add: (item) =>
        set((s) => {
          const key = keyFor(item);
          if (s.items.some((i) => i.key === key)) return { open: true };
          // A hosting plan without a domain adopts the first domain already in the cart.
          if (item.type === "hosting" && !item.domain) {
            const d = s.items.find((i) => i.type !== "hosting");
            if (d) item = { ...item, domain: d.domain };
          }
          return { items: [...s.items, { ...item, key } as CartItem], open: true };
        }),
      update: (key, patch) =>
        set((s) => ({ items: s.items.map((i) => (i.key === key ? ({ ...i, ...patch } as CartItem) : i)) })),
      remove: (key) => set((s) => ({ items: s.items.filter((i) => i.key !== key) })),
      clear: () => set({ items: [] }),
      setOpen: (open) => set({ open }),
    }),
    {
      name: "ltc-cart",
      version: 1,
      storage: createJSONStorage(() => localStorage),
      // Transfer codes stay in memory only, never in localStorage.
      partialize: (s) => ({
        items: s.items.map((i) => (i.type === "domain_transfer" ? { ...i, authCode: "" } : i)),
      }),
    },
  ),
);

export const cartCount = (s: CartState) => s.items.length;
export const toCartInput = (items: CartItem[]): CartItemInput[] =>
  items.map((i) => {
    if (i.type === "hosting") return { type: i.type, productId: i.productId, termMonths: i.termMonths, domain: i.domain };
    if (i.type === "domain_register") return { type: i.type, domain: i.domain, years: i.years };
    return { type: i.type, domain: i.domain, authCode: i.authCode };
  });
