import type { ReactNode } from "react";
import { Container } from "@/components/ui/Container";

export function LegalPage({ title, updated, children }: { title: string; updated: string; children: ReactNode }) {
  return (
    <Container className="max-w-3xl pb-28 pt-40">
      <p className="eyebrow">Legal</p>
      <h1 className="mt-4 text-5xl font-semibold tracking-tight">{title}</h1>
      <p className="mt-3 text-sm text-dim">Last updated {updated}</p>
      <div className="mt-12 space-y-6 leading-relaxed text-fg/85 [&_h2]:mt-12 [&_h2]:text-2xl [&_h2]:font-semibold [&_h2]:tracking-tight [&_h2]:text-fg [&_li]:ml-5 [&_li]:list-disc [&_ul]:space-y-2">
        {children}
      </div>
    </Container>
  );
}
