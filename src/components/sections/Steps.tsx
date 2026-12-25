"use client";

import { useRef } from "react";
import { steps } from "@/content/site";
import { gsap, prefersReducedMotion, useGSAP } from "@/lib/gsap";
import { Container } from "@/components/ui/Container";
import { Reveal } from "@/components/motion/Reveal";

export function Steps() {
  const root = useRef<HTMLElement>(null);

  useGSAP(
    () => {
      if (prefersReducedMotion()) return;
      const tl = gsap.timeline({
        defaults: { ease: "none" },
        scrollTrigger: { trigger: root.current, start: "top 65%", end: "bottom 70%", scrub: 0.6 },
      });
      tl.fromTo(".steps-line", { scaleX: 0 }, { scaleX: 1, duration: 3 }, 0);
      gsap.utils.toArray<HTMLElement>(".step").forEach((el, i) => {
        tl.fromTo(el, { opacity: 0.25, y: 40 }, { opacity: 1, y: 0, duration: 0.8 }, i * 1)
          .fromTo(el.querySelector(".step-dot"), { scale: 0.4, backgroundColor: "#1a1f33" }, { scale: 1, backgroundColor: "#5be7ff", duration: 0.4 }, i * 1 + 0.3);
      });
    },
    { scope: root },
  );

  return (
    <section ref={root} className="relative py-28 sm:py-36" aria-labelledby="steps-title">
      <Container>
        <Reveal as="p" mode="fade" className="eyebrow">
          {steps.eyebrow}
        </Reveal>
        <Reveal as="h2" id="steps-title" className="mt-5 max-w-3xl text-headline font-semibold">
          From idea to <span className="text-gradient">online</span> before lunch.
        </Reveal>
        <div className="relative mt-20">
          <div className="absolute left-0 right-0 top-[11px] hidden h-px bg-line md:block" aria-hidden>
            <div className="steps-line h-full origin-left bg-[linear-gradient(90deg,var(--color-cyan),var(--color-violet))]" />
          </div>
          <ol className="grid gap-12 md:grid-cols-3">
            {steps.items.map((s) => (
              <li key={s.n} className="step relative">
                <span className="step-dot relative z-10 block size-[22px] rounded-full border-4 border-ink bg-cyan shadow-[0_0_24px_rgba(91,231,255,0.6)]" aria-hidden />
                <p className="mt-8 font-mono text-sm text-cyan">{s.n}</p>
                <h3 className="mt-2 text-3xl font-semibold tracking-tight">{s.title}</h3>
                <p className="mt-3 max-w-sm leading-relaxed text-muted">{s.body}</p>
              </li>
            ))}
          </ol>
        </div>
      </Container>
    </section>
  );
}
