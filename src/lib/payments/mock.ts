import "server-only";
import { createHmac } from "node:crypto";
import { env } from "@/lib/env";
import type { InitializeInput, PaymentGateway, VerifyResult } from "./types";

/**
 * Demo gateway. Redirects to an on-site page that simulates the hosted checkout.
 * The approval is a signed token bound to the reference + amount, so the page
 * can't be used to mark arbitrary orders paid.
 */
const store = globalThis as unknown as { __mockApprovals?: Map<string, VerifyResult> };
const approvals = (store.__mockApprovals ??= new Map<string, VerifyResult>());

function key() {
  return env.ADMIN_SESSION_SECRET ?? "mock-gateway-dev-key";
}

export function mockApprovalToken(reference: string, amount: number) {
  return createHmac("sha256", key()).update(`${reference}:${amount}`).digest("hex").slice(0, 32);
}

export function recordMockPayment(reference: string, result: VerifyResult) {
  approvals.set(reference, result);
}

export class MockGateway implements PaymentGateway {
  readonly id = "mock" as const;
  readonly label = "Demo payment";

  async initialize(input: InitializeInput) {
    const params = new URLSearchParams({
      reference: input.reference,
      token: mockApprovalToken(input.reference, input.amount),
    });
    return { authorizationUrl: `${env.NEXT_PUBLIC_SITE_URL.replace(/\/$/, "")}/checkout/demo-pay?${params}` };
  }

  async verify(reference: string): Promise<VerifyResult> {
    return approvals.get(reference) ?? { status: "pending", amount: 0, currency: "" };
  }

  async parseWebhook() {
    return null;
  }
}
