export type InitializeInput = {
  reference: string;
  amount: number; // minor units
  currency: string;
  email: string;
  name: string;
  phone?: string;
  callbackUrl: string;
  metadata?: Record<string, string>;
};

export type VerifyResult = {
  status: "success" | "failed" | "pending";
  amount: number; // minor units
  currency: string;
  gatewayReference?: string;
};

export type WebhookResult = { eventId: string; reference: string } | null;

export interface PaymentGateway {
  readonly id: "mock" | "paystack" | "flutterwave";
  readonly label: string;
  initialize(input: InitializeInput): Promise<{ authorizationUrl: string; gatewayReference?: string }>;
  verify(reference: string): Promise<VerifyResult>;
  /** Authenticates a webhook delivery. Returns null when the signature is invalid or the event is irrelevant. */
  parseWebhook(rawBody: string, headers: Headers): Promise<WebhookResult>;
}

export class PaymentError extends Error {
  constructor(message: string) {
    super(message);
    this.name = "PaymentError";
  }
}
