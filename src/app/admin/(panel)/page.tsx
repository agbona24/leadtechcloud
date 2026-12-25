import Link from "next/link";
import { desc, eq, sql } from "drizzle-orm";
import { Card, PageTitle, StatusBadge, td, th } from "@/components/admin/ui";
import { db } from "@/lib/db";
import { orders, products, tlds } from "@/lib/db/schema";
import { env } from "@/lib/env";
import { formatMoney } from "@/lib/money";

function daysAgo(n: number) {
  return new Date(Date.now() - n * 24 * 3600 * 1000);
}

export default async function AdminOverview() {
  const currency = env.STORE_CURRENCY;
  const since = daysAgo(30);
  const [[revenue], byStatus, recent, [planCount], [tldCount]] = await Promise.all([
    db
      .select({ total: sql<number>`coalesce(sum(${orders.total}), 0)`, count: sql<number>`count(*)` })
      .from(orders)
      .where(sql`${orders.status} in ('paid','provisioning','completed','needs_attention') and ${orders.paidAt} >= ${since.getTime()}`),
    db.select({ status: orders.status, count: sql<number>`count(*)` }).from(orders).groupBy(orders.status),
    db.select().from(orders).orderBy(desc(orders.createdAt)).limit(8),
    db.select({ n: sql<number>`count(*)` }).from(products).where(eq(products.active, true)),
    db.select({ n: sql<number>`count(*)` }).from(tlds).where(eq(tlds.active, true)),
  ]);
  const count = (s: string) => byStatus.find((b) => b.status === s)?.count ?? 0;

  const stats = [
    { label: "Revenue · 30 days", value: formatMoney(revenue?.total ?? 0, currency) },
    { label: "Paid orders · 30 days", value: String(revenue?.count ?? 0) },
    { label: "Needs attention", value: String(count("needs_attention")), href: "/admin/orders?status=needs_attention", alert: count("needs_attention") > 0 },
    { label: "Awaiting payment", value: String(count("pending_payment")), href: "/admin/orders?status=pending_payment" },
  ];

  return (
    <>
      <PageTitle title="Overview" sub={`${planCount?.n ?? 0} active plans · ${tldCount?.n ?? 0} domain extensions on sale`} />
      <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        {stats.map((s) => {
          const body = (
            <Card className={s.alert ? "border-danger/40 p-5" : "p-5"}>
              <p className="text-xs uppercase tracking-wider text-dim">{s.label}</p>
              <p className={s.alert ? "mt-2 text-3xl font-semibold text-danger" : "mt-2 text-3xl font-semibold"}>{s.value}</p>
            </Card>
          );
          return s.href ? (
            <Link key={s.label} href={s.href}>
              {body}
            </Link>
          ) : (
            <div key={s.label}>{body}</div>
          );
        })}
      </div>
      <h2 className="mb-3 mt-10 text-lg font-semibold">Recent orders</h2>
      <Card className="overflow-x-auto">
        <table className="w-full min-w-[640px] text-sm">
          <thead className="border-b border-line">
            <tr>
              <th className={th}>Order</th>
              <th className={th}>Customer</th>
              <th className={th}>Total</th>
              <th className={th}>Status</th>
              <th className={th}>Created</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-line">
            {recent.map((o) => (
              <tr key={o.id} className="hover:bg-white/[0.02]">
                <td className={td}>
                  <Link href={`/admin/orders/${o.id}`} className="font-mono text-cyan hover:underline">
                    {o.reference}
                  </Link>
                </td>
                <td className={td}>{o.customerEmail}</td>
                <td className={td}>{formatMoney(o.total, o.currency)}</td>
                <td className={td}>
                  <StatusBadge status={o.status} />
                </td>
                <td className={`${td} text-muted`}>{o.createdAt.toLocaleString("en-GB", { dateStyle: "medium", timeStyle: "short" })}</td>
              </tr>
            ))}
            {!recent.length && (
              <tr>
                <td colSpan={5} className="px-4 py-10 text-center text-muted">
                  No orders yet.
                </td>
              </tr>
            )}
          </tbody>
        </table>
      </Card>
    </>
  );
}
