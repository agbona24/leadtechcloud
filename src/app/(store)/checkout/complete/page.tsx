import type { Metadata } from "next";
import Link from "next/link";
import { ClearCart } from "@/components/cart/ClearCart";
import { ButtonLink } from "@/components/ui/Button";
import { Container } from "@/components/ui/Container";
import { formatMoney } from "@/lib/money";
import { confirmPayment, getOrderByReference } from "@/lib/orders/service";
import { site } from "@/lib/site";

export const metadata: Metadata = { title: "Order status", robots: { index: false } };
export const dynamic = "force-dynamic";

const first = (v: string | string[] | undefined) => (Array.isArray(v) ? v[0] : v);

export default async function CompletePage({ searchParams }: PageProps<"/checkout/complete">) {
  const sp = await searchParams;
  const reference = (first(sp.reference) ?? first(sp.tx_ref) ?? "").slice(0, 64);
  if (!reference) return <Message title="We couldn't find that order" body="The payment link is missing an order reference." />;

  // Verifies with the gateway server-side; never trusts the redirect's query string.
  try {
    await confirmPayment(reference, "checkout return");
  } catch (err) {
    console.error("[checkout/complete]", err);
  }
  const found = await getOrderByReference(reference);
  if (!found) return <Message title="We couldn't find that order" body="Check the link in your email, or contact support with your payment receipt." />;
  const { order, items } = found;

  if (order.status === "pending_payment") {
    return (
      <Message
        title="Payment not completed yet"
        body="We haven't received confirmation of your payment. If you were charged, it can take a minute to arrive — refresh this page. Otherwise you can return to checkout."
        actions={
          <>
            <ButtonLink href={`/checkout/complete?reference=${encodeURIComponent(reference)}`}>Refresh status</ButtonLink>
            <ButtonLink href="/checkout" variant="secondary">
              Back to checkout
            </ButtonLink>
          </>
        }
      />
    );
  }

  const done = order.status === "completed";
  return (
    <Container className="max-w-3xl pb-28 pt-40">
      <ClearCart />
      <div className="rounded-[2rem] border border-line bg-panel p-8 sm:p-12">
        <span className={done ? "text-success" : "text-cyan"} aria-hidden>
          <svg viewBox="0 0 48 48" className="size-12">
            <circle cx="24" cy="24" r="22" fill="none" stroke="currentColor" strokeOpacity="0.3" strokeWidth="2" />
            <path d="m15 24.5 6 6 12-13" fill="none" stroke="currentColor" strokeWidth="3" strokeLinecap="round" strokeLinejoin="round" />
          </svg>
        </span>
        <h1 className="mt-6 text-4xl font-semibold tracking-tight">{done ? "You're all set." : "Payment received."}</h1>
        <p className="mt-3 text-muted">
          {done
            ? `Your services are being activated. We've sent the details to ${order.customerEmail}.`
            : `Thanks — we're finishing setup on our side and will email ${order.customerEmail} as soon as everything is live.`}
        </p>
        <dl className="mt-8 grid gap-4 rounded-2xl border border-line p-5 text-sm sm:grid-cols-3">
          <div>
            <dt className="text-muted">Order</dt>
            <dd className="mt-1 font-mono">{order.reference}</dd>
          </div>
          <div>
            <dt className="text-muted">Total paid</dt>
            <dd className="mt-1 font-medium">{formatMoney(order.total, order.currency)}</dd>
          </div>
          <div>
            <dt className="text-muted">Status</dt>
            <dd className="mt-1 font-medium">{done ? "Active" : "Setting up"}</dd>
          </div>
        </dl>
        <ul className="mt-6 divide-y divide-line text-sm">
          {items.map((i) => (
            <li key={i.id} className="flex justify-between py-3">
              <span>
                {i.label} · <span className="text-muted">{i.domain}</span>
              </span>
              <span>{formatMoney(i.amount, order.currency)}</span>
            </li>
          ))}
        </ul>
        <div className="mt-8 flex flex-wrap gap-3">
          <ButtonLink href="/">Back to home</ButtonLink>
          <ButtonLink href={`mailto:${site.supportEmail}?subject=Order%20${order.reference}`} variant="secondary">
            Contact support
          </ButtonLink>
        </div>
      </div>
    </Container>
  );
}

function Message({ title, body, actions }: { title: string; body: string; actions?: React.ReactNode }) {
  return (
    <Container className="max-w-2xl pb-28 pt-40 text-center">
      <h1 className="text-4xl font-semibold tracking-tight">{title}</h1>
      <p className="mt-4 text-muted">{body}</p>
      <div className="mt-8 flex justify-center gap-3">{actions ?? <Link href="/" className="text-cyan hover:underline">Go home</Link>}</div>
    </Container>
  );
}
