import "server-only";
import { timingSafeEqual } from "node:crypto";
import { toMajor, toMinor } from "@/lib/money";
import { jsonRequest } from "./http";
import { PaymentError, type InitializeInput, type PaymentGateway, type VerifyResult } from "./types";

const BASE = "https://api.flutterwave.com/v3";

type Envelope<T> = { status: string; message: string; data: T };

/** Flutterwave Standard (hosted checkout) integration. Flutterwave takes major units. */
export class FlutterwaveGateway implements PaymentGateway {
  readonly id = "flutterwave" as const;
  readonly label = "Flutterwave";

  constructor(
    private readonly secret: string,
    private readonly webhookHash?: string,
  ) {
    if (!secret) throw new PaymentError("FLUTTERWAVE_SECRET_KEY is not set");
  }

  private headers() {
    return { Authorization: `Bearer ${this.secret}`, "Content-Type": "application/json" };
  }

  async initialize(input: InitializeInput) {
    const res = await jsonRequest<Envelope<{ link: string }>>(`${BASE}/payments`, {
      method: "POST",
      headers: this.headers(),
      body: JSON.stringify({
        tx_ref: input.reference,
        amount: toMajor(input.amount, input.currency),
        currency: input.currency,
        redirect_url: input.callbackUrl,
        customer: { email: input.email, name: input.name, phonenumber: input.phone },
        meta: input.metadata,
      }),
    });
    if (res.status !== "success") throw new PaymentError(res.message);
    return { authorizationUrl: res.data.link };
  }

  async verify(reference: string): Promise<VerifyResult> {
    const res = await jsonRequest<Envelope<{ status: string; amount: number; currency: string; id: number }>>(
      `${BASE}/transactions/verify_by_reference?tx_ref=${encodeURIComponent(reference)}`,
      { headers: this.headers() },
    );
    const s = res.data?.status;
    return {
      status: s === "successful" ? "success" : s === "failed" || s === "cancelled" ? "failed" : "pending",
      amount: toMinor(res.data?.amount ?? 0, res.data?.currency ?? "NGN"),
      currency: res.data?.currency ?? "",
      gatewayReference: res.data?.id ? String(res.data.id) : undefined,
    };
  }

  async parseWebhook(rawBody: string, headers: Headers) {
    if (!this.webhookHash) return null;
    const a = Buffer.from(headers.get("verif-hash") ?? "", "utf8");
    const b = Buffer.from(this.webhookHash, "utf8");
    if (a.length !== b.length || !timingSafeEqual(a, b)) return null;
    const event = JSON.parse(rawBody) as { event?: string; data?: { id?: number; tx_ref?: string; status?: string } };
    if (event.event !== "charge.completed" || !event.data?.tx_ref) return null;
    // The webhook only triggers a server-side verify; it is never trusted on its own.
    return { eventId: `flutterwave:${event.data.id ?? event.data.tx_ref}`, reference: event.data.tx_ref };
  }
}
