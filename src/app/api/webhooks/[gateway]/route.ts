import { NextResponse, type NextRequest } from "next/server";
import { db } from "@/lib/db";
import { webhookEvents } from "@/lib/db/schema";
import { eq } from "drizzle-orm";
import { confirmPayment } from "@/lib/orders/service";
import { gateway } from "@/lib/payments";

/**
 * Payment webhooks: POST /api/webhooks/paystack or /api/webhooks/flutterwave.
 * The signature is checked, duplicates are ignored, and the payment is always
 * re-verified with the gateway API before an order is marked paid.
 */
export async function POST(req: NextRequest, ctx: RouteContext<"/api/webhooks/[gateway]">) {
  const { gateway: id } = await ctx.params;
  if (id !== "paystack" && id !== "flutterwave") return NextResponse.json({ error: "Unknown gateway" }, { status: 404 });

  const raw = await req.text();
  let event;
  try {
    event = await gateway(id).parseWebhook(raw, req.headers);
  } catch (err) {
    console.error("[webhook] configuration", err);
    return NextResponse.json({ error: "Gateway not configured" }, { status: 503 });
  }
  // Acknowledge irrelevant or unauthenticated deliveries without detail.
  if (!event) return NextResponse.json({ received: true });

  const inserted = await db.insert(webhookEvents).values({ id: event.eventId, gateway: id }).onConflictDoNothing().returning();
  if (!inserted.length) return NextResponse.json({ received: true, duplicate: true });

  try {
    await confirmPayment(event.reference, `${id} webhook`);
  } catch (err) {
    console.error("[webhook] confirm", err);
    // Allow the gateway to retry.
    await db.delete(webhookEvents).where(eq(webhookEvents.id, event.eventId));
    return NextResponse.json({ error: "Processing failed" }, { status: 500 });
  }
  return NextResponse.json({ received: true });
}
