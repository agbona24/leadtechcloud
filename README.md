# LeadTech Cloud — hosting reseller storefront

A premium, cinematic storefront for reselling web hosting and domains through
**ResellersPanel**, with a cart, checkout, payment gateway integration and a
lightweight admin dashboard.

There is no control panel or customer dashboard here by design: customers
manage their services in the ResellersPanel-provided panels. This app is the
public storefront, the purchasing flow and the back office for pricing and
orders.

## Stack

| Concern | Choice |
| --- | --- |
| Framework | Next.js 16 (App Router, React 19, TypeScript, Turbopack) |
| Styling | Tailwind CSS v4 with design tokens in `src/app/globals.css` |
| Motion | GSAP + ScrollTrigger + SplitText, Lenis smooth scroll |
| 3D | Three.js via React Three Fiber (custom shaders, lazy-loaded) |
| Data | Drizzle ORM on libSQL (SQLite file locally, Turso/libSQL in production) |
| Validation | Zod (environment, cart, checkout, admin forms) |
| Payments | Paystack or Flutterwave behind one `PaymentGateway` interface, plus a demo gateway |
| Provider | ResellersPanel API client behind one `HostingProvider` interface, plus a mock |

## Getting started

```bash
npm install
cp .env.example .env.local      # defaults run fully in demo mode
npm run db:setup                # create tables + seed plans and domain prices
npm run dev                     # http://localhost:3000
```

With the defaults, ResellersPanel and payments are mocked so you can search
domains, add plans to the cart, check out and "pay" on a demo payment page.
The admin is at `/admin` (development login: `admin@example.com` / `admin`
until you set a password hash).

### Scripts

| Script | What it does |
| --- | --- |
| `npm run dev` / `build` / `start` | Next.js dev server, production build, production server |
| `npm run lint` / `typecheck` | ESLint (incl. React Compiler rules) and `tsc --noEmit` |
| `npm run db:migrate` | Apply SQL migrations in `drizzle/` |
| `npm run db:generate` | Create a new migration after editing `src/lib/db/schema.ts` |
| `npm run db:seed` | Insert starter plans and domain pricing (idempotent) |
| `npm run admin:hash -- "password"` | Print an `ADMIN_PASSWORD_HASH` line for `.env.local` |

## Project structure

```
src/
  app/
    (store)/            public storefront: home, domains, cart, checkout, legal
    admin/              login + dashboard (overview, orders, plans, domain pricing, integrations)
    api/                domain check, cart quote, checkout, payment webhooks, demo payment
  components/
    sections/           the ten homepage sections
    three/HeroScene.tsx WebGL globe, arcs, orbits (scroll-driven camera)
    motion/             Lenis smooth scroll, SplitText reveals, magnetic buttons
    cart/, domains/, admin/, layout/, ui/
  content/site.ts       all marketing copy (edit freely)
  lib/
    env.ts              validated server env (the only place secrets are read)
    db/                 Drizzle schema + client
    resellerpanel/      provider interface, live API client, mock
    payments/           gateway interface, Paystack, Flutterwave, demo
    orders/service.ts   create order → verify payment → provision
    pricing.ts          server-side cart pricing (client prices are never trusted)
    auth/               admin session (signed, httpOnly cookie) + scrypt passwords
```

## How an order flows

1. The cart lives in the browser (localStorage, transfer codes excluded). Every
   view of it is re-priced by `POST /api/cart/quote` from the database.
2. `POST /api/checkout` validates the customer, re-prices the cart, re-checks
   availability of every domain being registered, saves a `pending_payment`
   order and initialises the gateway, returning its hosted payment URL.
3. The customer pays on Paystack/Flutterwave and returns to
   `/checkout/complete`. That page — and the webhook at
   `/api/webhooks/{paystack|flutterwave}` — calls `confirmPayment`, which
   **re-verifies the transaction with the gateway API** and checks the amount
   and currency match the order before anything is provisioned. Only one caller
   can move an order out of `pending_payment`, so duplicates are harmless.
4. `provisionOrder` places domain registrations/transfers first, then hosting,
   with ResellersPanel. Each item records its upstream reference or error; any
   failure puts the order in **Needs attention**, where the admin can retry.

## Going live

### ResellersPanel

Set `RESELLERPANEL_MODE=live` with your API username and password (Reseller
CP → API settings). The client posts `auth_username`, `auth_password`,
`section`, `command` and `return_type=json` to `RESELLERPANEL_API_URL`.

All upstream commands are declared in one map, `COMMANDS` in
`src/lib/resellerpanel/live.ts` (also shown in Admin → Integrations). The
domain-check (`domains/check`) and domain-price (`products/get_registerdomains`)
commands follow the documented behaviour. **Check the hosting-plan and order
commands and their parameter names against the ResellersPanel API PDF in your
reseller panel before taking real orders** — response parsing is isolated in
the `parse*` helpers so adjustments stay in one file. The API also needs
enough wallet balance to place orders.

Map each storefront plan to its ResellersPanel plan in Admin → Hosting plans
(“ResellersPanel plan ID”). Admin → Domain pricing → **Sync wholesale costs**
pulls current costs; new extensions arrive inactive. **Price from wholesale**
sets retail prices from cost × exchange rate × markup.

### Payments

- **Paystack**: `PAYMENT_GATEWAY=paystack`, `PAYSTACK_SECRET_KEY`. Set the
  webhook URL in the Paystack dashboard to `https://YOUR_DOMAIN/api/webhooks/paystack`
  (signatures are checked with HMAC-SHA512).
- **Flutterwave**: `PAYMENT_GATEWAY=flutterwave`, `FLUTTERWAVE_SECRET_KEY` and
  `FLUTTERWAVE_WEBHOOK_HASH` (the “secret hash” in the dashboard). Webhook URL:
  `https://YOUR_DOMAIN/api/webhooks/flutterwave`.

To add another gateway, implement `PaymentGateway` in `src/lib/payments/` and
register it in `src/lib/payments/index.ts`.

### Production checklist

- `NEXT_PUBLIC_SITE_URL` set to the real https origin (used for payment callbacks).
- `ADMIN_EMAIL`, `ADMIN_PASSWORD_HASH` and a 32+ character `ADMIN_SESSION_SECRET`.
  In production the admin refuses sign-in without them.
- The mock provider and demo gateway are refused when `NODE_ENV=production`
  unless `DEMO_MODE=true` — keep it `false` for a real store.
- Database: SQLite files don't persist on serverless hosts. Use Turso or another
  libSQL server (`DATABASE_URL=libsql://…`, `DATABASE_AUTH_TOKEN`), then run
  `npm run db:migrate` and `npm run db:seed` against it.
- The rate limiter in `src/lib/rate-limit.ts` is per instance; back it with a
  shared store if you run several instances.
- Review the marketing claims in `src/content/site.ts` and the starter `/terms`
  and `/privacy` text so they match your actual offer and your ResellersPanel agreement.

## Motion and performance notes

- The hero pins for 160% of the viewport: the camera dives into the globe, the
  headline zooms through the screen and a circular portal opens into the next
  section. Pricing zooms out into place; “Why us” is a pinned horizontal track
  with 3D card depth; infrastructure is a pinned exploded stack; the WordPress
  section uses layered parallax; the final CTA zooms out.
- The WebGL scene is code-split and loaded on the client only, renders at most
  1.75× device pixel ratio, uses fewer particles on small screens, stops
  rendering once scrolled past, and falls back to a gradient without WebGL.
- `prefers-reduced-motion` disables smooth scrolling, pinning and scrubbed
  animations; content stays readable without JavaScript.
