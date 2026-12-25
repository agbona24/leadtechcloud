import type { Availability, HostingProvider, ProviderPlan, ProviderTld, ProvisionResult } from "./types";

/**
 * Deterministic in-memory stand-in for ResellersPanel, so the storefront can be
 * developed and demoed without credentials. Availability is stable per name.
 */
const PLANS: ProviderPlan[] = [
  { id: "rp-shared-start", name: "Shared Starter", kind: "shared", annualPrice: 23.4, monthlyPrice: 2.4, currency: "USD", features: { storage: "20 GB", websites: "1" } },
  { id: "rp-shared-pro", name: "Shared Pro", kind: "shared", annualPrice: 47.4, monthlyPrice: 4.6, currency: "USD", features: { storage: "Unlimited", websites: "Unlimited" } },
  { id: "rp-wp-essential", name: "WordPress Essential", kind: "shared", annualPrice: 35.4, monthlyPrice: 3.5, currency: "USD", features: { storage: "40 GB", websites: "3" } },
  { id: "rp-wp-scale", name: "WordPress Scale", kind: "shared", annualPrice: 71.4, monthlyPrice: 6.9, currency: "USD", features: { storage: "Unlimited", websites: "Unlimited" } },
  { id: "rp-semi-1", name: "Semi-dedicated 1", kind: "semi-dedicated", annualPrice: 150, monthlyPrice: 14, currency: "USD", features: { storage: "Unlimited", cpu: "Dedicated quota" } },
  { id: "rp-vps-2", name: "VPS 2", kind: "vps", annualPrice: 180, monthlyPrice: 16, currency: "USD", features: { cpu: "2 vCPU", ram: "4 GB" } },
];

const TLDS: ProviderTld[] = [
  { tld: "com", registerPrice: 12.99, renewPrice: 14.99, transferPrice: 12.99, currency: "USD" },
  { tld: "net", registerPrice: 14.49, renewPrice: 16.49, transferPrice: 14.49, currency: "USD" },
  { tld: "org", registerPrice: 11.99, renewPrice: 14.99, transferPrice: 11.99, currency: "USD" },
  { tld: "ng", registerPrice: 18, renewPrice: 18, transferPrice: 18, currency: "USD" },
  { tld: "com.ng", registerPrice: 5, renewPrice: 5, transferPrice: 5, currency: "USD" },
  { tld: "io", registerPrice: 45, renewPrice: 49, transferPrice: 45, currency: "USD" },
  { tld: "co", registerPrice: 26, renewPrice: 29, transferPrice: 26, currency: "USD" },
  { tld: "dev", registerPrice: 15, renewPrice: 17, transferPrice: 15, currency: "USD" },
  { tld: "ai", registerPrice: 80, renewPrice: 80, transferPrice: 80, currency: "USD" },
  { tld: "store", registerPrice: 4, renewPrice: 45, transferPrice: 40, currency: "USD" },
];

const TAKEN = new Set(["google", "facebook", "amazon", "apple", "microsoft", "example", "test", "hosting", "cloud", "web"]);

function hash(s: string) {
  let h = 2166136261;
  for (let i = 0; i < s.length; i++) h = Math.imul(h ^ s.charCodeAt(i), 16777619);
  return h >>> 0;
}

const delay = (ms: number) => new Promise((r) => setTimeout(r, ms));
const ok = (prefix: string): ProvisionResult => ({ ok: true, reference: `${prefix}-${Date.now().toString(36).toUpperCase()}` });

export class MockProvider implements HostingProvider {
  readonly mode = "mock" as const;

  async listPlans() {
    return PLANS;
  }

  async listTlds() {
    return TLDS;
  }

  async checkAvailability(sld: string, tlds: string[]): Promise<Availability[]> {
    await delay(350);
    return tlds.map((tld) => {
      const taken = TAKEN.has(sld) || sld.length <= 3 || hash(`${sld}.${tld}`) % 5 === 0;
      return { domain: `${sld}.${tld}`, tld, available: !taken };
    });
  }

  async registerDomain({ domain }: { domain: string }) {
    await delay(200);
    if (domain.startsWith("fail-")) return { ok: false as const, error: "Mock registry rejected the domain", retryable: true };
    return ok("MOCK-DOM");
  }

  async transferDomain({ authCode }: { authCode: string }) {
    await delay(200);
    if (authCode.length < 4) return { ok: false as const, error: "Invalid transfer authorisation code", retryable: false };
    return ok("MOCK-TRF");
  }

  async orderHosting() {
    await delay(250);
    return ok("MOCK-HST");
  }
}
