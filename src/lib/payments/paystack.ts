import "server-only";
import { createHmac, timingSafeEqual } from "node:crypto";
import { jsonRequest } from "./http";
import { PaymentError, type InitializeInput, type PaymentGateway, type VerifyResult } from "./types";

const BASE = "https://api.paystack.co";

type Envelope<T> = { status: boolean; message: string; data: T };

/** Paystack Standard (redirect) integration. Amounts are already in minor units (kobo). */
export class PaystackGateway implements PaymentGateway {
  readonly id = "paystack" as const;
  readonly label = "Paystack";

  constructor(private readonly secret: string) {
    if (!secret) throw new PaymentError("PAYSTACK_SECRET_KEY is not set");
  }

  private headers() {
    return { Authorization: `Bearer ${this.secret}`, "Content-Type": "application/json" };
  }

  async initialize(input: InitializeInput) {
    const res = await jsonRequest<Envelope<{ authorization_url: string; reference: string }>>(`${BASE}/transaction/initialize`, {
      method: "POST",
      headers: this.headers(),
      body: JSON.stringify({
        email: input.email,
        amount: input.amount,
        currency: input.currency,
        reference: input.reference,
        callback_url: input.callbackUrl,
        metadata: { ...input.metadata, customer_name: input.name },
      }),
    });
    if (!res.status) throw new PaymentError(res.message);
    return { authorizationUrl: res.data.authorization_url, gatewayReference: res.data.reference };
  }

  async verify(reference: string): Promise<VerifyResult> {
    const res = await jsonRequest<Envelope<{ status: string; amount: number; currency: string; id: number }>>(
      `${BASE}/transaction/verify/${encodeURIComponent(reference)}`,
      { headers: this.headers() },
    );
    const s = res.data.status;
    return {
      status: s === "success" ? "success" : s === "failed" || s === "abandoned" || s === "reversed" ? "failed" : "pending",
      amount: res.data.amount,
      currency: res.data.currency,
      gatewayReference: String(res.data.id),
    };
  }

  async parseWebhook(rawBody: string, headers: Headers) {
    const signature = headers.get("x-paystack-signature") ?? "";
    const expected = createHmac("sha512", this.secret).update(rawBody).digest("hex");
    const a = Buffer.from(signature, "utf8");
    const b = Buffer.from(expected, "utf8");
    if (a.length !== b.length || !timingSafeEqual(a, b)) return null;
    const event = JSON.parse(rawBody) as { event: string; data?: { id?: number; reference?: string } };
    if (event.event !== "charge.success" || !event.data?.reference) return null;
    return { eventId: `paystack:${event.data.id ?? event.data.reference}`, reference: event.data.reference };
  }
}
