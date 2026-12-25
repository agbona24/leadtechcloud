"use server";

import { eq } from "drizzle-orm";
import { redirect } from "next/navigation";
import { z } from "zod";
import { requireAdmin } from "@/lib/auth/admin";
import { db } from "@/lib/db";
import { orders, PRODUCT_CATEGORIES, products, tlds } from "@/lib/db/schema";
import { env } from "@/lib/env";
import { toMinor } from "@/lib/money";
import { confirmPayment, logEvent, provisionOrder } from "@/lib/orders/service";
import { provider } from "@/lib/resellerpanel";
import { newId, slugify } from "@/lib/utils";

const money = z.coerce.number().min(0).max(1e9);
const bool = z.preprocess((v) => v === "on" || v === "true" || v === true, z.boolean());
const back = (path: string, msg: string, tone: "ok" | "err" = "ok") =>
  redirect(`${path}${path.includes("?") ? "&" : "?"}${tone === "ok" ? "msg" : "err"}=${encodeURIComponent(msg)}`);

// ── Hosting plans ───────────────────────────────────────────────────────────

const productForm = z.object({
  id: z.string().optional(),
  name: z.string().trim().min(2).max(80),
  slug: z.string().trim().max(80).optional(),
  category: z.enum(PRODUCT_CATEGORIES),
  tagline: z.string().trim().max(140).default(""),
  features: z.string().max(4000).default(""),
  priceMonthly: money,
  priceAnnual: money.refine((v) => v > 0, "Annual price is required"),
  setupFee: money.default(0),
  providerPlanId: z.string().trim().min(1, "ResellersPanel plan ID is required").max(120),
  sortOrder: z.coerce.number().int().min(0).max(999).default(0),
  featured: bool,
  active: bool,
});

export async function saveProduct(formData: FormData) {
  await requireAdmin();
  const parsed = productForm.safeParse(Object.fromEntries(formData));
  const id = String(formData.get("id") || "");
  const path = id ? `/admin/products/${id}` : "/admin/products/new";
  if (!parsed.success) back(path, parsed.error.issues.map((i) => `${i.path.join(".")}: ${i.message}`).join(" · "), "err");
  const d = parsed.data!;
  const c = env.STORE_CURRENCY;
  const values = {
    name: d.name,
    slug: slugify(d.slug || d.name),
    category: d.category,
    tagline: d.tagline,
    features: d.features.split("\n").map((s) => s.trim()).filter(Boolean).slice(0, 20),
    priceMonthly: toMinor(d.priceMonthly, c),
    priceAnnual: toMinor(d.priceAnnual, c),
    setupFee: toMinor(d.setupFee, c),
    providerPlanId: d.providerPlanId,
    sortOrder: d.sortOrder,
    featured: d.featured,
    active: d.active,
    updatedAt: new Date(),
  };
  try {
    if (id) await db.update(products).set(values).where(eq(products.id, id));
    else await db.insert(products).values({ id: newId(), ...values });
  } catch (err) {
    back(path, String((err as Error).message).includes("UNIQUE") ? "That slug is already used by another plan." : "Could not save the plan.", "err");
  }
  back("/admin/products", `Saved ${d.name}`);
}

export async function deleteProduct(formData: FormData) {
  await requireAdmin();
  const id = String(formData.get("id"));
  await db.delete(products).where(eq(products.id, id));
  back("/admin/products", "Plan deleted. Past orders keep their own copy of the plan details.");
}

// ── Domain pricing ──────────────────────────────────────────────────────────

const tldForm = z.object({
  tld: z
    .string()
    .trim()
    .toLowerCase()
    .transform((s) => s.replace(/^\./, ""))
    .pipe(z.string().regex(/^[a-z0-9]+(\.[a-z0-9]+)*$/, "Invalid extension")),
  registerPrice: money,
  renewPrice: money,
  transferPrice: money,
  sortOrder: z.coerce.number().int().min(0).max(999).default(0),
  featured: bool,
  active: bool,
});

export async function saveTld(formData: FormData) {
  await requireAdmin();
  const parsed = tldForm.safeParse(Object.fromEntries(formData));
  if (!parsed.success) back("/admin/domains", parsed.error.issues[0]?.message ?? "Invalid input", "err");
  const d = parsed.data!;
  const c = env.STORE_CURRENCY;
  const values = {
    registerPrice: toMinor(d.registerPrice, c),
    renewPrice: toMinor(d.renewPrice, c),
    transferPrice: toMinor(d.transferPrice, c),
    sortOrder: d.sortOrder,
    featured: d.featured,
    active: d.active,
    updatedAt: new Date(),
  };
  await db.insert(tlds).values({ tld: d.tld, ...values }).onConflictDoUpdate({ target: tlds.tld, set: values });
  back("/admin/domains", `Saved .${d.tld}`);
}

