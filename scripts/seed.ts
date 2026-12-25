/**
 * Seeds the catalogue with starter plans and domain pricing (NGN, minor units).
 * Safe to re-run: existing rows are left untouched (insert … on conflict do nothing).
 * Usage: npm run db:seed
 */
import { createClient } from "@libsql/client";
import { drizzle } from "drizzle-orm/libsql";
import { products, tlds } from "../src/lib/db/schema";

const url = process.env.DATABASE_URL || "file:./data/app.db";
const db = drizzle(createClient({ url, authToken: process.env.DATABASE_AUTH_TOKEN || undefined }));
const k = (naira: number) => naira * 100;

type Seed = typeof products.$inferInsert;
const plan = (p: Omit<Seed, "id">): Seed => ({ id: p.slug, ...p });

const plans: Seed[] = [
  plan({ slug: "spark", name: "Spark", category: "shared", tagline: "Launch your first site", priceMonthly: k(1500), priceAnnual: k(15000), providerPlanId: "rp-shared-start", sortOrder: 1,
    features: ["1 website", "20 GB NVMe storage", "Free SSL certificate", "5 email accounts", "Daily backups", "Global CDN edge"] }),
  plan({ slug: "velocity", name: "Velocity", category: "shared", tagline: "For growing brands", priceMonthly: k(3000), priceAnnual: k(30000), providerPlanId: "rp-shared-pro", featured: true, sortOrder: 2,
    features: ["Unlimited websites", "100 GB NVMe storage", "Free domain for 1 year", "Unlimited email", "Daily backups + 1-click restore", "Staging environment"] }),
  plan({ slug: "infinity", name: "Infinity", category: "shared", tagline: "Maximum headroom", priceMonthly: k(5500), priceAnnual: k(55000), providerPlanId: "rp-shared-pro", sortOrder: 3,
    features: ["Unlimited websites", "Unlimited NVMe storage", "Free domain for 1 year", "Priority support", "Advanced DDoS shield", "Dedicated IP option"] }),

  plan({ slug: "wp-launch", name: "WP Launch", category: "wordpress", tagline: "WordPress, tuned and ready", priceMonthly: k(2500), priceAnnual: k(25000), providerPlanId: "rp-wp-essential", sortOrder: 1,
    features: ["1 WordPress site", "Managed core updates", "LiteSpeed-class caching", "Free SSL", "Malware scanning", "Daily backups"] }),
  plan({ slug: "wp-pro", name: "WP Pro", category: "wordpress", tagline: "For serious WordPress", priceMonthly: k(5000), priceAnnual: k(50000), providerPlanId: "rp-wp-scale", featured: true, sortOrder: 2,
    features: ["5 WordPress sites", "Staging + one-click push", "Object caching", "WooCommerce ready", "Free domain for 1 year", "Priority support"] }),
  plan({ slug: "wp-agency", name: "WP Agency", category: "wordpress", tagline: "Built for client portfolios", priceMonthly: k(9500), priceAnnual: k(95000), providerPlanId: "rp-wp-scale", sortOrder: 3,
    features: ["25 WordPress sites", "White-label reports", "Bulk plugin updates", "Advanced caching", "Uptime monitoring", "Dedicated onboarding"] }),

  plan({ slug: "business-core", name: "Business Core", category: "business", tagline: "Reliable for teams", priceMonthly: k(8000), priceAnnual: k(80000), providerPlanId: "rp-semi-1", sortOrder: 1,
    features: ["Guaranteed CPU and RAM", "Business email suite", "Free domain for 1 year", "Hourly backups", "99.9% uptime target", "Priority support"] }),
  plan({ slug: "business-plus", name: "Business Plus", category: "business", tagline: "Performance with headroom", priceMonthly: k(15000), priceAnnual: k(150000), providerPlanId: "rp-semi-1", featured: true, sortOrder: 2,
    features: ["2x compute allocation", "Unlimited email", "Dedicated IP", "Web application firewall", "Hourly backups", "Phone support"] }),
  plan({ slug: "cloud-vps", name: "Cloud VPS", category: "vps", tagline: "Root access, your rules", priceMonthly: k(18000), priceAnnual: k(180000), providerPlanId: "rp-vps-2", sortOrder: 1,
    features: ["2 vCPU / 4 GB RAM", "80 GB NVMe", "Full root access", "Choice of OS", "Snapshots", "DDoS protection"] }),
];

const domainSeed: (typeof tlds.$inferInsert)[] = [
  ["com", 18500, 21000, 18500, true],
  ["com.ng", 4500, 4500, 4500, true],
  ["ng", 25000, 25000, 25000, true],
  ["net", 21000, 23500, 21000, true],
  ["org", 19500, 22000, 19500, false],
  ["io", 72000, 76000, 72000, true],
  ["co", 42000, 46000, 42000, false],
  ["dev", 24000, 26000, 24000, false],
  ["ai", 120000, 120000, 120000, true],
  ["store", 6500, 70000, 62000, false],
].map(([tld, reg, renew, transfer, featured], i) => ({
  tld: tld as string,
  registerPrice: k(reg as number),
  renewPrice: k(renew as number),
  transferPrice: k(transfer as number),
  featured: featured as boolean,
  sortOrder: i,
}));

async function main() {
  await db.insert(products).values(plans).onConflictDoNothing();
  await db.insert(tlds).values(domainSeed).onConflictDoNothing();
  console.log(`Seeded ${plans.length} plans and ${domainSeed.length} domain extensions into ${url}`);
}

main().catch((err) => {
  console.error(err);
  process.exit(1);
});
