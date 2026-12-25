import "server-only";
import { and, asc, eq, inArray } from "drizzle-orm";
import { db } from "@/lib/db";
import { orderEvents, orderItems, orders, type Order, type OrderItem } from "@/lib/db/schema";
import { env } from "@/lib/env";
import { gateway } from "@/lib/payments";
import { priceCart } from "@/lib/pricing";
import { provider, type Contact } from "@/lib/resellerpanel";
import { splitDomain } from "@/lib/domains";
import { newId, orderReference } from "@/lib/utils";
import type { CartItemInput, CustomerInput } from "@/lib/cart-schema";

export class CheckoutError extends Error {
  constructor(
    message: string,
    readonly lineErrors: { index: number; error: string }[] = [],
  ) {
    super(message);
    this.name = "CheckoutError";
  }
}

export async function logEvent(orderId: string, kind: string, message: string) {
  await db.insert(orderEvents).values({ id: newId(), orderId, kind, message });
}

/**
 * Creates a pending order from a cart and starts a payment.
 * Prices come from the database; domain availability is re-checked upstream.
 */
export async function createOrder(items: CartItemInput[], customer: CustomerInput) {
  const quote = await priceCart(items, { strict: true });
  if (!quote.valid) {
    throw new CheckoutError(
      "Some items in your cart need attention.",
      quote.lines.filter((l) => l.error).map((l) => ({ index: l.index, error: l.error! })),
    );
  }

  // Re-check availability for registrations at the moment of purchase.
  const registrations = quote.lines.filter((l) => l.type === "domain_register");
  if (registrations.length) {
    const p = provider();
    const unavailable: { index: number; error: string }[] = [];
    await Promise.all(
      registrations.map(async (line) => {
        const parts = splitDomain(line.domain, [line.domain.split(".").slice(1).join(".")]);
        if (!parts) return;
        try {
          const [result] = await p.checkAvailability(parts.sld, [parts.tld]);
          if (!result?.available) unavailable.push({ index: line.index, error: `${line.domain} was just registered by someone else.` });
        } catch {
          unavailable.push({ index: line.index, error: `We couldn't confirm ${line.domain} is available. Please try again.` });
        }
      }),
    );
    if (unavailable.length) throw new CheckoutError("A domain in your cart is no longer available.", unavailable);
  }

  if (quote.total <= 0) throw new CheckoutError("Your order total must be greater than zero.");

  const orderId = newId();
  const reference = orderReference();
  const gw = gateway();

  await db.transaction(async (tx) => {
    await tx.insert(orders).values({
      id: orderId,
      reference,
      status: "pending_payment",
      currency: quote.currency,
      subtotal: quote.subtotal,
      total: quote.total,
      gateway: gw.id,
      customerName: customer.name,
      customerEmail: customer.email,
      customerPhone: customer.phone,
      customerCompany: customer.company || null,
      addressLine: customer.address,
      city: customer.city,
      state: customer.state,
      postalCode: customer.postalCode || null,
      country: customer.country,
    });
    await tx.insert(orderItems).values(
      quote.lines.map((l) => ({
        id: newId(),
        orderId,
        type: l.type,
        productId: l.productId,
        label: l.label,
        domain: l.domain,
        termMonths: l.termMonths,
        amount: l.amount,
        providerPlanId: l.providerPlanId,
        authCode: l.authCode,
      })),
    );
    await tx.insert(orderEvents).values({ id: newId(), orderId, kind: "created", message: `Order created via ${gw.label}` });
  });

  try {
    const init = await gw.initialize({
      reference,
      amount: quote.total,
      currency: quote.currency,
      email: customer.email,
      name: customer.name,
      phone: customer.phone,
      callbackUrl: `${env.NEXT_PUBLIC_SITE_URL.replace(/\/$/, "")}/checkout/complete?reference=${encodeURIComponent(reference)}`,
      metadata: { order_id: orderId, order_reference: reference },
    });
    if (init.gatewayReference) await db.update(orders).set({ gatewayReference: init.gatewayReference }).where(eq(orders.id, orderId));
    return { reference, authorizationUrl: init.authorizationUrl };
  } catch (err) {
    await logEvent(orderId, "payment_error", `Payment could not be started: ${(err as Error).message}`);
    throw new CheckoutError("We couldn't start the payment. Please try again in a moment.");
  }
}

export async function getOrderByReference(reference: string) {
  const [order] = await db.select().from(orders).where(eq(orders.reference, reference)).limit(1);
  if (!order) return null;
  const items = await db.select().from(orderItems).where(eq(orderItems.orderId, order.id)).orderBy(asc(orderItems.createdAt));
  return { order, items };
}

/**
 * Verifies a payment with the gateway and, if it succeeded for the exact amount
 * and currency, marks the order paid and provisions it. Safe to call repeatedly
 * (callback page, webhook, admin) — only the first successful call provisions.
 */
