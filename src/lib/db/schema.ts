import { sql } from "drizzle-orm";
import { index, integer, sqliteTable, text } from "drizzle-orm/sqlite-core";

const timestamps = {
  createdAt: integer("created_at", { mode: "timestamp_ms" })
    .notNull()
    .default(sql`(unixepoch() * 1000)`),
  updatedAt: integer("updated_at", { mode: "timestamp_ms" })
    .notNull()
    .default(sql`(unixepoch() * 1000)`),
};

export const PRODUCT_CATEGORIES = ["shared", "wordpress", "business", "vps"] as const;
export type ProductCategory = (typeof PRODUCT_CATEGORIES)[number];

/** Hosting plans sold on the storefront. Retail prices are managed here, not upstream. */
export const products = sqliteTable(
  "products",
  {
    id: text("id").primaryKey(),
    slug: text("slug").notNull().unique(),
    name: text("name").notNull(),
    category: text("category", { enum: PRODUCT_CATEGORIES }).notNull(),
    tagline: text("tagline").notNull().default(""),
    features: text("features", { mode: "json" }).$type<string[]>().notNull().default(sql`'[]'`),
    /** Retail price for a 1-month term, minor units. 0 = monthly billing not offered. */
    priceMonthly: integer("price_monthly").notNull().default(0),
    /** Retail price per year for annual terms, minor units. */
    priceAnnual: integer("price_annual").notNull(),
    setupFee: integer("setup_fee").notNull().default(0),
    /** Wholesale cost per year as last synced from ResellersPanel (informational). */
    costAnnual: integer("cost_annual"),
    /** The plan identifier on ResellersPanel used when placing orders. */
    providerPlanId: text("provider_plan_id").notNull(),
    featured: integer("featured", { mode: "boolean" }).notNull().default(false),
    active: integer("active", { mode: "boolean" }).notNull().default(true),
    sortOrder: integer("sort_order").notNull().default(0),
    ...timestamps,
  },
  (t) => [index("products_category_idx").on(t.category, t.active)],
);

/** Domain extensions and their retail pricing (minor units, per year). */
export const tlds = sqliteTable("tlds", {
  tld: text("tld").primaryKey(),
  registerPrice: integer("register_price").notNull(),
  renewPrice: integer("renew_price").notNull(),
  transferPrice: integer("transfer_price").notNull(),
  costPrice: integer("cost_price"),
  featured: integer("featured", { mode: "boolean" }).notNull().default(false),
  active: integer("active", { mode: "boolean" }).notNull().default(true),
  sortOrder: integer("sort_order").notNull().default(0),
  ...timestamps,
});

export const ORDER_STATUSES = [
  "pending_payment",
  "paid",
  "provisioning",
  "completed",
  "needs_attention",
  "cancelled",
  "refunded",
] as const;
export type OrderStatus = (typeof ORDER_STATUSES)[number];

export const orders = sqliteTable(
  "orders",
  {
    id: text("id").primaryKey(),
    reference: text("reference").notNull().unique(),
    status: text("status", { enum: ORDER_STATUSES }).notNull().default("pending_payment"),
    currency: text("currency").notNull(),
    subtotal: integer("subtotal").notNull(),
    total: integer("total").notNull(),
    gateway: text("gateway").notNull(),
    gatewayReference: text("gateway_reference"),
    customerName: text("customer_name").notNull(),
    customerEmail: text("customer_email").notNull(),
    customerPhone: text("customer_phone").notNull(),
    customerCompany: text("customer_company"),
    addressLine: text("address_line").notNull(),
    city: text("city").notNull(),
    state: text("state").notNull(),
    postalCode: text("postal_code"),
    country: text("country").notNull(),
    adminNotes: text("admin_notes"),
    paidAt: integer("paid_at", { mode: "timestamp_ms" }),
    ...timestamps,
  },
  (t) => [index("orders_status_idx").on(t.status), index("orders_email_idx").on(t.customerEmail)],
);

export const ITEM_TYPES = ["hosting", "domain_register", "domain_transfer"] as const;
export type ItemType = (typeof ITEM_TYPES)[number];

export const ITEM_STATUSES = ["pending", "provisioned", "failed"] as const;
export type ItemStatus = (typeof ITEM_STATUSES)[number];

export const orderItems = sqliteTable(
  "order_items",
  {
    id: text("id").primaryKey(),
    orderId: text("order_id")
      .notNull()
      .references(() => orders.id, { onDelete: "cascade" }),
    type: text("type", { enum: ITEM_TYPES }).notNull(),
    productId: text("product_id").references(() => products.id, { onDelete: "set null" }),
    label: text("label").notNull(),
    domain: text("domain").notNull(),
    termMonths: integer("term_months").notNull(),
    amount: integer("amount").notNull(),
    /** Snapshot of the provider plan used, so later catalogue edits don't change history. */
    providerPlanId: text("provider_plan_id"),
    /** Domain transfer authorisation code. Masked everywhere it is displayed. */
    authCode: text("auth_code"),
    status: text("status", { enum: ITEM_STATUSES }).notNull().default("pending"),
    providerReference: text("provider_reference"),
    lastError: text("last_error"),
    ...timestamps,
  },
  (t) => [index("order_items_order_idx").on(t.orderId)],
);

export const orderEvents = sqliteTable(
  "order_events",
  {
    id: text("id").primaryKey(),
    orderId: text("order_id")
      .notNull()
      .references(() => orders.id, { onDelete: "cascade" }),
    kind: text("kind").notNull(),
    message: text("message").notNull(),
    createdAt: timestamps.createdAt,
  },
  (t) => [index("order_events_order_idx").on(t.orderId)],
);

/** Payment webhook deliveries already processed, for idempotency. */
export const webhookEvents = sqliteTable("webhook_events", {
  id: text("id").primaryKey(),
  gateway: text("gateway").notNull(),
  receivedAt: timestamps.createdAt,
});

export type Product = typeof products.$inferSelect;
export type Tld = typeof tlds.$inferSelect;
export type Order = typeof orders.$inferSelect;
export type OrderItem = typeof orderItems.$inferSelect;
export type OrderEvent = typeof orderEvents.$inferSelect;
