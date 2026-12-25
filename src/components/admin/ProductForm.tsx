import { PRODUCT_CATEGORIES, type Product } from "@/lib/db/schema";
import { toMajor } from "@/lib/money";
import { saveProduct } from "@/app/admin/(panel)/actions";

export function ProductForm({ product, currency }: { product?: Product | null; currency: string }) {
  const m = (v?: number | null) => (v == null ? "" : String(toMajor(v, currency)));
  return (
    <form action={saveProduct} className="grid max-w-3xl gap-5 sm:grid-cols-2">
      {product && <input type="hidden" name="id" value={product.id} />}
      <label className="text-sm">
        <span className="text-muted">Plan name</span>
        <input name="name" required defaultValue={product?.name} className="field mt-1.5" />
      </label>
      <label className="text-sm">
        <span className="text-muted">Slug</span>
        <input name="slug" defaultValue={product?.slug} placeholder="auto from name" className="field mt-1.5" />
      </label>
      <label className="text-sm">
        <span className="text-muted">Category</span>
        <select name="category" defaultValue={product?.category ?? "shared"} className="field mt-1.5 capitalize">
          {PRODUCT_CATEGORIES.map((c) => (
            <option key={c} value={c}>
              {c}
            </option>
          ))}
        </select>
      </label>
      <label className="text-sm">
        <span className="text-muted">ResellersPanel plan ID</span>
        <input name="providerPlanId" required defaultValue={product?.providerPlanId} className="field mt-1.5 font-mono" />
      </label>
      <label className="text-sm sm:col-span-2">
        <span className="text-muted">Tagline</span>
        <input name="tagline" defaultValue={product?.tagline} className="field mt-1.5" />
      </label>
      <label className="text-sm">
        <span className="text-muted">Monthly price ({currency}) · 0 = annual only</span>
        <input name="priceMonthly" type="number" min="0" step="0.01" defaultValue={m(product?.priceMonthly) || "0"} className="field mt-1.5" />
      </label>
      <label className="text-sm">
        <span className="text-muted">Price per year ({currency})</span>
        <input name="priceAnnual" type="number" min="0" step="0.01" required defaultValue={m(product?.priceAnnual)} className="field mt-1.5" />
      </label>
      <label className="text-sm">
        <span className="text-muted">One-time setup fee ({currency})</span>
        <input name="setupFee" type="number" min="0" step="0.01" defaultValue={m(product?.setupFee) || "0"} className="field mt-1.5" />
      </label>
      <label className="text-sm">
        <span className="text-muted">Sort order</span>
        <input name="sortOrder" type="number" min="0" defaultValue={product?.sortOrder ?? 0} className="field mt-1.5" />
      </label>
      <label className="text-sm sm:col-span-2">
        <span className="text-muted">Features (one per line)</span>
        <textarea name="features" rows={7} defaultValue={product?.features.join("\n")} className="field mt-1.5" />
      </label>
      <div className="flex gap-6 text-sm sm:col-span-2">
        <label className="flex items-center gap-2">
          <input type="checkbox" name="active" defaultChecked={product?.active ?? true} className="size-4 accent-[var(--color-cyan)]" /> On sale
        </label>
        <label className="flex items-center gap-2">
          <input type="checkbox" name="featured" defaultChecked={product?.featured ?? false} className="size-4 accent-[var(--color-cyan)]" /> Highlight as most popular
        </label>
      </div>
      {product?.costAnnual != null && (
        <p className="text-xs text-dim sm:col-span-2">
          Last synced wholesale cost: ${(product.costAnnual / 100).toFixed(2)} per year.
        </p>
      )}
      <div className="sm:col-span-2">
        <button className="rounded-xl bg-fg px-5 py-2.5 text-sm font-medium text-ink">Save plan</button>
      </div>
    </form>
  );
}
