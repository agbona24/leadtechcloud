"use client";

import Link from "next/link";
import { HOSTING_TERMS } from "@/lib/cart-schema";
import { formatMoney } from "@/lib/money";
import { useCart } from "@/store/cart";
import { ButtonLink, Spinner } from "@/components/ui/Button";
import { useHydrated } from "@/lib/use-hydrated";
import { useQuote } from "./useQuote";

const termName = (m: number) => (m === 1 ? "Monthly" : `${m / 12} year${m > 12 ? "s" : ""}`);

export function CartView({ currency }: { currency: string }) {
  const { items, update, remove } = useCart();
  const mounted = useHydrated();
  const { quote, loading } = useQuote(mounted ? items : []);

  if (!mounted) return <div className="h-64 animate-pulse rounded-3xl bg-panel" />;

  if (!items.length)
    return (
      <div className="rounded-3xl border border-line bg-panel p-12 text-center">
        <p className="text-lg">Your cart is empty.</p>
        <div className="mt-6 flex justify-center gap-3">
          <ButtonLink href="/#plans">Browse hosting</ButtonLink>
          <ButtonLink href="/domains" variant="secondary">
            Search domains
          </ButtonLink>
        </div>
      </div>
    );

  const domainsInCart = items.filter((i) => i.type !== "hosting").map((i) => i.domain);

  return (
    <div className="grid gap-8 lg:grid-cols-[1fr_360px]">
      <ul className="space-y-4">
        {items.map((item, idx) => {
          const line = quote?.lines[idx];
          return (
            <li key={item.key} className="rounded-3xl border border-line bg-panel p-6">
              <div className="flex items-start justify-between gap-4">
                <div>
                  <p className="text-lg font-semibold tracking-tight">{line?.label ?? item.name}</p>
                  {item.type !== "hosting" && <p className="text-muted">{item.domain}</p>}
                </div>
                <div className="text-right">
                  <p className="font-semibold tabular-nums">{line ? formatMoney(line.amount, currency) : "—"}</p>
                  <button onClick={() => remove(item.key)} className="mt-1 text-xs text-dim hover:text-danger">
                    Remove
                  </button>
                </div>
              </div>

              <div className="mt-5 grid gap-4 sm:grid-cols-2">
                {item.type === "hosting" && (
                  <>
                    <label className="block text-sm">
                      <span className="text-muted">Billing term</span>
                      <select
                        className="field mt-1.5"
                        value={item.termMonths}
                        onChange={(e) => update(item.key, { termMonths: Number(e.target.value) as (typeof HOSTING_TERMS)[number] })}
                      >
                        {HOSTING_TERMS.map((t) => (
                          <option key={t} value={t}>
                            {termName(t)}
                          </option>
                        ))}
                      </select>
                    </label>
                    <label className="block text-sm">
                      <span className="text-muted">Domain for this hosting</span>
                      <input
                        className="field mt-1.5"
                        list={`domains-${item.key}`}
                        placeholder="yourbrand.com"
                        value={item.domain}
                        onChange={(e) => update(item.key, { domain: e.target.value.trim().toLowerCase() })}
                        aria-invalid={Boolean(line?.error)}
                      />
                      <datalist id={`domains-${item.key}`}>
                        {domainsInCart.map((d) => (
                          <option key={d} value={d} />
                        ))}
                      </datalist>
                    </label>
                  </>
                )}
                {item.type === "domain_register" && (
                  <label className="block text-sm">
                    <span className="text-muted">Registration period</span>
                    <select className="field mt-1.5" value={item.years} onChange={(e) => update(item.key, { years: Number(e.target.value) })}>
                      {[1, 2, 3, 5, 10].map((y) => (
                        <option key={y} value={y}>
                          {y} year{y > 1 ? "s" : ""}
                        </option>
                      ))}
                    </select>
                  </label>
                )}
                {item.type === "domain_transfer" && <p className="text-sm text-muted">Includes a 1-year renewal. You&apos;ll add the EPP code at checkout.</p>}
              </div>
              {line?.error && <p className="mt-3 text-sm text-danger">{line.error}</p>}
            </li>
          );
        })}
      </ul>

      <aside className="h-fit rounded-3xl border border-line bg-panel-2 p-6 lg:sticky lg:top-28">
        <h2 className="text-lg font-semibold">Summary</h2>
        <dl className="mt-5 space-y-3 text-sm">
          {quote?.lines.map((l) => (
            <div key={l.index} className="flex justify-between gap-4">
              <dt className="truncate text-muted">
                {l.label} · {l.detail || l.domain}
              </dt>
              <dd className="tabular-nums">{formatMoney(l.amount, currency)}</dd>
            </div>
          ))}
        </dl>
        <div className="mt-5 flex items-center justify-between border-t border-line pt-5">
          <span className="font-medium">Total</span>
          <span className="flex items-center gap-2 text-2xl font-semibold tabular-nums">
            {loading && <Spinner className="text-muted" />}
            {quote ? formatMoney(quote.total, currency) : "—"}
          </span>
        </div>
        <ButtonLink href="/checkout" variant="accent" className="mt-6 w-full" arrow aria-disabled={!quote}>
          Continue to checkout
        </ButtonLink>
        <p className="mt-4 text-center text-xs text-dim">
          Need a domain? <Link href="/domains" className="text-cyan hover:underline">Search domains</Link>
        </p>
      </aside>
    </div>
  );
}
