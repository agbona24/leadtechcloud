import Link from "next/link";
import { Container } from "@/components/ui/Container";
import { Logo } from "@/components/ui/Logo";
import { site } from "@/lib/site";

const columns = [
  { title: "Hosting", links: [["Shared hosting", "/#plans"], ["WordPress hosting", "/#wordpress"], ["Business hosting", "/#plans"], ["Infrastructure", "/#infrastructure"]] },
  { title: "Domains", links: [["Register a domain", "/domains"], ["Transfer a domain", "/domains?mode=transfer"], ["Domain pricing", "/domains#pricing"]] },
  { title: "Company", links: [["Why us", "/#why"], ["FAQ", "/#faq"], ["Contact support", `mailto:${site.supportEmail}`]] },
  { title: "Legal", links: [["Terms of service", "/terms"], ["Privacy policy", "/privacy"], ["Refund policy", "/terms#refunds"]] },
] as const;

export function Footer() {
  return (
    <footer className="relative border-t border-line bg-ink-2">
      <Container className="grid gap-12 py-16 lg:grid-cols-[1.3fr_2fr]">
        <div className="max-w-sm">
          <Logo />
          <p className="mt-5 text-sm leading-relaxed text-muted">{site.description}</p>
          <p className="mt-6 flex items-center gap-2 text-sm text-muted">
            <span className="size-2 animate-pulse-soft rounded-full bg-success" aria-hidden />
            All systems operational
          </p>
        </div>
        <div className="grid grid-cols-2 gap-8 sm:grid-cols-4">
          {columns.map((col) => (
            <div key={col.title}>
              <h3 className="eyebrow">{col.title}</h3>
              <ul className="mt-4 space-y-3">
                {col.links.map(([label, href]) => (
                  <li key={label}>
                    <Link href={href} className="text-sm text-fg/80 transition-colors hover:text-cyan">
                      {label}
                    </Link>
                  </li>
                ))}
              </ul>
            </div>
          ))}
        </div>
      </Container>
      <Container className="flex flex-col items-start justify-between gap-4 border-t border-line py-6 text-xs text-dim sm:flex-row sm:items-center">
        <p>
          © {new Date().getFullYear()} {site.name}. All rights reserved.
        </p>
        <p className="flex items-center gap-4">
          <span>Secure payments</span>
          <span aria-hidden>·</span>
          <span>Prices in NGN</span>
          <span aria-hidden>·</span>
          <span>Free SSL on every plan</span>
        </p>
      </Container>
    </footer>
  );
}
