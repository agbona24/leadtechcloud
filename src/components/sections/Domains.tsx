"use client";

import { useRef, useState } from "react";
import type { PublicTld } from "@/lib/catalog";
import { gsap, prefersReducedMotion, useGSAP } from "@/lib/gsap";
import { formatMoney } from "@/lib/money";
import { cn } from "@/lib/utils";
import { Container } from "@/components/ui/Container";
import { SectionHeading } from "@/components/ui/SectionHeading";
import { DomainSearchForm } from "./DomainSearchForm";

export function Domains({ tlds, currency }: { tlds: PublicTld[]; currency: string }) {
  const [mode, setMode] = useState<"register" | "transfer">("register");
  const root = useRef<HTMLElement>(null);

  useGSAP(
    () => {
      if (prefersReducedMotion()) return;
      gsap.from(".tld-cell", {
        opacity: 0,
        y: 30,
        rotateX: -40,
        transformOrigin: "50% 100%",
        stagger: { each: 0.04, from: "start" },
        duration: 0.9,
        ease: "expo.out",
        scrollTrigger: { trigger: ".tld-grid", start: "top 85%", once: true },
      });
      gsap.to(".tld-marquee", { xPercent: -15, ease: "none", scrollTrigger: { trigger: root.current, start: "top bottom", end: "bottom top", scrub: true } });
    },
    { scope: root },
  );

  const marquee = [...tlds, ...tlds, ...tlds];

  return (
    <section ref={root} id="domains" className="relative scroll-mt-24 overflow-hidden py-28 sm:py-36" aria-labelledby="domains-title">
      <div
        className="tld-marquee pointer-events-none absolute left-0 top-10 flex select-none gap-10 whitespace-nowrap text-[14vw] font-semibold leading-none tracking-[-0.06em] text-white/[0.025]"
        aria-hidden
      >
        {marquee.map((t, i) => (
          <span key={i}>.{t.tld}</span>
        ))}
      </div>
      <Container className="relative">
        <SectionHeading
          id="domains-title"
          eyebrow="Domains"
          title={<>Claim your name <span className="text-gradient">before someone else does.</span></>}
          body="Register a new domain or bring the one you already own. Free DNS management and SSL included."
        />
        <div className="mt-12 max-w-2xl">
          <div role="tablist" aria-label="Domain action" className="mb-4 inline-flex rounded-full border border-line p-1">
            {(["register", "transfer"] as const).map((m) => (
              <button
                key={m}
                role="tab"
                aria-selected={mode === m}
                onClick={() => setMode(m)}
                className={cn("rounded-full px-4 py-1.5 text-sm capitalize transition", mode === m ? "bg-fg text-ink" : "text-muted hover:text-fg")}
              >
                {m === "register" ? "Register" : "Transfer"}
              </button>
            ))}
          </div>
          <DomainSearchForm key={mode} mode={mode} />
        </div>

        <div id="pricing" className="tld-grid mt-16 grid grid-cols-2 gap-3 [perspective:900px] sm:grid-cols-3 lg:grid-cols-5">
          {tlds.map((t) => (
            <div key={t.tld} className="tld-cell group rounded-2xl border border-line bg-panel/80 p-5 transition-colors hover:border-cyan/40">
              <p className="text-2xl font-semibold tracking-tight">
                .{t.tld}
                {t.featured && <span className="ml-2 align-middle font-mono text-[0.6rem] uppercase tracking-widest text-lime">hot</span>}
              </p>
              <p className="mt-3 text-sm text-muted">
                {mode === "register" ? "Register" : "Transfer"}{" "}
                <span className="font-medium text-fg">{formatMoney(mode === "register" ? t.registerPrice : t.transferPrice, currency)}</span>
              </p>
              <p className="text-xs text-dim">Renews {formatMoney(t.renewPrice, currency)}/yr</p>
            </div>
          ))}
        </div>
      </Container>
    </section>
  );
}
