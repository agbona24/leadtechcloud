import "server-only";
import { env } from "@/lib/env";
import {
  ProviderError,
  type Availability,
  type Contact,
  type HostingProvider,
  type ProviderPlan,
  type ProviderTld,
  type ProvisionResult,
} from "./types";

/**
 * ResellersPanel API client.
 *
 * The API is a single HTTPS endpoint that takes `auth_username`, `auth_password`,
 * `section` and `command` plus command parameters, and answers in the format set by
 * `return_type`. Every upstream command used by the store is listed in COMMANDS
 * below so it can be checked against the ResellersPanel API PDF (Reseller CP →
 * API settings → Documentation) in one place. Response parsing is tolerant of the
 * documented variants and is isolated in the `parse*` helpers.
 */
export const COMMANDS = {
  domainCheck: { section: "domains", command: "check" },
  domainPrices: { section: "products", command: "get_registerdomains" },
  hostingPlans: { section: "products", command: "get_plans" },
  createCustomer: { section: "customers", command: "add" },
  registerDomain: { section: "order", command: "register_domain" },
  transferDomain: { section: "order", command: "transfer_domain" },
  orderHosting: { section: "order", command: "hosting" },
} as const;

type Command = (typeof COMMANDS)[keyof typeof COMMANDS];
type Params = Record<string, string | number | boolean | undefined | null | string[]>;

const RETRYABLE_STATUS = new Set([408, 425, 429, 500, 502, 503, 504]);

export class ResellersPanelClient implements HostingProvider {
  readonly mode = "live" as const;
  private readonly url: string;
  private readonly username: string;
  private readonly password: string;

  constructor() {
    if (!env.RESELLERPANEL_USERNAME || !env.RESELLERPANEL_PASSWORD) {
      throw new ProviderError(
        "RESELLERPANEL_USERNAME and RESELLERPANEL_PASSWORD must be set when RESELLERPANEL_MODE=live",
        "config",
      );
    }
    this.url = env.RESELLERPANEL_API_URL;
    this.username = env.RESELLERPANEL_USERNAME;
    this.password = env.RESELLERPANEL_PASSWORD;
  }

  /** Low-level call. Reads retry on transient failures; writes are never retried automatically. */
  private async call<T = unknown>(cmd: Command, params: Params = {}, { write = false } = {}): Promise<T> {
    const body = new URLSearchParams();
    body.set("auth_username", this.username);
    body.set("auth_password", this.password);
    body.set("section", cmd.section);
    body.set("command", cmd.command);
    body.set("return_type", "json");
    for (const [key, value] of Object.entries(params)) {
      if (value === undefined || value === null) continue;
      if (Array.isArray(value)) value.forEach((v, i) => body.set(`${key}[${i}]`, v));
      else body.set(key, String(value));
    }

    const attempts = write ? 1 : 3;
    let lastError: unknown;
    for (let attempt = 1; attempt <= attempts; attempt++) {
      const controller = new AbortController();
      const timer = setTimeout(() => controller.abort(), env.RESELLERPANEL_TIMEOUT_MS);
      try {
        const res = await fetch(this.url, {
          method: "POST",
          headers: { "Content-Type": "application/x-www-form-urlencoded", Accept: "application/json" },
          body,
          signal: controller.signal,
          cache: "no-store",
        });
        if (!res.ok) {
          const retryable = RETRYABLE_STATUS.has(res.status);
          throw new ProviderError(`ResellersPanel HTTP ${res.status}`, "http", retryable);
        }
        const text = await res.text();
        let data: unknown;
        try {
          data = JSON.parse(text);
        } catch {
          throw new ProviderError("ResellersPanel returned a non-JSON response", "bad_response");
        }
        return unwrap<T>(data, cmd);
      } catch (err) {
        lastError =
          err instanceof ProviderError
            ? err
            : new ProviderError(
                (err as Error).name === "AbortError" ? "ResellersPanel request timed out" : "Could not reach ResellersPanel",
                "network",
                true,
              );
        const retryable = (lastError as ProviderError).retryable;
        if (!retryable || attempt === attempts) break;
        await new Promise((r) => setTimeout(r, 300 * 2 ** (attempt - 1)));
      } finally {
        clearTimeout(timer);
      }
    }
    throw lastError;
  }

  async listPlans(): Promise<ProviderPlan[]> {
    const data = await this.call<Record<string, unknown> | unknown[]>(COMMANDS.hostingPlans);
    return parsePlans(data);
  }

  async listTlds(): Promise<ProviderTld[]> {
    const data = await this.call<Record<string, unknown>>(COMMANDS.domainPrices);
    return parseTlds(data);
  }

  async checkAvailability(sld: string, tlds: string[]): Promise<Availability[]> {
    const data = await this.call<Record<string, unknown>>(COMMANDS.domainCheck, { name: sld, tld: tlds });
    const result = (isObject(data) && isObject(data.result) ? data.result : data) as Record<string, unknown>;
    return tlds.map((tld) => {
      const raw = result[tld] ?? result[`.${tld}`];
      // Upstream convention: 1 = registered, 0 = available. Missing = not offered.
      const value = isObject(raw) ? (raw.status ?? raw.registered ?? raw.result) : raw;
      const registered = value === undefined ? true : Number(value) === 1 || value === true || value === "registered";
      return { domain: `${sld}.${tld}`, tld, available: !registered };
    });
  }

