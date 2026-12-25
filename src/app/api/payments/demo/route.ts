import { timingSafeEqual } from "node:crypto";
import { NextResponse, type NextRequest } from "next/server";
import { env, mockAllowed } from "@/lib/env";
import { getOrderByReference } from "@/lib/orders/service";
import { mockApprovalToken, recordMockPayment } from "@/lib/payments/mock";

/** Settles a demo-gateway payment (PAYMENT_GATEWAY=mock only), then returns to the normal callback page. */
export async function POST(req: NextRequest) {
  if (!mockAllowed || env.PAYMENT_GATEWAY !== "mock") return NextResponse.json({ error: "Not found" }, { status: 404 });
  const form = await req.formData();
  const reference = String(form.get("reference") ?? "");
  const token = String(form.get("token") ?? "");
  const outcome = form.get("outcome") === "approve" ? "success" : "failed";

  const found = await getOrderByReference(reference);
  if (!found || found.order.gateway !== "mock") return NextResponse.json({ error: "Order not found" }, { status: 404 });
  const expected = Buffer.from(mockApprovalToken(reference, found.order.total));
  const given = Buffer.from(token);
  if (expected.length !== given.length || !timingSafeEqual(expected, given)) return NextResponse.json({ error: "Invalid token" }, { status: 403 });

  recordMockPayment(reference, { status: outcome, amount: found.order.total, currency: found.order.currency, gatewayReference: `DEMO-${Date.now()}` });
  return NextResponse.redirect(new URL(`/checkout/complete?reference=${encodeURIComponent(reference)}`, env.NEXT_PUBLIC_SITE_URL), 303);
}
