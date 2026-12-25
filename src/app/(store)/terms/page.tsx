import type { Metadata } from "next";
import { LegalPage } from "@/components/layout/LegalPage";
import { site } from "@/lib/site";

export const metadata: Metadata = { title: "Terms of service", alternates: { canonical: "/terms" } };

/* Starter text — have it reviewed and aligned with your ResellersPanel reseller agreement before launch. */
export default function TermsPage() {
  return (
    <LegalPage title="Terms of service" updated="December 2026">
      <p>
        These terms govern your purchase and use of hosting, domain and related services from {site.name}. By placing an order you agree to them.
      </p>
      <h2>Services</h2>
      <p>
        Hosting accounts and domain registrations are provisioned through our infrastructure partners. Service specifications are those listed on the plan at the time of purchase.
      </p>
      <h2>Billing and renewals</h2>
      <ul>
        <li>Prices are shown in the store currency and include the full term you select.</li>
        <li>Services must be renewed before they expire to avoid suspension. Domains not renewed may be released.</li>
      </ul>
      <h2 id="refunds">Refunds</h2>
      <p>
        Hosting plans may be cancelled within 30 days of purchase for a refund of the hosting fee. Domain registrations, transfers and renewals are non-refundable once processed.
      </p>
      <h2>Acceptable use</h2>
      <p>You may not use the services for unlawful content, spam, malware, or activity that harms our network or other customers.</p>
      <h2>Contact</h2>
      <p>
        Questions about these terms: <a className="text-cyan" href={`mailto:${site.supportEmail}`}>{site.supportEmail}</a>.
      </p>
    </LegalPage>
  );
}
