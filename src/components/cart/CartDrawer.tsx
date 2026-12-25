"use client";

import Link from "next/link";
import { useEffect } from "react";
import { formatMoney } from "@/lib/money";
import { useCart } from "@/store/cart";
import { ButtonLink } from "@/components/ui/Button";
import { getLenis } from "@/components/motion/SmoothScroll";
import { cn } from "@/lib/utils";

export function CartDrawer({ currency }: { currency: string }) {
  const { items, open, setOpen, remove } = useCart();
  const total = items.reduce((s, i) => s + i.priceHint, 0);

  useEffect(() => {
    const lenis = getLenis();
    if (open) lenis?.stop();
    else lenis?.start();
    const onKey = (e: KeyboardEvent) => e.key === "Escape" && setOpen(false);
    window.addEventListener("keydown", onKey);
    return () => window.removeEventListener("keydown", onKey);
  }, [open, setOpen]);

  return (
    <div className={cn("fixed inset-0 z-[60]", !open && "pointer-events-none")} aria-hidden={!open}>
      <div
        className={cn("absolute inset-0 bg-black/60 backdrop-blur-sm transition-opacity duration-500", open ? "opacity-100" : "opacity-0")}
        onClick={() => setOpen(false)}
      />
      <aside
        role="dialog"
        aria-modal="true"
        aria-label="Your cart"
        data-lenis-prevent
        className={cn(
          "absolute right-0 top-0 flex h-full w-full max-w-md flex-col border-l border-line bg-ink-2/95 backdrop-blur-xl transition-transform duration-500 ease-[var(--ease-out-expo)]",
          open ? "translate-x-0" : "translate-x-full",
        )}
      >
        <div className="flex items-center justify-between border-b border-line px-6 py-5">
          <h2 className="text-lg font-semibold tracking-tight">Your cart</h2>
          <button onClick={() => setOpen(false)} className="rounded-full p-2 text-muted hover:bg-white/5 hover:text-fg" aria-label="Close cart">
            <svg viewBox="0 0 24 24" className="size-5" aria-hidden>
              <path d="M6 6l12 12M18 6 6 18" stroke="currentColor" strokeWidth="1.6" strokeLinecap="round" />
            </svg>
          </button>
        </div>
        <div className="flex-1 overflow-y-auto px-6 py-4">
          {items.length === 0 ? (
            <div className="grid h-full place-items-center text-center">
              <div>
                <p className="text-muted">Your cart is empty.</p>
                <Link href="/#plans" onClick={() => setOpen(false)} className="mt-3 inline-block text-cyan hover:underline">
                  Browse hosting plans
                </Link>
              </div>
            </div>
          ) : (
            <ul className="divide-y divide-line">
              {items.map((i) => (
                <li key={i.key} className="flex items-start justify-between gap-4 py-4">
                  <div className="min-w-0">
                    <p className="font-medium">{i.name}</p>
                    <p className="truncate text-sm text-muted">
                      {i.type === "hosting" ? i.domain || "Domain chosen at checkout" : i.domain}
                    </p>
                  </div>
                  <div className="text-right">
                    <p className="font-medium">{formatMoney(i.priceHint, currency)}</p>
                    <button onClick={() => remove(i.key)} className="text-xs text-dim hover:text-danger">
                      Remove
                    </button>
                  </div>
                </li>
              ))}
            </ul>
          )}
        </div>
        {items.length > 0 && (
          <div className="border-t border-line px-6 py-5">
            <div className="mb-4 flex justify-between text-sm">
              <span className="text-muted">Estimated total</span>
              <span className="font-semibold">{formatMoney(total, currency)}</span>
            </div>
            <ButtonLink href="/cart" onClick={() => setOpen(false)} variant="accent" className="w-full" arrow>
              Review and checkout
            </ButtonLink>
          </div>
        )}
      </aside>
    </div>
  );
}
