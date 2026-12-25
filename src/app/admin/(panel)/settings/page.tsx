import { Card, PageTitle } from "@/components/admin/ui";
import { env, isProduction } from "@/lib/env";
import { COMMANDS } from "@/lib/resellerpanel/live";
import { site } from "@/lib/site";

export const metadata = { title: "Integrations" };

function Row({ label, ok, detail }: { label: string; ok: boolean; detail: string }) {
  return (
    <div className="flex items-start justify-between gap-6 border-b border-line py-3 last:border-0">
      <div>
        <p className="text-sm font-medium">{label}</p>
        <p className="text-xs text-muted">{detail}</p>
      </div>
      <span className={ok ? "text-sm text-success" : "text-sm text-danger"}>{ok ? "Configured" : "Missing"}</span>
    </div>
  );
}

/** Shows which integrations are configured. Never displays secret values. */
export default function SettingsPage() {
  const g = env.PAYMENT_GATEWAY;
  return (
    <>
      <PageTitle title="Integrations" sub="Configured through environment variables. Secrets are never shown here." />
      <div className="grid gap-6 xl:grid-cols-2">
        <Card className="p-5">
          <h2 className="font-semibold">ResellersPanel</h2>
          <p className="mt-1 text-sm text-muted">Mode: {env.RESELLERPANEL_MODE === "live" ? "Live API" : "Mock (demo data)"}</p>
          <div className="mt-4">
            <Row label="API endpoint" ok detail={env.RESELLERPANEL_API_URL} />
            <Row label="API username" ok={Boolean(env.RESELLERPANEL_USERNAME)} detail="RESELLERPANEL_USERNAME" />
            <Row label="API password" ok={Boolean(env.RESELLERPANEL_PASSWORD)} detail="RESELLERPANEL_PASSWORD" />
          </div>
          <details className="mt-4 text-sm">
            <summary className="cursor-pointer text-muted">Upstream commands used</summary>
            <ul className="mt-3 space-y-1 font-mono text-xs text-dim">
              {Object.entries(COMMANDS).map(([k, v]) => (
                <li key={k}>
                  {k}: section={v.section} command={v.command}
                </li>
              ))}
            </ul>
          </details>
        </Card>
        <Card className="p-5">
          <h2 className="font-semibold">Payments</h2>
          <p className="mt-1 text-sm text-muted">
            Active gateway: <span className="capitalize">{g}</span> · currency {env.STORE_CURRENCY}
          </p>
          <div className="mt-4">
            <Row label="Paystack secret key" ok={Boolean(env.PAYSTACK_SECRET_KEY)} detail={`Webhook URL: ${site.url}/api/webhooks/paystack`} />
            <Row label="Flutterwave secret key" ok={Boolean(env.FLUTTERWAVE_SECRET_KEY)} detail="FLUTTERWAVE_SECRET_KEY" />
            <Row label="Flutterwave webhook hash" ok={Boolean(env.FLUTTERWAVE_WEBHOOK_HASH)} detail={`Webhook URL: ${site.url}/api/webhooks/flutterwave`} />
          </div>
        </Card>
        <Card className="p-5">
          <h2 className="font-semibold">Admin security</h2>
          <div className="mt-4">
            <Row label="Admin password hash" ok={Boolean(env.ADMIN_PASSWORD_HASH)} detail="Generate with npm run admin:hash" />
            <Row label="Session secret" ok={Boolean(env.ADMIN_SESSION_SECRET && env.ADMIN_SESSION_SECRET.length >= 32)} detail="32+ random characters" />
          </div>
          {!isProduction && <p className="mt-3 text-xs text-dim">Running in development. Production refuses admin sign-in without both values.</p>}
        </Card>
      </div>
    </>
  );
}
