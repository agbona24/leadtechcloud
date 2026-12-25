"use client";

import { useRef } from "react";
import { cta } from "@/content/site";
import { gsap, prefersReducedMotion, useGSAP } from "@/lib/gsap";
import { ButtonLink } from "@/components/ui/Button";
import { Magnetic } from "@/components/motion/Magnetic";
import { DomainSearchForm } from "./DomainSearchForm";

/** Zoom-out finale: oversized type settles into place while the light field opens. */
export function FinalCta() {
  const root = useRef<HTMLElement>(null);

  useGSAP(
    () => {
      if (prefersReducedMotion()) return;
      const tl = gsap.timeline({
        defaults: { ease: "none" },
        scrollTrigger: { trigger: root.current, start: "top bottom", end: "center center", scrub: 0.8 },
      });
      tl.fromTo(".cta-title", { scale: 2.6, opacity: 0, filter: "blur(16px)" }, { scale: 1, opacity: 1, filter: "blur(0px)" }, 0)
        .fromTo(".cta-orb", { scale: 0.3, opacity: 0 }, { scale: 1, opacity: 1 }, 0)
        .fromTo(".cta-ui", { y: 60, opacity: 0 }, { y: 0, opacity: 1 }, 0.5);
    },
    { scope: root },
  );

  return (
    <section ref={root} className="relative overflow-hidden py-36 sm:py-48" aria-labelledby="cta-title">
      <div
        className="cta-orb pointer-events-none absolute left-1/2 top-1/2 size-[900px] -translate-x-1/2 -translate-y-1/2 rounded-full bg-[radial-gradient(circle,rgba(91,231,255,0.18),rgba(143,124,255,0.10)_40%,transparent_68%)]"
        aria-hidden
      />
      <div className="relative mx-auto max-w-5xl px-5 text-center">
        <h2 id="cta-title" className="cta-title text-display font-semibold will-change-transform">
          {cta.lines.map((l, i) => (
            <span key={l} className={i === cta.lines.length - 1 ? "text-gradient block" : "block"}>
              {l}
            </span>
          ))}
        </h2>
        <div className="cta-ui mx-auto mt-10 max-w-xl">
          <p className="text-lg text-muted">{cta.sub}</p>
          <DomainSearchForm className="mt-8" size="md" />
          <div className="mt-6 flex flex-wrap justify-center gap-3">
            <Magnetic>
              <ButtonLink href="#plans" variant="accent" size="lg" arrow>
                Start hosting today
              </ButtonLink>
            </Magnetic>
          </div>
        </div>
      </div>
    </section>
  );
}