  async registerDomain(input: { domain: string; years: number; contact: Contact; orderRef: string }) {
    return this.provision(COMMANDS.registerDomain, {
      domain: input.domain,
      period: input.years,
      external_ref: input.orderRef,
      ...contactParams(input.contact),
    });
  }

  async transferDomain(input: { domain: string; authCode: string; contact: Contact; orderRef: string }) {
    return this.provision(COMMANDS.transferDomain, {
      domain: input.domain,
      epp_code: input.authCode,
      external_ref: input.orderRef,
      ...contactParams(input.contact),
    });
  }

  async orderHosting(input: { planId: string; domain: string; months: number; contact: Contact; orderRef: string }) {
    return this.provision(COMMANDS.orderHosting, {
      plan: input.planId,
      domain: input.domain,
      period: input.months,
      external_ref: input.orderRef,
      ...contactParams(input.contact),
    });
  }

  private async provision(cmd: Command, params: Params): Promise<ProvisionResult> {
    try {
      const data = await this.call<Record<string, unknown>>(cmd, params, { write: true });
      const ref = pick(data, ["order_id", "id", "order", "reference"]);
      return { ok: true, reference: ref ? String(ref) : "accepted" };
    } catch (err) {
      const e = err instanceof ProviderError ? err : new ProviderError(String(err));
      return { ok: false, error: e.message, retryable: e.retryable };
    }
  }
}

// ── parsing helpers ────────────────────────────────────────────────────────

function isObject(v: unknown): v is Record<string, unknown> {
  return typeof v === "object" && v !== null && !Array.isArray(v);
}

function pick(obj: unknown, keys: string[]): unknown {
  if (!isObject(obj)) return undefined;
  for (const k of keys) if (obj[k] !== undefined && obj[k] !== null && obj[k] !== "") return obj[k];
  return undefined;
}

function num(v: unknown): number | null {
  const n = typeof v === "string" ? Number.parseFloat(v) : typeof v === "number" ? v : NaN;
  return Number.isFinite(n) ? n : null;
}

/** Normalises the envelope: some responses wrap the payload under index "1" or "result"; errors carry error fields. */
function unwrap<T>(data: unknown, cmd: Command): T {
  if (isObject(data)) {
    const error = pick(data, ["error", "error_msg", "error_message", "errors"]);
    const status = pick(data, ["status", "success"]);
    if (error || status === "error" || status === false || status === 0) {
      const message = typeof error === "string" ? error : Array.isArray(error) ? error.join("; ") : JSON.stringify(error ?? data);
      throw new ProviderError(`ResellersPanel ${cmd.section}/${cmd.command}: ${message}`, "api_error");
    }
    if (isObject(data["1"]) && Object.keys(data).length <= 2) return data["1"] as T;
  }
  return data as T;
}

function parsePlans(data: unknown): ProviderPlan[] {
  const list = Array.isArray(data) ? data : isObject(data) ? Object.entries(data).map(([id, v]) => ({ id, ...(isObject(v) ? v : {}) })) : [];
  return list.filter(isObject).map((p) => {
    const id = String(pick(p, ["id", "plan_id", "plan", "name"]) ?? "");
    const name = String(pick(p, ["name", "title", "plan"]) ?? id);
    const type = String(pick(p, ["type", "kind", "category"]) ?? "").toLowerCase();
    const features: Record<string, string> = {};
    for (const [k, v] of Object.entries(isObject(p.features) ? p.features : {})) features[k] = String(v);
    return {
      id,
      name,
      kind: type.includes("semi") ? "semi-dedicated" : type.includes("vps") ? "vps" : type.includes("dedicated") ? "dedicated" : type ? "shared" : "other",
      annualPrice: num(pick(p, ["price_annual", "annual_price", "price_12", "year_price"])),
      monthlyPrice: num(pick(p, ["price_monthly", "monthly_price", "price_1", "month_price"])),
      currency: String(pick(p, ["currency"]) ?? "USD"),
      features,
    } satisfies ProviderPlan;
  });
}

function parseTlds(data: unknown): ProviderTld[] {
  const entries = isObject(data) ? Object.entries(isObject(data.result) ? data.result : data) : [];
  return entries
    .filter(([, v]) => isObject(v) || typeof v === "number" || typeof v === "string")
    .map(([key, v]) => {
      const o = isObject(v) ? v : { price: v };
      const tld = String(pick(o, ["tld", "extension"]) ?? key).replace(/^\./, "").toLowerCase();
      const price12 = isObject(o.prices) ? pick(o.prices, ["12", "1"]) : undefined;
      const promo = isObject(o.promotion) ? pick(o.promotion, ["price", "12"]) : undefined;
      return {
        tld,
        registerPrice: num(promo) ?? num(price12) ?? num(pick(o, ["register", "register_price", "price"])) ?? 0,
        renewPrice: num(pick(o, ["renew", "renew_price", "renewal"])),
        transferPrice: num(pick(o, ["transfer", "transfer_price"])),
        currency: String(pick(o, ["currency"]) ?? "USD"),
      };
    })
    .filter((t) => t.registerPrice > 0 && /^[a-z0-9.-]+$/.test(t.tld));
}

function contactParams(c: Contact): Params {
  const [first, ...rest] = c.name.trim().split(/\s+/);
  return {
    first_name: first,
    last_name: rest.join(" ") || first,
    email: c.email,
    phone: c.phone,
    company: c.company ?? undefined,
    address: c.address,
    city: c.city,
    state: c.state,
    zip: c.postalCode ?? undefined,
    country: c.country,
  };
}
