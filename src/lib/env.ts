import "server-only";
import { z } from "zod";

/**
 * Server-side environment, parsed once and validated.
 * Secrets are only ever read here — never import this from client code.
 */
const schema = z.object({
  NODE_ENV: z.enum(["development", "production", "test"]).default("development"),
  NEXT_PUBLIC_SITE_URL: z.string().url().default("http://localhost:3000"),
  STORE_CURRENCY: z.string().length(3).default("NGN"),

  DATABASE_URL: z.string().default("file:./data/app.db"),
  DATABASE_AUTH_TOKEN: z.string().optional(),

  RESELLERPANEL_MODE: z.enum(["mock", "live"]).default("mock"),
  RESELLERPANEL_API_URL: z.string().url().default("https://api.duoservers.com/"),
  RESELLERPANEL_USERNAME: z.string().optional(),
  RESELLERPANEL_PASSWORD: z.string().optional(),
  RESELLERPANEL_TIMEOUT_MS: z.coerce.number().int().positive().default(15000),

  PAYMENT_GATEWAY: z.enum(["mock", "paystack", "flutterwave"]).default("mock"),
  PAYSTACK_SECRET_KEY: z.string().optional(),
  FLUTTERWAVE_SECRET_KEY: z.string().optional(),
  FLUTTERWAVE_WEBHOOK_HASH: z.string().optional(),

  DEMO_MODE: z
    .string()
    .optional()
    .transform((v) => v === "true" || v === "1"),

  ADMIN_EMAIL: z.string().email().optional(),
  ADMIN_PASSWORD_HASH: z.string().optional(),
  ADMIN_SESSION_SECRET: z.string().optional(),
});

const blank = (v: string | undefined) => (v === undefined || v.trim() === "" ? undefined : v);

function load() {
  const raw: Record<string, string | undefined> = {};
  for (const key of Object.keys(schema.shape)) raw[key] = blank(process.env[key]);
  const parsed = schema.safeParse(raw);
  if (!parsed.success) {
    const issues = parsed.error.issues.map((i) => `  • ${i.path.join(".")}: ${i.message}`).join("\n");
    throw new Error(`Invalid environment configuration:\n${issues}`);
  }
  return parsed.data;
}

export const env = load();
export const isProduction = env.NODE_ENV === "production";

/** Mock integrations are allowed in development, or in production only with DEMO_MODE=true. */
export const mockAllowed = !isProduction || env.DEMO_MODE;
