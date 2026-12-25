import { Domains } from "@/components/sections/Domains";
import { Faq } from "@/components/sections/Faq";
import { FinalCta } from "@/components/sections/FinalCta";
import { Hero } from "@/components/sections/Hero";
import { Infrastructure } from "@/components/sections/Infrastructure";
import { Plans } from "@/components/sections/Plans";
import { Steps } from "@/components/sections/Steps";
import { WhyUs } from "@/components/sections/WhyUs";
import { WordPress } from "@/components/sections/WordPress";
import { faqs } from "@/content/site";
import { getActiveProducts, getActiveTlds } from "@/lib/catalog";
import { env } from "@/lib/env";
import { toMajor } from "@/lib/money";
import { site } from "@/lib/site";

export const dynamic = "force-dynamic";

export default async function HomePage() {
  const [plans, tlds] = await Promise.all([getActiveProducts(), getActiveTlds()]);
  const currency = env.STORE_CURRENCY;

  const jsonLd = [
    { "@context": "https://schema.org", "@type": "Organization", name: site.name, url: site.url, email: site.supportEmail },
    {
      "@context": "https://schema.org",
      "@type": "FAQPage",
      mainEntity: faqs.map((f) => ({ "@type": "Question", name: f.q, acceptedAnswer: { "@type": "Answer", text: f.a } })),
    },
    ...plans.map((p) => ({
      "@context": "https://schema.org",
      "@type": "Product",
      name: `${p.name} hosting`,
      description: p.tagline,
      brand: { "@type": "Brand", name: site.name },
      offers: { "@type": "Offer", priceCurrency: currency, price: toMajor(p.priceAnnual, currency), availability: "https://schema.org/InStock", url: `${site.url}/#plans` },
    })),
  ];

  return (
    <>
      <script type="application/ld+json" dangerouslySetInnerHTML={{ __html: JSON.stringify(jsonLd).replace(/</g, "\\u003c") }} />
      <Hero tlds={tlds} currency={currency} />
      <Plans plans={plans} currency={currency} />
      <Domains tlds={tlds} currency={currency} />
      <WhyUs />
      <Infrastructure />
      <WordPress />
      <Steps />
      <Faq />
      <FinalCta />
    </>
  );
}
