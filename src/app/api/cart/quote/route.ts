import { NextResponse, type NextRequest } from "next/server";
import { cartSchema } from "@/lib/cart-schema";
import { jsonError } from "@/lib/http";
import { priceCart } from "@/lib/pricing";

export async function POST(req: NextRequest) {
  const body = await req.json().catch(() => null);
  const parsed = cartSchema.safeParse(body?.items);
  if (!parsed.success) return jsonError("Your cart could not be read.", 400);
  const quote = await priceCart(parsed.data);
  // Never echo transfer codes back to the browser.
  const lines = quote.lines.map((l) => ({
    index: l.index,
    type: l.type,
    label: l.label,
    detail: l.detail,
    domain: l.domain,
    termMonths: l.termMonths,
    amount: l.amount,
    error: l.error,
  }));
  return NextResponse.json({ ...quote, lines });
}
