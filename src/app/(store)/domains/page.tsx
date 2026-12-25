import type { Metadata } from "next";
import { DomainResults } from "@/components/domains/DomainResults";
import { Container } from "@/components/ui/Container";
import { getActiveTlds } from "@/lib/catalog";
import { env } from "@/lib/env";
import { formatMoney } from "@/lib/money";

export const metadata: Metadata = {
  title: "Domain search, registration & transfer",
  description: "Search and register .com, .ng, .com.ng, .io and more, or transfer your existing domain. Free DNS and SSL included.",
  alternates: { canonical: "/domains" },
};

export default async function DomainsPage({ searchParams }: PageProps<"/domains">) {
  const sp = await searchParams;
  const q = typeof sp.q === "string" ? sp.q.slice(0, 253) : "";
  const mode = sp.mode === "transfer" ? "transfer" : "register";
  const tlds = await getActiveTlds();
  const currency = env.STORE_CURRENCY;

  return (
    <div className="relative pb-28 pt-36">
      <div className="grid-bg absolute inset-x-0 top-0 h-[520px] opacity-50" aria-hidden />
      <Container className="relative max-w-4xl">
        <p className="eyebrow">{mode === "transfer" ? "Domain transfer" : "Domain search"}</p>
        <h1 className="mt-4 text-headline font-semibold">
          {mode === "transfer" ? (
            <>Bring your domain <span className="text-gradient">home.</span></>
          ) : (
            <>Find a name that <span className="text-gradient">fits.</span></>
          )}
        </h1>
        <p className="mt-5 max-w-xl text-lg text-muted">
          {mode === "transfer"
            ? "Transfers include a one-year renewal. Unlock your domain and get the EPP code from your current registrar first."
            : "Search once to check availability across our most popular extensions."}
        </p>
        <div className="mt-10">
          <DomainResults key={`${mode}:${q}`} initialQuery={q} mode={mode} currency={currency} tlds={tlds.map((t) => ({ tld: t.tld, transferPrice: t.transferPrice }))} />
        </div>

        <section id="pricing" className="mt-24 scroll-mt-28" aria-labelledby="pricing-title">
          <h2 id="pricing-title" className="text-2xl font-semibold tracking-tight">
            Domain pricing
          </h2>
          <div className="mt-6 overflow-x-auto rounded-3xl border border-line">
            <table className="w-full min-w-[520px] text-left text-sm">
              <thead className="bg-white/[0.03] text-muted">
                <tr>
                  <th className="px-5 py-3 font-medium">Extension</th>
                  <th className="px-5 py-3 font-medium">Register</th>
                  <th className="px-5 py-3 font-medium">Renew</th>
                  <th className="px-5 py-3 font-medium">Transfer</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-line">
                {tlds.map((t) => (
                  <tr key={t.tld}>
                    <td className="px-5 py-3 font-medium">.{t.tld}</td>
                    <td className="px-5 py-3">{formatMoney(t.registerPrice, currency)}</td>
                    <td className="px-5 py-3 text-muted">{formatMoney(t.renewPrice, currency)}</td>
                    <td className="px-5 py-3 text-muted">{formatMoney(t.transferPrice, currency)}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
          <p className="mt-3 text-xs text-dim">Prices per year, in {currency}.</p>
        </section>
      </Container>
    </div>
  );
}
