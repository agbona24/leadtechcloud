"use client";

import { useEffect, useRef, useState } from "react";
import { useRouter } from "next/navigation";
import { formatMoney } from "@/lib/money";
import { parseDomainInput, isValidDomain } from "@/lib/domains";
import { cn } from "@/lib/utils";
import { useCart } from "@/store/cart";
import { Button, Spinner } from "@/components/ui/Button";
import { DomainSearchForm } from "@/components/sections/DomainSearchForm";

type Result = { domain: string; tld: string; available: boolean; registerPrice: number; renewPrice: number; transferPrice: number };
type State = { status: "idle" | "loading" | "done" | "error"; results: Result[]; exact: string | null; error?: string };

async function lookup(q: string): Promise<State> {
  try {
    const res = await fetch(`/api/domains/check?q=${encodeURIComponent(q)}`);
    const data = await res.json();
    if (!res.ok) throw new Error(data.error ?? "Search failed");
    return { status: "done", results: data.results, exact: data.exact };
  } catch (err) {
    return { status: "error", results: [], exact: null, error: (err as Error).message };
  }
}

export function DomainResults({
  initialQuery,
  mode,
  currency,
  tlds,
}: {
  initialQuery: string;
  mode: "register" | "transfer";
  currency: string;
  tlds: { tld: string; transferPrice: number }[];
}) {
  const router = useRouter();
  const [state, setState] = useState<State>({
    status: mode === "register" && initialQuery ? "loading" : "idle",
    results: [],
    exact: null,
  });
  const { add, items } = useCart();
  const inCart = (d: string) => items.some((i) => i.type !== "hosting" && i.domain === d);

  const latest = useRef(0);

  const search = (q: string) => {
    setState((s) => ({ ...s, status: "loading", error: undefined }));
    const id = ++latest.current;
    lookup(q).then((next) => id === latest.current && setState(next));
  };

  useEffect(() => {
    if (mode !== "register" || !initialQuery) return;
    const id = ++latest.current;
    lookup(initialQuery).then((next) => id === latest.current && setState(next));
  }, [initialQuery, mode]);

  const go = (q: string) => router.replace(`/domains?q=${encodeURIComponent(q)}${mode === "transfer" ? "&mode=transfer" : ""}`, { scroll: false });

  if (mode === "transfer") {
    const parsed = initialQuery ? parseDomainInput(initialQuery, tlds.map((t) => t.tld)) : null;
    const domain = parsed?.tld ? `${parsed.sld}.${parsed.tld}` : "";
    const tld = tlds.find((t) => t.tld === parsed?.tld);
    return (
      <div>
        <DomainSearchForm initial={initialQuery} mode="transfer" onSearch={go} />
        {initialQuery && (
          <div className="mt-8 rounded-3xl border border-line bg-panel p-6">
            {!domain || !isValidDomain(domain) ? (
              <p className="text-danger">Enter the full domain you want to transfer, for example yourbrand.com.</p>
            ) : !tld ? (
              <p className="text-danger">We can&apos;t accept transfers for .{parsed?.tld} domains yet.</p>
            ) : (
              <div className="flex flex-col justify-between gap-5 sm:flex-row sm:items-center">
                <div>
                  <p className="text-2xl font-semibold tracking-tight">{domain}</p>
                  <p className="mt-1 text-sm text-muted">
                    Transfer with 1-year renewal · {formatMoney(tld.transferPrice, currency)}. You&apos;ll enter the EPP code at checkout.
                  </p>
                </div>
                <Button
                  variant={inCart(domain) ? "secondary" : "accent"}
                  disabled={inCart(domain)}
                  onClick={() => add({ type: "domain_transfer", domain, authCode: "", name: "Domain transfer", priceHint: tld.transferPrice })}
                >
                  {inCart(domain) ? "In cart" : "Add transfer"}
                </Button>
              </div>
            )}
          </div>
        )}
      </div>
    );
  }

  const exact = state.results.find((r) => r.domain === state.exact);
  const others = state.results.filter((r) => r.domain !== state.exact);

  return (
    <div>
      <DomainSearchForm initial={initialQuery} onSearch={(q) => (go(q), search(q))} />
      <div className="mt-8" aria-live="polite">
        {state.status === "loading" && (
          <p className="flex items-center gap-3 text-muted">
            <Spinner /> Checking availability across extensions…
          </p>
        )}
        {state.status === "error" && <p className="text-danger">{state.error}</p>}
        {state.status === "done" && (
          <div className="space-y-6">
            {exact && <ResultRow r={exact} big currency={currency} inCart={inCart(exact.domain)} onAdd={() => addDomain(exact)} />}
            <ul className="divide-y divide-line overflow-hidden rounded-3xl border border-line bg-panel">
              {others.map((r) => (
                <li key={r.domain}>
                  <ResultRow r={r} currency={currency} inCart={inCart(r.domain)} onAdd={() => addDomain(r)} />
                </li>
              ))}
            </ul>
          </div>
        )}
      </div>
    </div>
  );

  function addDomain(r: Result) {
    add({ type: "domain_register", domain: r.domain, years: 1, name: "Domain registration", priceHint: r.registerPrice });
  }
}

function ResultRow({ r, currency, big, inCart, onAdd }: { r: Result; currency: string; big?: boolean; inCart: boolean; onAdd: () => void }) {
  return (
    <div className={cn("flex flex-col justify-between gap-4 sm:flex-row sm:items-center", big ? "rounded-3xl border border-cyan/30 bg-panel-2 p-7" : "px-6 py-5")}>
      <div className="flex items-center gap-4">
        <span className={cn("size-2.5 shrink-0 rounded-full", r.available ? "bg-success shadow-[0_0_12px_rgba(79,240,168,0.8)]" : "bg-dim")} aria-hidden />
        <div>
          <p className={cn("font-semibold tracking-tight", big ? "text-3xl" : "text-lg", !r.available && "text-muted")}>{r.domain}</p>
          <p className="text-sm text-muted">{r.available ? `Renews at ${formatMoney(r.renewPrice, currency)}/yr` : "Already registered"}</p>
        </div>
      </div>
      {r.available ? (
        <div className="flex items-center gap-4">
          <span className={cn("font-semibold", big && "text-2xl")}>{formatMoney(r.registerPrice, currency)}</span>
          <Button size={big ? "md" : "sm"} variant={inCart ? "secondary" : big ? "accent" : "primary"} onClick={onAdd} disabled={inCart}>
            {inCart ? "In cart" : "Add to cart"}
          </Button>
        </div>
      ) : (
        <a href={`/domains?q=${encodeURIComponent(r.domain)}&mode=transfer`} className="text-sm text-cyan hover:underline">
          Own it? Transfer it
        </a>
      )}
    </div>
  );
}
