import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { Button } from "@/components/ui/Button";
import { Container } from "@/components/ui/Container";
import { env, mockAllowed } from "@/lib/env";
import { formatMoney } from "@/lib/money";
import { getOrderByReference } from "@/lib/orders/service";

export const metadata: Metadata = { title: "Demo payment", robots: { index: false } };
export const dynamic = "force-dynamic";

/** Stand-in for a hosted payment page while PAYMENT_GATEWAY=mock. */
export default async function DemoPayPage({ searchParams }: PageProps<"/checkout/demo-pay">) {
  if (!mockAllowed || env.PAYMENT_GATEWAY !== "mock") notFound();
  const sp = await searchParams;
  const reference = typeof sp.reference === "string" ? sp.reference : "";
  const token = typeof sp.token === "string" ? sp.token : "";
  const found = reference ? await getOrderByReference(reference) : null;
  if (!found) notFound();
  const { order } = found;

  return (
    <Container className="max-w-md pb-28 pt-40">
      <div className="rounded-[2rem] border border-dashed border-lime/40 bg-panel p-8">
        <p className="font-mono text-xs uppercase tracking-[0.2em] text-lime">Demo payment · no money moves</p>
        <h1 className="mt-4 text-3xl font-semibold tracking-tight">{formatMoney(order.total, order.currency)}</h1>
        <p className="mt-1 text-sm text-muted">
          Order {order.reference} · {order.customerEmail}
        </p>
        <p className="mt-6 text-sm text-muted">
          This page simulates the gateway&apos;s hosted checkout. Set <code className="text-fg">PAYMENT_GATEWAY=paystack</code> or{" "}
          <code className="text-fg">flutterwave</code> with your keys to take real payments.
        </p>
        <form action="/api/payments/demo" method="post" className="mt-8 grid gap-3">
          <input type="hidden" name="reference" value={order.reference} />
          <input type="hidden" name="token" value={token} />
          <Button type="submit" name="outcome" value="approve" variant="accent" size="lg">
            Simulate successful payment
          </Button>
          <Button type="submit" name="outcome" value="decline" variant="secondary">
            Simulate failed payment
          </Button>
        </form>
      </div>
    </Container>
  );
}
