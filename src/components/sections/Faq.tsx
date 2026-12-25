"use client";

import { useState } from "react";
import { faqs } from "@/content/site";
import { cn } from "@/lib/utils";
import { Container } from "@/components/ui/Container";
import { SectionHeading } from "@/components/ui/SectionHeading";
import { site } from "@/lib/site";

export function Faq() {
  const [open, setOpen] = useState<number | null>(0);

  return (
    <section id="faq" className="relative scroll-mt-24 py-28 sm:py-36" aria-labelledby="faq-title">
      <Container className="grid gap-14 lg:grid-cols-[1fr_1.4fr]">
        <div>
          <SectionHeading
            id="faq-title"
            eyebrow="FAQ"
            title="Questions, answered."
            body={
              <>
                Can&apos;t find what you need?{" "}
                <a href={`mailto:${site.supportEmail}`} className="text-cyan hover:underline">
                  Talk to our team
                </a>
                .
              </>
            }
          />
        </div>
        <ul className="divide-y divide-line border-y border-line">
          {faqs.map((f, i) => {
            const isOpen = open === i;
            return (
              <li key={f.q}>
                <h3>
                  <button
                    className="group flex w-full items-center justify-between gap-6 py-6 text-left text-lg font-medium tracking-tight"
                    aria-expanded={isOpen}
                    aria-controls={`faq-${i}`}
                    id={`faq-q-${i}`}
                    onClick={() => setOpen(isOpen ? null : i)}
                  >
                    <span className="transition-colors group-hover:text-cyan">{f.q}</span>
                    <span className="relative grid size-8 shrink-0 place-items-center rounded-full border border-line" aria-hidden>
                      <span className="absolute h-px w-3 bg-current" />
                      <span className={cn("absolute h-3 w-px bg-current transition-transform duration-300", isOpen && "rotate-90")} />
                    </span>
                  </button>
                </h3>
                <div
                  id={`faq-${i}`}
                  role="region"
                  aria-labelledby={`faq-q-${i}`}
                  className={cn("grid transition-[grid-template-rows,opacity] duration-500 ease-[var(--ease-out-expo)]", isOpen ? "grid-rows-[1fr] opacity-100" : "grid-rows-[0fr] opacity-0")}
                >
                  <p className="overflow-hidden pr-14 leading-relaxed text-muted">
                    <span className="block pb-6">{f.a}</span>
                  </p>
                </div>
              </li>
            );
          })}
        </ul>
      </Container>
    </section>
  );
}
