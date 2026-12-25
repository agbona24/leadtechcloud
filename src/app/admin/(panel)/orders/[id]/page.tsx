import Link from "next/link";
import { notFound } from "next/navigation";
import { asc, desc, eq } from "drizzle-orm";
import { Card, Flash, PageTitle, StatusBadge, td, th } from "@/components/admin/ui";
import { db } from "@/lib/db";
import { orderEvents, orderItems, orders } from "@/lib/db/schema";
import { formatMoney } from "@/lib/money";
import { cn } from "@/lib/utils";
import { recheckPayment, retryProvisioning, saveNotes, setOrderStatus } from "../../actions";

const TYPE_LABEL = { hosting: "Hosting", domain_register: "Registration", domain_transfer: "Transfer" } as const;

export default async function OrderDetail({ params, searchParams }: PageProps<"/admin/orders/[id]">) {
  const { id } = await params;
  const sp = await searchParams;
  const [order] = await db.select().from(orders).where(eq(orders.id, id)).limit(1);
  if (!order) notFound();
  const [items, events] = await Promise.all([
    db.select().from(orderItems).where(eq(orderItems.orderId, id)).orderBy(asc(orderItems.createdAt)),
    db.select().from(orderEvents).where(eq(orderEvents.orderId, id)).orderBy(desc(orderEvents.createdAt)),
  ]);
  const canRetry = order.status === "needs_attention" || order.status === "paid";

  return (
    <>
      <Link href="/admin/orders" className="text-sm text-muted hover:text-fg">
        ← Orders
      </Link>
      <div className="mt-3">
        <PageTitle
          title={order.reference}
          sub={`Created ${order.createdAt.toLocaleString("en-GB")}${order.paidAt ? ` · paid ${order.paidAt.toLocaleString("en-GB")}` : ""}`}
          actions={<StatusBadge status={order.status} />}
        />
      </div>
      <Flash message={typeof sp.msg === "string" ? sp.msg : null} />
      <Flash message={typeof sp.err === "string" ? sp.err : null} tone="error" />

      <div className="grid gap-6 xl:grid-cols-[1.6fr_1fr]">
        <div className="space-y-6">
          <Card className="overflow-x-auto">
            <table className="w-full min-w-[640px] text-sm">
              <thead className="border-b border-line">
                <tr>
                  <th className={th}>Item</th>
                  <th className={th}>Domain</th>
                  <th className={th}>Term</th>
                  <th className={th}>Amount</th>
                  <th className={th}>Provisioning</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-line">
                {items.map((i) => (
                  <tr key={i.id}>
                    <td className={td}>
                      <p>{i.label}</p>
                      <p className="text-xs text-muted">
                        {TYPE_LABEL[i.type]}
                        {i.providerPlanId && ` · plan ${i.providerPlanId}`}
                        {i.type === "domain_transfer" && ` · EPP ${i.authCode ? "••••" + i.authCode.slice(-2) : "missing"}`}
                      </p>
                    </td>
                    <td className={`${td} font-mono text-xs`}>{i.domain}</td>
                    <td className={td}>{i.termMonths === 1 ? "1 mo" : `${i.termMonths / 12} yr`}</td>
                    <td className={td}>{formatMoney(i.amount, order.currency)}</td>
                    <td className={td}>
                      <span className={cn("text-xs font-medium", i.status === "provisioned" ? "text-success" : i.status === "failed" ? "text-danger" : "text-muted")}>
                        {i.status}
                      </span>
                      {i.providerReference && <p className="font-mono text-[0.7rem] text-dim">{i.providerReference}</p>}
                      {i.lastError && <p className="max-w-[220px] text-[0.7rem] text-danger">{i.lastError}</p>}
                    </td>
                  </tr>
                ))}
              </tbody>
              <tfoot className="border-t border-line">
                <tr>
                  <td className={td} colSpan={3}>
                    Total
                  </td>
                  <td className={`${td} font-semibold`} colSpan={2}>
                    {formatMoney(order.total, order.currency)}
                  </td>
                </tr>
              </tfoot>
            </table>
          </Card>

          <Card className="p-5">
            <h2 className="font-semibold">Activity</h2>
            <ol className="mt-4 space-y-3 text-sm">
              {events.map((e) => (
                <li key={e.id} className="flex gap-3">
                  <span className="mt-1.5 size-1.5 shrink-0 rounded-full bg-cyan" aria-hidden />
                  <div>
                    <p>{e.message}</p>
                    <p className="text-xs text-dim">{e.createdAt.toLocaleString("en-GB")}</p>
                  </div>
                </li>
              ))}
            </ol>
          </Card>
        </div>

        <div className="space-y-6">
          <Card className="p-5 text-sm">
            <h2 className="font-semibold">Customer</h2>
            <dl className="mt-3 space-y-1.5 text-muted">
              <div className="text-fg">{order.customerName}</div>
              {order.customerCompany && <div>{order.customerCompany}</div>}
              <div>
                <a className="text-cyan" href={`mailto:${order.customerEmail}`}>
                  {order.customerEmail}
                </a>
              </div>
              <div>{order.customerPhone}</div>
              <div>
                {order.addressLine}, {order.city}, {order.state} {order.postalCode} · {order.country}
              </div>
            </dl>
            <h2 className="mt-6 font-semibold">Payment</h2>
            <p className="mt-2 text-muted">
              <span className="capitalize">{order.gateway}</span>
              {order.gatewayReference && <span className="font-mono"> · {order.gatewayReference}</span>}
            </p>
          </Card>

          <Card className="space-y-3 p-5">
            <h2 className="font-semibold">Actions</h2>
            {order.status === "pending_payment" && (
              <form action={recheckPayment}>
                <input type="hidden" name="id" value={order.id} />
                <button className="w-full rounded-xl border border-line px-4 py-2.5 text-sm hover:bg-white/5">Re-check payment with gateway</button>
              </form>
            )}
            {canRetry && (
              <form action={retryProvisioning}>
                <input type="hidden" name="id" value={order.id} />
                <button className="w-full rounded-xl bg-fg px-4 py-2.5 text-sm font-medium text-ink">Retry provisioning</button>
              </form>
            )}
            <form action={setOrderStatus} className="flex gap-2">
              <input type="hidden" name="id" value={order.id} />
              <select name="status" className="field !py-2 text-sm" defaultValue="completed">
                <option value="completed">Mark completed (handled manually)</option>
                <option value="refunded">Mark refunded</option>
                <option value="cancelled">Mark cancelled</option>
              </select>
              <button className="rounded-xl border border-line px-4 text-sm hover:bg-white/5">Set</button>
            </form>
            <p className="text-xs text-dim">Marking refunded does not move money — issue the refund in your payment gateway dashboard.</p>
          </Card>

          <Card className="p-5">
            <form action={saveNotes}>
              <input type="hidden" name="id" value={order.id} />
              <label className="block text-sm font-semibold">
                Internal notes
                <textarea name="notes" defaultValue={order.adminNotes ?? ""} rows={4} className="field mt-2 font-normal" />
              </label>
              <button className="mt-2 rounded-xl border border-line px-4 py-2 text-sm hover:bg-white/5">Save notes</button>
            </form>
          </Card>
        </div>
      </div>
    </>
  );
}
