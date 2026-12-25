import Link from "next/link";
import { asc } from "drizzle-orm";
import { Card, Flash, PageTitle, td, th } from "@/components/admin/ui";
import { db } from "@/lib/db";
import { products } from "@/lib/db/schema";
import { env } from "@/lib/env";
import { formatMoney } from "@/lib/money";

export const metadata = { title: "Hosting plans" };

export default async function ProductsPage({ searchParams }: PageProps<"/admin/products">) {
  const sp = await searchParams;
  const rows = await db.select().from(products).orderBy(asc(products.category), asc(products.sortOrder));
  const c = env.STORE_CURRENCY;
  return (
    <>
      <PageTitle
        title="Hosting plans"
        sub="Retail pricing and what's shown on the storefront. Each plan maps to a ResellersPanel plan ID."
        actions={
          <Link href="/admin/products/new" className="rounded-xl bg-fg px-4 py-2 text-sm font-medium text-ink">
            New plan
          </Link>
        }
      />
      <Flash message={typeof sp.msg === "string" ? sp.msg : null} />
      <Card className="overflow-x-auto">
        <table className="w-full min-w-[760px] text-sm">
          <thead className="border-b border-line">
            <tr>
              <th className={th}>Plan</th>
              <th className={th}>Category</th>
              <th className={th}>Monthly</th>
              <th className={th}>Yearly</th>
              <th className={th}>Provider plan</th>
              <th className={th}>Status</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-line">
            {rows.map((p) => (
              <tr key={p.id} className="hover:bg-white/[0.02]">
                <td className={td}>
                  <Link href={`/admin/products/${p.id}`} className="font-medium text-cyan hover:underline">
                    {p.name}
                  </Link>
                  {p.featured && <span className="ml-2 text-xs text-lime">popular</span>}
                </td>
                <td className={`${td} capitalize text-muted`}>{p.category}</td>
                <td className={td}>{p.priceMonthly ? formatMoney(p.priceMonthly, c) : "—"}</td>
                <td className={td}>{formatMoney(p.priceAnnual, c)}</td>
                <td className={`${td} font-mono text-xs text-muted`}>{p.providerPlanId}</td>
                <td className={td}>{p.active ? <span className="text-success">On sale</span> : <span className="text-dim">Hidden</span>}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </Card>
    </>
  );
}
