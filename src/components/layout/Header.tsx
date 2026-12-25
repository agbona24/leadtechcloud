"use client";

import Link from "next/link";
import { useEffect, useRef, useState } from "react";
import { useHydrated } from "@/lib/use-hydrated";
import { nav } from "@/content/site";
import { cartCount, useCart } from "@/store/cart";
import { ButtonLink } from "@/components/ui/Button";
import { Logo } from "@/components/ui/Logo";
import { cn } from "@/lib/utils";

export function Header() {
  const count = useCart(cartCount);
  const setOpen = useCart((s) => s.setOpen);
  const mounted = useHydrated();
  const [hidden, setHidden] = useState(false);
  const [scrolled, setScrolled] = useState(false);
  const [menu, setMenu] = useState(false);
  const last = useRef(0);

  useEffect(() => {
    const onScroll = () => {
      const y = window.scrollY;
      setScrolled(y > 24);
      setHidden(y > 400 && y > last.current + 4);
      if (y < last.current - 4) setHidden(false);
      last.current = y;
    };
    window.addEventListener("scroll", onScroll, { passive: true });
    return () => window.removeEventListener("scroll", onScroll);
  }, []);

  return (
    <header
      className={cn(
        "fixed inset-x-0 top-0 z-50 transition-transform duration-500 ease-[var(--ease-out-expo)]",
        hidden && !menu && "-translate-y-full",
      )}
    >
      <div className="mx-auto mt-3 w-[min(1320px,calc(100%-1.5rem))]">
        <nav
          aria-label="Main"
          className={cn(
            "flex h-14 items-center justify-between rounded-full px-4 pl-5 transition-[background,border-color,box-shadow] duration-500",
            scrolled || menu ? "glass shadow-[0_10px_40px_-20px_rgba(0,0,0,0.8)]" : "border border-transparent",
          )}
        >
          <Logo />
          <ul className="hidden items-center gap-1 md:flex">
            {nav.map((item) => (
              <li key={item.href}>
                <Link href={item.href} className="rounded-full px-3.5 py-2 text-sm text-muted transition-colors hover:text-fg">
                  {item.label}
                </Link>
              </li>
            ))}
          </ul>
          <div className="flex items-center gap-2">
            <button
              type="button"
              onClick={() => setOpen(true)}
              className="relative grid size-10 place-items-center rounded-full text-muted transition-colors hover:bg-white/5 hover:text-fg"
              aria-label={`Open cart${mounted && count ? `, ${count} items` : ""}`}
            >
              <svg viewBox="0 0 24 24" className="size-5" aria-hidden>
                <path d="M5 7h14l-1.4 9.1a2 2 0 0 1-2 1.7H8.4a2 2 0 0 1-2-1.7L5 7Zm3 0a4 4 0 0 1 8 0" fill="none" stroke="currentColor" strokeWidth="1.6" strokeLinejoin="round" />
              </svg>
              {mounted && count > 0 && (
                <span className="absolute -right-0.5 -top-0.5 grid min-w-5 place-items-center rounded-full bg-cyan px-1 text-[0.68rem] font-semibold text-ink">
                  {count}
                </span>
              )}
            </button>
            <ButtonLink href="/#plans" size="sm" className="hidden sm:inline-flex">
              Get started
            </ButtonLink>
            <button
              type="button"
              className="grid size-10 place-items-center rounded-full text-fg md:hidden"
              aria-expanded={menu}
              aria-controls="mobile-menu"
              aria-label={menu ? "Close menu" : "Open menu"}
              onClick={() => setMenu((m) => !m)}
            >
              <span className="relative block h-3 w-5">
                <span className={cn("absolute left-0 top-0 h-px w-5 bg-current transition", menu && "top-1.5 rotate-45")} />
                <span className={cn("absolute bottom-0 left-0 h-px w-5 bg-current transition", menu && "bottom-1.5 -rotate-45")} />
              </span>
            </button>
          </div>
        </nav>
        <div
          id="mobile-menu"
          className={cn(
            "glass mt-2 overflow-hidden rounded-3xl transition-[max-height,opacity] duration-500 md:hidden",
            menu ? "max-h-96 opacity-100" : "pointer-events-none max-h-0 opacity-0",
          )}
        >
          <ul className="p-3">
            {nav.map((item) => (
              <li key={item.href}>
                <Link href={item.href} onClick={() => setMenu(false)} className="block rounded-2xl px-4 py-3 text-lg text-fg hover:bg-white/5">
                  {item.label}
                </Link>
              </li>
            ))}
          </ul>
        </div>
      </div>
    </header>
  );
}
