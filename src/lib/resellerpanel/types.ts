/** Normalised shapes the rest of the app uses, independent of the upstream API format. */

export type ProviderPlan = {
  id: string;
  name: string;
  kind: "shared" | "semi-dedicated" | "vps" | "dedicated" | "other";
  /** Wholesale price per year in the provider's currency, major units. */
  annualPrice: number | null;
  monthlyPrice: number | null;
  currency: string;
  features: Record<string, string>;
};

export type ProviderTld = {
  tld: string;
  registerPrice: number;
  renewPrice: number | null;
  transferPrice: number | null;
  currency: string;
};

export type Availability = { domain: string; tld: string; available: boolean };

export type Contact = {
  name: string;
  email: string;
  phone: string;
  company?: string | null;
  address: string;
  city: string;
  state: string;
  postalCode?: string | null;
  country: string; // ISO 3166-1 alpha-2
};

export type ProvisionResult = { ok: true; reference: string } | { ok: false; error: string; retryable: boolean };

export interface HostingProvider {
  readonly mode: "mock" | "live";
  listPlans(): Promise<ProviderPlan[]>;
  listTlds(): Promise<ProviderTld[]>;
  checkAvailability(sld: string, tlds: string[]): Promise<Availability[]>;
  registerDomain(input: { domain: string; years: number; contact: Contact; orderRef: string }): Promise<ProvisionResult>;
  transferDomain(input: { domain: string; authCode: string; contact: Contact; orderRef: string }): Promise<ProvisionResult>;
  orderHosting(input: {
    planId: string;
    domain: string;
    months: number;
    contact: Contact;
    orderRef: string;
  }): Promise<ProvisionResult>;
}

export class ProviderError extends Error {
  constructor(
    message: string,
    readonly code: string = "provider_error",
    readonly retryable = false,
  ) {
    super(message);
    this.name = "ProviderError";
  }
}
