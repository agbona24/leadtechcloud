/**
 * Marketing copy for the storefront. Edit freely — nothing here is wired to
 * pricing or provisioning. Product names and prices come from the database.
 */
export const nav = [
  { label: "Hosting", href: "/#plans" },
  { label: "Domains", href: "/domains" },
  { label: "WordPress", href: "/#wordpress" },
  { label: "Infrastructure", href: "/#infrastructure" },
  { label: "FAQ", href: "/#faq" },
];

export const hero = {
  eyebrow: "Cloud hosting · Domains · WordPress",
  lines: ["Host at the", "speed of", "ambition."],
  sub: "NVMe-powered hosting on a globally connected edge, with free SSL, daily backups and people who answer. Find your domain and go live in minutes.",
  stats: [
    { value: "99.9%", label: "Uptime target" },
    { value: "<200ms", label: "Edge response" },
    { value: "24/7", label: "Human support" },
    { value: "30-day", label: "Money-back" },
  ],
};

export const why = {
  eyebrow: "Why teams move to us",
  statement:
    "We obsess over the parts of hosting you never want to think about, so your site stays fast, safe and online while you build the business.",
  pillars: [
    { k: "01", title: "Performance by default", body: "NVMe storage, HTTP/3, server-level caching and a global CDN on every plan. No add-ons to unlock speed." },
    { k: "02", title: "Security that's switched on", body: "Free SSL, malware scanning, web application firewall rules and DDoS filtering protect every site from day one." },
    { k: "03", title: "Backups you can trust", body: "Automatic daily backups with one-click restore, kept off-server so a bad update is a two-minute fix." },
    { k: "04", title: "Support from real engineers", body: "Talk to people who understand DNS, email and WordPress — by chat, email or phone, around the clock." },
    { k: "05", title: "Local billing, global reach", body: "Pay in naira with cards, bank transfer or USSD, and serve visitors worldwide from the nearest edge." },
  ],
};

export const infrastructure = {
  eyebrow: "Infrastructure",
  title: ["Engineered in", "layers of trust."],
  layers: [
    { name: "Global edge network", detail: "Anycast DNS and CDN points of presence route every visitor to the closest node.", metric: "Edge" },
    { name: "Shield", detail: "Web application firewall, rate limiting and always-on DDoS mitigation.", metric: "WAF" },
    { name: "Compute", detail: "Isolated containers with guaranteed resources and LiteSpeed-class web servers.", metric: "CPU" },
    { name: "NVMe storage", detail: "Enterprise NVMe in redundant arrays — up to 20x faster than SATA SSD.", metric: "I/O" },
    { name: "Backup vault", detail: "Off-site snapshots, encrypted at rest, with point-in-time restore.", metric: "DR" },
  ],
  features: [
    "Free SSL on every domain",
    "HTTP/3 + QUIC",
    "Daily off-site backups",
    "PHP 8.x selector",
    "Git & SSH access",
    "Staging environments",
    "Email with spam filtering",
    "Malware scanning",
    "Anycast DNS",
    "One-click app installs",
    "Cron jobs",
    "Resource isolation",
  ],
};

export const wordpress = {
  eyebrow: "WordPress & business hosting",
  title: ["WordPress that", "feels instant."],
  body: "Managed WordPress with automatic core updates, object caching and staging — plus business plans with guaranteed compute, professional email and priority support for the sites that pay the bills.",
  points: [
    { title: "One-click WordPress", body: "Installed, secured and tuned in under a minute." },
    { title: "Staging & push-to-live", body: "Test changes safely, then publish with a click." },
    { title: "WooCommerce ready", body: "Caching rules that keep carts and checkouts correct." },
    { title: "Business email", body: "Professional mailboxes on your own domain." },
  ],
};

export const steps = {
  eyebrow: "Go live in three steps",
  items: [
    { n: "01", title: "Pick a plan", body: "Choose shared, WordPress or business hosting. Switch any time as you grow." },
    { n: "02", title: "Claim your domain", body: "Register a new name or transfer the one you own — DNS is set up for you." },
    { n: "03", title: "Launch", body: "Pay securely, get your welcome email with logins, and publish your site." },
  ],
};

export const faqs = [
  { q: "How quickly will my hosting be ready?", a: "Most orders are set up within minutes of payment. You'll get a welcome email with your login details as soon as your account is live." },
  { q: "Can I transfer my existing domain?", a: "Yes. Unlock the domain at your current registrar, request the transfer (EPP) code and enter it at checkout. Transfers include a one-year renewal and usually finish within 5–7 days." },
  { q: "Do you help migrate my website?", a: "Our support team can move standard websites and WordPress installs for you at no extra cost on annual plans." },
  { q: "Which payment methods do you accept?", a: "Cards, bank transfer and USSD through our secure payment partner. Prices are shown in naira and you'll receive a receipt by email." },
  { q: "Is there a money-back guarantee?", a: "Hosting plans come with a 30-day money-back guarantee. Domain registrations are non-refundable once the name is registered." },
  { q: "Can I upgrade my plan later?", a: "Any time. Upgrades are pro-rated, and your files, email and databases come with you." },
  { q: "Is SSL included?", a: "Yes. Every domain on every plan gets a free, automatically renewing SSL certificate." },
];

export const cta = {
  lines: ["Your next", "launch starts", "here."],
  sub: "Join the businesses building faster on our cloud. Set up takes minutes.",
};
