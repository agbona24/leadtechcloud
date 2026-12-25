/** Public, non-secret brand configuration (safe for client bundles). */
export const site = {
  name: process.env.NEXT_PUBLIC_SITE_NAME || "LeadTech Cloud",
  url: (process.env.NEXT_PUBLIC_SITE_URL || "http://localhost:3000").replace(/\/$/, ""),
  supportEmail: process.env.NEXT_PUBLIC_SUPPORT_EMAIL || "support@example.com",
  tagline: "Cloud hosting engineered for momentum.",
  description:
    "Premium web hosting, WordPress and business hosting, and domain registration on fast, secure, globally connected infrastructure.",
};
