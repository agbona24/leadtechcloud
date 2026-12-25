import { NextResponse, type NextRequest } from "next/server";
import { checkoutSchema } from "@/lib/cart-schema";
import { jsonError } from "@/lib/http";
import { CheckoutError, createOrder } from "@/lib/orders/service";
import { clientIp, rateLimit } from "@/lib/rate-limit";

export async function POST(req: NextRequest) {
  const limited = rateLimit(`checkout:${clientIp(req.headers)}`, 10, 10 * 60_000);
  if (!limited.ok) return jsonError("Too many checkout attempts. Please try again in a few minutes.", 429);

  const body = await req.json().catch(() => null);
  const parsed = checkoutSchema.safeParse(body);
  if (!parsed.success) {
    const fieldErrors: Record<string, string> = {};
    for (const issue of parsed.error.issues) {
      const [scope, field] = issue.path;
      if (scope === "customer" && typeof field === "string" && !fieldErrors[field]) fieldErrors[field] = issue.message;
    }
    return jsonError("Please check the highlighted fields.", 422, { fieldErrors });
  }

  try {
    const { reference, authorizationUrl } = await createOrder(parsed.data.items, parsed.data.customer);
    return NextResponse.json({ reference, authorizationUrl });
  } catch (err) {
    if (err instanceof CheckoutError) return jsonError(err.message, 409, { lineErrors: err.lineErrors });
    console.error("[checkout]", err);
    return jsonError("Something went wrong while placing your order. You have not been charged.", 500);
  }
}