export async function confirmPayment(reference: string, source: string) {
  const found = await getOrderByReference(reference);
  if (!found) return { status: "not_found" as const };
  const { order } = found;
  if (order.status !== "pending_payment") return { status: "already_processed" as const, order };

  const result = await gateway(order.gateway).verify(reference);
  if (result.status === "pending") return { status: "pending" as const, order };
  if (result.status === "failed") {
    await logEvent(order.id, "payment_failed", `Gateway reported a failed payment (${source})`);
    return { status: "failed" as const, order };
  }
  if (result.amount !== order.total || result.currency.toUpperCase() !== order.currency.toUpperCase()) {
    await db.update(orders).set({ status: "needs_attention", updatedAt: new Date() }).where(eq(orders.id, order.id));
    await logEvent(
      order.id,
      "payment_mismatch",
      `Paid ${result.amount} ${result.currency} but order total is ${order.total} ${order.currency}. Review before provisioning.`,
    );
    return { status: "mismatch" as const, order };
  }

  const claimed = await db
    .update(orders)
    .set({ status: "paid", paidAt: new Date(), gatewayReference: result.gatewayReference ?? order.gatewayReference, updatedAt: new Date() })
    .where(and(eq(orders.id, order.id), eq(orders.status, "pending_payment")))
    .returning({ id: orders.id });
  if (!claimed.length) return { status: "already_processed" as const, order };

  await logEvent(order.id, "paid", `Payment confirmed (${source})`);
  await provisionOrder(order.id);
  return { status: "paid" as const, order };
}

function contactFor(order: Order): Contact {
  return {
    name: order.customerName,
    email: order.customerEmail,
    phone: order.customerPhone,
    company: order.customerCompany,
    address: order.addressLine,
    city: order.city,
    state: order.state,
    postalCode: order.postalCode,
    country: order.country,
  };
}

const ITEM_ORDER: Record<OrderItem["type"], number> = { domain_register: 0, domain_transfer: 1, hosting: 2 };

/** Places upstream orders for every unprovisioned item. Domains go first so hosting can attach to them. */
export async function provisionOrder(orderId: string) {
  const claimed = await db
    .update(orders)
    .set({ status: "provisioning", updatedAt: new Date() })
    .where(and(eq(orders.id, orderId), inArray(orders.status, ["paid", "needs_attention"])))
    .returning();
  const order = claimed[0];
  if (!order) return { ok: false, reason: "Order is not in a provisionable state" };

  const items = (await db.select().from(orderItems).where(eq(orderItems.orderId, orderId)))
    .filter((i) => i.status !== "provisioned")
    .sort((a, b) => ITEM_ORDER[a.type] - ITEM_ORDER[b.type]);

  let p: ReturnType<typeof provider>;
  try {
    p = provider();
  } catch (err) {
    await db.update(orders).set({ status: "needs_attention", updatedAt: new Date() }).where(eq(orders.id, orderId));
    await logEvent(orderId, "provision_error", (err as Error).message);
    return { ok: false, reason: (err as Error).message };
  }

  const contact = contactFor(order);
  let failures = 0;
  for (const item of items) {
    let result;
    try {
      if (item.type === "domain_register") {
        result = await p.registerDomain({ domain: item.domain, years: item.termMonths / 12, contact, orderRef: order.reference });
      } else if (item.type === "domain_transfer") {
        result = await p.transferDomain({ domain: item.domain, authCode: item.authCode ?? "", contact, orderRef: order.reference });
      } else {
        result = await p.orderHosting({
          planId: item.providerPlanId ?? "",
          domain: item.domain,
          months: item.termMonths,
          contact,
          orderRef: order.reference,
        });
      }
    } catch (err) {
      result = { ok: false as const, error: (err as Error).message, retryable: true };
    }

    if (result.ok) {
      await db
        .update(orderItems)
        .set({ status: "provisioned", providerReference: result.reference, lastError: null, updatedAt: new Date() })
        .where(eq(orderItems.id, item.id));
      await logEvent(orderId, "provisioned", `${item.label} for ${item.domain} placed with ResellersPanel (${result.reference})`);
    } else {
      failures++;
      await db.update(orderItems).set({ status: "failed", lastError: result.error, updatedAt: new Date() }).where(eq(orderItems.id, item.id));
      await logEvent(orderId, "provision_failed", `${item.label} for ${item.domain}: ${result.error}`);
    }
  }

  const status = failures ? "needs_attention" : "completed";
  await db.update(orders).set({ status, updatedAt: new Date() }).where(eq(orders.id, orderId));
  if (!failures) await logEvent(orderId, "completed", "All items provisioned");
  return { ok: failures === 0 };
}
