"use client";

import Link from "next/link";
import { useMemo, useState } from "react";
import { countryOptions } from "@/lib/countries";
import { formatMoney } from "@/lib/money";
import { cn } from "@/lib/utils";
import { toCartInput, useCart } from "@/store/cart";
import { Button, ButtonLink, Spinner } from "@/components/ui/Button";
import { useHydrated } from "@/lib/use-hydrated";
import { useQuote } from "./useQuote";

type Fields = {
  name: string;
  email: string;
  phone: string;
  company: string;
  address: string;
  city: string;
  state: string;
  postalCode: string;
  country: string;
  acceptTerms: boolean;
};

const empty: Fields = { name: "", email: "", phone: "", company: "", address: "", city: "", state: "", postalCode: "", country: "NG", acceptTerms: false };

export function CheckoutForm({ currency, gatewayLabel }: { currency: string; gatewayLabel: string }) {
  const { items, update } = useCart();
  const mounted = useHydrated();
  const [fields, setFields] = useState<Fields>(empty);
  const [errors, setErrors] = useState<Partial<Record<keyof Fields, string>>>({});
  const [lineErrors, setLineErrors] = useState<Record<number, string>>({});
  const [formError, setFormError] = useState<string | null>(null);
  const [submitting, setSubmitting] = useState(false);
  const countries = useMemo(() => countryOptions(), []);
  const { quote } = useQuote(mounted ? items : []);

  if (!mounted) return <div className="h-96 animate-pulse rounded-3xl bg-panel" />;
  if (!items.length)
    return (
      <div className="rounded-3xl border border-line bg-panel p-12 text-center">
        <p>Your cart is empty.</p>
        <ButtonLink href="/#plans" className="mt-6">
          Browse hosting
        </ButtonLink>
      </div>
    );

  const set = <K extends keyof Fields>(k: K, v: Fields[K]) => {
    setFields((f) => ({ ...f, [k]: v }));
    if (errors[k]) setErrors((e) => ({ ...e, [k]: undefined }));
  };

  const transfers = items.filter((i) => i.type === "domain_transfer");

  async function submit(e: React.FormEvent) {
    e.preventDefault();
    setSubmitting(true);
    setFormError(null);
    setLineErrors({});
    try {
      const res = await fetch("/api/checkout", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ items: toCartInput(items), customer: fields }),
      });
      const data = await res.json();
      if (!res.ok) {
        setFormError(data.error ?? "Checkout failed.");
        if (data.fieldErrors) setErrors(data.fieldErrors);
        if (data.lineErrors) setLineErrors(Object.fromEntries(data.lineErrors.map((l: { index: number; error: string }) => [l.index, l.error])));
        setSubmitting(false);
        return;
      }
      window.location.assign(data.authorizationUrl);
    } catch {
      setFormError("We couldn't reach the server. Check your connection and try again.");
      setSubmitting(false);
    }
  }

  const input = (k: keyof Fields, label: string, props: React.InputHTMLAttributes<HTMLInputElement> = {}) => (
    <label className="block text-sm">
      <span className="text-muted">{label}</span>
      <input
        className="field mt-1.5"
        name={k}
        value={fields[k] as string}
        onChange={(e) => set(k, e.target.value as never)}
        aria-invalid={Boolean(errors[k])}
        aria-describedby={errors[k] ? `${k}-err` : undefined}
        {...props}
      />
      {errors[k] && (
        <span id={`${k}-err`} className="mt-1 block text-xs text-danger">
          {errors[k]}
        </span>
      )}
    </label>
  );

  return (
    <form onSubmit={submit} className="grid gap-8 lg:grid-cols-[1fr_380px]" noValidate>
      <div className="space-y-8">
        <fieldset className="rounded-3xl border border-line bg-panel p-6 sm:p-8">
          <legend className="sr-only">Contact details</legend>
          <h2 className="text-lg font-semibold">Your details</h2>
          <p className="mt-1 text-sm text-muted">Used for your account, invoices and domain registration records.</p>
          <div className="mt-6 grid gap-4 sm:grid-cols-2">
            {input("name", "Full name", { autoComplete: "name", required: true })}
            {input("email", "Email", { type: "email", autoComplete: "email", required: true })}
            {input("phone", "Phone", { type: "tel", autoComplete: "tel", placeholder: "+234 800 000 0000", required: true })}
            {input("company", "Company (optional)", { autoComplete: "organization" })}
            <div className="sm:col-span-2">{input("address", "Street address", { autoComplete: "street-address", required: true })}</div>
            {input("city", "City", { autoComplete: "address-level2", required: true })}
            {input("state", "State / region", { autoComplete: "address-level1", required: true })}
            {input("postalCode", "Postal code (optional)", { autoComplete: "postal-code" })}
            <label className="block text-sm">
              <span className="text-muted">Country</span>
              <select className="field mt-1.5" value={fields.country} onChange={(e) => set("country", e.target.value)} autoComplete="country">
                {countries.map((c) => (
                  <option key={c.code} value={c.code}>
                    {c.name}
                  </option>
                ))}
              </select>
            </label>
          </div>
        </fieldset>

        {transfers.length > 0 && (
          <fieldset className="rounded-3xl border border-line bg-panel p-6 sm:p-8">
            <h2 className="text-lg font-semibold">Transfer authorisation</h2>
            <p className="mt-1 text-sm text-muted">Get the EPP / auth code from your current registrar and make sure the domain is unlocked.</p>
            <div className="mt-6 space-y-4">
              {transfers.map((t) => {
                const idx = items.indexOf(t);
                return (
                  <label key={t.key} className="block text-sm">
                    <span className="text-muted">EPP code for {t.domain}</span>
                    <input
                      className="field mt-1.5 font-mono"
                      type="password"
                      autoComplete="off"
                      value={t.type === "domain_transfer" ? t.authCode : ""}
                      onChange={(e) => update(t.key, { authCode: e.target.value })}
                      aria-invalid={Boolean(lineErrors[idx])}
                    />
                    {lineErrors[idx] && <span className="mt-1 block text-xs text-danger">{lineErrors[idx]}</span>}
                  </label>
                );
              })}
            </div>
          </fieldset>
        )}
      </div>

      <aside className="h-fit rounded-3xl border border-line bg-panel-2 p-6 lg:sticky lg:top-28">
        <h2 className="text-lg font-semibold">Order summary</h2>
        <ul className="mt-5 space-y-4 text-sm">
          {items.map((item, idx) => {
            const line = quote?.lines[idx];
            const err = lineErrors[idx] ?? line?.error;
            return (
              <li key={item.key}>
                <div className="flex justify-between gap-4">
                  <div className="min-w-0">
                    <p className="font-medium">{line?.label ?? item.name}</p>
                    <p className="truncate text-muted">{[line?.domain || item.domain || "No domain set", line?.detail].filter(Boolean).join(" · ")}</p>
                  </div>
                  <span className="tabular-nums">{line ? formatMoney(line.amount, currency) : "—"}</span>
                </div>
                {err && (
                  <p className="mt-1 text-xs text-danger">
                    {err}{" "}
                    <Link href="/cart" className="underline">
                      Edit cart
                    </Link>
                  </p>
                )}
              </li>
            );
          })}
        </ul>
        <div className="mt-5 flex items-center justify-between border-t border-line pt-5">
          <span className="font-medium">Total due</span>
          <span className="text-2xl font-semibold tabular-nums">{quote ? formatMoney(quote.total, currency) : "—"}</span>
        </div>

        <label className="mt-6 flex items-start gap-3 text-sm text-muted">
          <input
            type="checkbox"
            checked={fields.acceptTerms}
            onChange={(e) => set("acceptTerms", e.target.checked)}
            className="mt-0.5 size-4 accent-[var(--color-cyan)]"
            aria-invalid={Boolean(errors.acceptTerms)}
          />
          <span>
            I agree to the{" "}
            <Link href="/terms" className="text-cyan hover:underline" target="_blank">
              terms of service
            </Link>{" "}
            and{" "}
            <Link href="/privacy" className="text-cyan hover:underline" target="_blank">
              privacy policy
            </Link>
            .
          </span>
        </label>
        {errors.acceptTerms && <p className="mt-1 text-xs text-danger">{errors.acceptTerms}</p>}

        {formError && (
          <p role="alert" className="mt-5 rounded-2xl border border-danger/30 bg-danger/10 p-3 text-sm text-danger">
            {formError}
          </p>
        )}

        <Button type="submit" variant="accent" size="lg" className={cn("mt-6 w-full")} disabled={submitting || !quote}>
          {submitting ? (
            <>
              <Spinner /> Redirecting to payment…
            </>
          ) : (
            <>Pay {quote ? formatMoney(quote.total, currency) : ""} securely</>
          )}
        </Button>
        <p className="mt-3 text-center text-xs text-dim">Processed by {gatewayLabel}. We never see or store your card details.</p>
      </aside>
    </form>
  );
}