export async function deleteTld(formData: FormData) {
  await requireAdmin();
  const tld = String(formData.get("tld"));
  await db.delete(tlds).where(eq(tlds.tld, tld));
  back("/admin/domains", `Removed .${tld}`);
}

/** Pulls wholesale costs from ResellersPanel. New extensions are added inactive so nothing goes on sale unreviewed. */
export async function syncWholesale() {
  await requireAdmin();
  let message: string;
  try {
    const p = provider();
    const [remoteTlds, remotePlans] = await Promise.all([p.listTlds(), p.listPlans().catch(() => [])]);
    const local = new Map((await db.select().from(tlds)).map((t) => [t.tld, t]));
    let updated = 0;
    let added = 0;
    for (const r of remoteTlds) {
      const cost = Math.round(r.registerPrice * 100);
      if (local.has(r.tld)) {
        await db.update(tlds).set({ costPrice: cost, updatedAt: new Date() }).where(eq(tlds.tld, r.tld));
        updated++;
      } else {
        await db.insert(tlds).values({ tld: r.tld, registerPrice: 0, renewPrice: 0, transferPrice: 0, costPrice: cost, active: false, sortOrder: 500 });
        added++;
      }
    }
    let plans = 0;
    for (const rp of remotePlans) {
      if (rp.annualPrice == null) continue;
      const res = await db
        .update(products)
        .set({ costAnnual: Math.round(rp.annualPrice * 100), updatedAt: new Date() })
        .where(eq(products.providerPlanId, rp.id))
        .returning({ id: products.id });
      plans += res.length;
    }
    message = `Synced ${updated} extensions, added ${added} new (inactive), updated cost on ${plans} plans.`;
  } catch (err) {
    back("/admin/domains", `Sync failed: ${(err as Error).message}`, "err");
  }
  back("/admin/domains", message!);
}

const pricingForm = z.object({
  rate: z.coerce.number().positive().max(1e6),
  markup: z.coerce.number().min(0).max(1000),
  roundTo: z.coerce.number().int().min(1).max(100000).default(100),
  onlyEmpty: bool,
});

/** Retail = wholesale cost × exchange rate × (1 + markup%), rounded up. Applies to extensions with a synced cost. */
export async function applyMarkup(formData: FormData) {
  await requireAdmin();
  const parsed = pricingForm.safeParse(Object.fromEntries(formData));
  if (!parsed.success) back("/admin/domains", "Enter a valid exchange rate and markup.", "err");
  const { rate, markup, roundTo, onlyEmpty } = parsed.data!;
  const c = env.STORE_CURRENCY;
  const rows = await db.select().from(tlds);
  let n = 0;
  for (const t of rows) {
    if (t.costPrice == null) continue;
    if (onlyEmpty && t.registerPrice > 0) continue;
    const retailMajor = Math.ceil(((t.costPrice / 100) * rate * (1 + markup / 100)) / roundTo) * roundTo;
    const price = toMinor(retailMajor, c);
    await db.update(tlds).set({ registerPrice: price, renewPrice: price, transferPrice: price, updatedAt: new Date() }).where(eq(tlds.tld, t.tld));
    n++;
  }
  back("/admin/domains", `Updated retail prices on ${n} extensions. Review renew and transfer prices before activating.`);
}

// ── Orders ──────────────────────────────────────────────────────────────────

export async function retryProvisioning(formData: FormData) {
  await requireAdmin();
  const id = String(formData.get("id"));
  const result = await provisionOrder(id);
  back(`/admin/orders/${id}`, result.ok ? "All items provisioned." : (result.reason ?? "Some items still failed — see the log."), result.ok ? "ok" : "err");
}

export async function recheckPayment(formData: FormData) {
  const admin = await requireAdmin();
  const id = String(formData.get("id"));
  const [order] = await db.select().from(orders).where(eq(orders.id, id)).limit(1);
  if (!order) back("/admin/orders", "Order not found", "err");
  const r = await confirmPayment(order!.reference, `admin re-check by ${admin.email}`);
  back(`/admin/orders/${id}`, `Payment check: ${r.status.replace("_", " ")}`);
}

const statusForm = z.object({ id: z.string(), status: z.enum(["cancelled", "refunded", "completed"]) });

export async function setOrderStatus(formData: FormData) {
  const admin = await requireAdmin();
  const { id, status } = statusForm.parse(Object.fromEntries(formData));
  await db.update(orders).set({ status, updatedAt: new Date() }).where(eq(orders.id, id));
  await logEvent(id, "status", `Status set to ${status} by ${admin.email}`);
  back(`/admin/orders/${id}`, `Order marked ${status}.`);
}

export async function saveNotes(formData: FormData) {
  await requireAdmin();
  const id = String(formData.get("id"));
  const notes = String(formData.get("notes") ?? "").slice(0, 4000);
  await db.update(orders).set({ adminNotes: notes, updatedAt: new Date() }).where(eq(orders.id, id));
  back(`/admin/orders/${id}`, "Notes saved.");
}
