import type { Metadata } from "next";
import { LegalPage } from "@/components/layout/LegalPage";
import { site } from "@/lib/site";

export const metadata: Metadata = { title: "Privacy policy", alternates: { canonical: "/privacy" } };

/* Starter text — review against NDPA (Nigeria Data Protection Act) and your actual data flows before launch. */
export default function PrivacyPage() {
  return (
    <LegalPage title="Privacy policy" updated="December 2026">
      <p>This policy explains what personal data {site.name} collects when you buy services from us and how it is used.</p>
      <h2>What we collect</h2>
      <ul>
        <li>Contact and billing details you enter at checkout (name, email, phone, address).</li>
        <li>Order history and the domains and services you purchase.</li>
        <li>Payment confirmations from our payment processor. Card details are handled by the processor and never reach our servers.</li>
      </ul>
      <h2>How we use it</h2>
      <p>
        To provision and support your services, register domains (registries require accurate contact data), send invoices and service notices, and meet legal obligations.
      </p>
      <h2>Sharing</h2>
      <p>We share data only with the providers needed to deliver your services: our hosting and domain partner, domain registries and our payment processor.</p>
      <h2>Your rights</h2>
      <p>
        You can ask to access, correct or delete your data by emailing <a className="text-cyan" href={`mailto:${site.supportEmail}`}>{site.supportEmail}</a>.
      </p>
    </LegalPage>
  );
}
