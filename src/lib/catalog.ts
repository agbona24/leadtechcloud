import "server-only";
import { and, asc, eq } from "drizzle-orm";
import { db } from "@/lib/db";
import { products, tlds, type Product, type ProductCategory, type Tld } from "@/lib/db/schema";

export type PublicProduct = Pick<
  Product,
  "id" | "slug" | "name" | "category" | "tagline" | "features" | "priceMonthly" | "priceAnnual" | "setupFee" | "featured"
>;
export type PublicTld = Pick<Tld, "tld" | "registerPrice" | "renewPrice" | "transferPrice" | "featured">;

const publicProductColumns = {
  id: products.id,
  slug: products.slug,
  name: products.name,
  category: products.category,
  tagline: products.tagline,
  features: products.features,
  priceMonthly: products.priceMonthly,
  priceAnnual: products.priceAnnual,
  setupFee: products.setupFee,
  featured: products.featured,
};

export async function getActiveProducts(category?: ProductCategory): Promise<PublicProduct[]> {
  return db
    .select(publicProductColumns)
    .from(products)
    .where(category ? and(eq(products.active, true), eq(products.category, category)) : eq(products.active, true))
    .orderBy(asc(products.sortOrder), asc(products.priceAnnual));
}

export async function getActiveTlds(): Promise<PublicTld[]> {
  return db
    .select({
      tld: tlds.tld,
      registerPrice: tlds.registerPrice,
      renewPrice: tlds.renewPrice,
      transferPrice: tlds.transferPrice,
      featured: tlds.featured,
    })
    .from(tlds)
    .where(eq(tlds.active, true))
    .orderBy(asc(tlds.sortOrder), asc(tlds.tld));
}

export async function getProduct(id: string) {
  const [row] = await db.select().from(products).where(eq(products.id, id)).limit(1);
  return row ?? null;
}

export async function getTld(tld: string) {
  const [row] = await db.select().from(tlds).where(eq(tlds.tld, tld)).limit(1);
  return row ?? null;
}
