import { asc } from "drizzle-orm";
import { Card, Flash, PageTitle } from "@/components/admin/ui";
import { db } from "@/lib/db";
import { tlds, type Tld } from "@/lib/db/schema";
import { env } from "@/lib/env";
import { toMajor } from "@/lib/money";
import { applyMarkup, deleteTld, saveTld, syncWholesale } from "../actions";

export const metadata = { title: "Domain pricing" };

const cols = "grid grid-cols-[110px_repeat(3,1fr)_90px_70px_70px_70px_130px] gap-2";

function TldRow({ t, currency }: { t: Tld | null; currency: string }) {
  const m = (v: number) => toMajor(v, currency);
  return (
    <form action={saveTld} className={`${cols} items-center border-b border-line px-4 py-2 text-sm last:border-0`}>
      {t ? (
        <>
          <input type="hidden" name="tld" value={t.tld} />
          <span className="font-medium">.{t.tld}</span>
        </>
      ) : (
        <input name="tld" placeholder=".new" required className="field !px-2 !py-1.5" />
      )}
      <input name="registerPrice" type="number" step="0.01" min="0" defaultValue={t ? m(t.registerPrice) : ""} required aria-label="Register price" className="field !px-2 !py-1.5" />
      <input name="renewPrice" type="number" step="0.01" min="0" defaultValue={t ? m(t.renewPrice) : ""} required aria-label="Renew price" className="field !px-2 !py-1.5" />
      <input name="transferPrice" type="number" step="0.01" min="0" defaultValue={t ? m(t.transferPrice) : ""} required aria-label="Transfer price" className="field !px-2 !py-1.5" />
      <span className="text-xs text-dim">{t?.costPrice != null ? `$${(t.costPrice / 100).toFixed(2)}` : "—"}</span>
      <input name="sortOrder" type="number" min="0" defaultValue={t?.sortOrder ?? 0} aria-label="Sort order" className="field !px-2 !py-1.5" />
      <input type="checkbox" name="featured" defaultChecked={t?.featured} aria-label="Featured" className="size-4 accent-[var(--color-cyan)]" />
      <input type="checkbox" name="active" defaultChecked={t?.active ?? true} aria-label="On sale" className="size-4 accent-[var(--color-cyan)]" />
      <span className="flex gap-2">
        <button className="rounded-lg bg-white/10 px-3 py-1.5 text-xs hover:bg-white/20">{t ? "Save" : "Add"}</button>
        {t && (
          <button formAction={deleteTld} className="rounded-lg px-2 py-1.5 text-xs text-danger hover:bg-danger/10" aria-label={`Remove .${t.tld}`}>
            Remove
          </button>
        )}
      </span>
    </form>
  );
}

export default async function DomainPricing({ searchParams }: PageProps<"/admin/domains">) {
  const sp = await searchParams;
  const rows = await db.select().from(tlds).orderBy(asc(tlds.sortOrder), asc(tlds.tld));
  const c = env.STORE_CURRENCY;

  return (
    <>
      <PageTitle
        title="Domain pricing"
        sub={`Retail prices per year in ${c}. Wholesale costs come from ResellersPanel (USD).`}
        actions={
          <form action={syncWholesale}>
            <button className="rounded-xl border border-line px-4 py-2 text-sm hover:bg-white/5">Sync wholesale costs</button>
          </form>
        }
      />
      <Flash message={typeof sp.msg === "string" ? sp.msg : null} />
      <Flash message={typeof sp.err === "string" ? sp.err : null} tone="error" />

      <Card className="mb-6 p-5">
        <h2 className="font-semibold">Price from wholesale</h2>
        <p className="mt-1 text-sm text-muted">Sets register, renew and transfer prices to cost × exchange rate × (1 + markup), rounded up.</p>
        <form action={applyMarkup} className="mt-4 flex flex-wrap items-end gap-3 text-sm">
          <label>
            <span className="text-muted">{c} per USD</span>
            <input name="rate" type="number" step="0.01" min="0" required placeholder="e.g. 1600" className="field mt-1 w-36 !py-2" />
          </label>
          <label>
            <span className="text-muted">Markup %</span>
            <input name="markup" type="number" step="1" min="0" defaultValue="35" className="field mt-1 w-28 !py-2" />
          </label>
          <label>
            <span className="text-muted">Round up to</span>
            <input name="roundTo" type="number" step="1" min="1" defaultValue="100" className="field mt-1 w-28 !py-2" />
          </label>
          <label className="flex items-center gap-2 pb-2.5">
            <input type="checkbox" name="onlyEmpty" defaultChecked className="size-4 accent-[var(--color-cyan)]" /> Only unpriced extensions
          </label>
          <button className="rounded-xl bg-fg px-4 py-2.5 font-medium text-ink">Apply</button>
        </form>
      </Card>

      <Card className="overflow-x-auto">
        <div className="min-w-[900px]">
          <div className={`${cols} border-b border-line px-4 py-3 text-xs uppercase tracking-wider text-dim`}>
            <span>Extension</span>
            <span>Register</span>
            <span>Renew</span>
            <span>Transfer</span>
            <span>Cost (USD)</span>
            <span>Order</span>
            <span>Hot</span>
            <span>Live</span>
            <span />
          </div>
          {rows.map((t) => (
            <TldRow key={t.tld} t={t} currency={c} />
          ))}
          <TldRow t={null} currency={c} />
        </div>
      </Card>
    </>
  );
}
