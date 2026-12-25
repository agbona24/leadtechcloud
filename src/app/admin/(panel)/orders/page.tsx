import Link from "next/link";
import { and, desc, eq, like, or, type SQL } from "drizzle-orm";
import { Card, PageTitle, STATUS_LABEL, StatusBadge, td, th } from "@/components/admin/ui";
import { db } from "@/lib/db";
import { ORDER_STATUSES, orders, type OrderStatus } from "@/lib/db/schema";
import { formatMoney } from "@/lib/money";

export const metadata = { title: "Orders" };
const PAGE = 50;

export default async function OrdersPage({ searchParams }: PageProps<"/admin/orders">) {
  const sp = await searchParams;
  const status = ORDER_STATUSES.includes(sp.status as OrderStatus) ? (sp.status as OrderStatus) : undefined;
  const q = typeof sp.q === "string" ? sp.q.trim().slice(0, 100) : "";
  const page = Math.max(1, Number(sp.page) || 1);

  const where: SQL[] = [];
  if (status) where.push(eq(orders.status, status));
  if (q) where.push(or(like(orders.reference, `%${q}%`), like(orders.customerEmail, `%${q}%`), like(orders.customerName, `%${q}%`))!);

  const rows = await db
    .select()
    .from(orders)
    .where(where.length ? and(...where) : undefined)
    .orderBy(desc(orders.createdAt))
    .limit(PAGE + 1)
    .offset((page - 1) * PAGE);
  const hasMore = rows.length > PAGE;
  const qs = (p: Record<string, string | number | undefined>) =>
    "?" + new URLSearchParams(Object.entries({ status, q, ...p }).filter(([, v]) => v !== undefined && v !== "") as [string, string][]).toString();

  return (
    <>
      <PageTitle title="Orders" sub="Every purchase, its payment and its provisioning status." />
      <form className="mb-5 flex flex-wrap gap-2">
        <input name="q" defaultValue={q} placeholder="Search reference, email or name" className="field max-w-xs !py-2" />
        <select name="status" defaultValue={status ?? ""} className="field max-w-[200px] !py-2">
          <option value="">All statuses</option>
          {ORDER_STATUSES.map((s) => (
            <option key={s} value={s}>
              {STATUS_LABEL[s]}
            </option>
          ))}
        </select>
        <button className="rounded-xl border border-line px-4 text-sm hover:bg-white/5">Filter</button>
      </form>
      <Card className="overflow-x-auto">
        <table className="w-full min-w-[760px] text-sm">
          <thead className="border-b border-line">
            <tr>
              <th className={th}>Order</th>
              <th className={th}>Customer</th>
              <th className={th}>Gateway</th>
              <th className={th}>Total</th>
              <th className={th}>Status</th>
              <th className={th}>Created</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-line">
            {rows.slice(0, PAGE).map((o) => (
              <tr key={o.id} className="hover:bg-white/[0.02]">
                <td className={td}>
                  <Link href={`/admin/orders/${o.id}`} className="font-mono text-cyan hover:underline">
                    {o.reference}
                  </Link>
                </td>
                <td className={td}>
                  <p>{o.customerName}</p>
                  <p className="text-xs text-muted">{o.customerEmail}</p>
                </td>
                <td className={`${td} capitalize text-muted`}>{o.gateway}</td>
                <td className={td}>{formatMoney(o.total, o.currency)}</td>
                <td className={td}>
                  <StatusBadge status={o.status} />
                </td>
                <td className={`${td} text-muted`}>{o.createdAt.toLocaleString("en-GB", { dateStyle: "medium", timeStyle: "short" })}</td>
              </tr>
            ))}
            {!rows.length && (
              <tr>
                <td colSpan={6} className="px-4 py-10 text-center text-muted">
                  No orders match.
                </td>
              </tr>
            )}
          </tbody>
        </table>
      </Card>
      <div className="mt-4 flex justify-between text-sm">
        {page > 1 ? <Link href={qs({ page: page - 1 })} className="text-cyan">← Newer</Link> : <span />}
        {hasMore && <Link href={qs({ page: page + 1 })} className="text-cyan">Older →</Link>}
      </div>
    </>
  );
}
