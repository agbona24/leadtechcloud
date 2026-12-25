"use client";

import { useRef } from "react";
import { why } from "@/content/site";
import { gsap, prefersReducedMotion, useGSAP } from "@/lib/gsap";
import { Container } from "@/components/ui/Container";
import { Reveal } from "@/components/motion/Reveal";

export function WhyUs() {
  const root = useRef<HTMLElement>(null);
  const track = useRef<HTMLDivElement>(null);

  useGSAP(
    () => {
      if (prefersReducedMotion()) return;
      const mm = gsap.matchMedia();
      mm.add("(min-width: 900px)", () => {
        const el = track.current!;
        const distance = () => el.scrollWidth - window.innerWidth + 96;
        // Pinned horizontal travel through the pillars, with depth on each card.
        const tl = gsap.timeline({
          scrollTrigger: { trigger: ".why-pin", start: "top top", end: () => `+=${distance()}`, pin: true, scrub: 0.7, invalidateOnRefresh: true },
        });
        tl.to(el, { x: () => -distance(), ease: "none" }, 0);
        gsap.utils.toArray<HTMLElement>(".why-card").forEach((card) => {
          gsap.fromTo(
            card,
            { rotateY: -18, z: -160, opacity: 0.35 },
            {
              rotateY: 0,
              z: 0,
              opacity: 1,
              ease: "none",
              scrollTrigger: { trigger: card, containerAnimation: tl, start: "left 95%", end: "left 45%", scrub: true },
            },
          );
        });
      });
      return () => mm.revert();
    },
    { scope: root },
  );

  return (
    <section ref={root} id="why" className="relative scroll-mt-24" aria-labelledby="why-title">
      <Container className="py-28 sm:py-36">
        <Reveal as="p" mode="fade" className="eyebrow">
          {why.eyebrow}
        </Reveal>
        <h2 id="why-title" className="sr-only">
          Why choose us
        </h2>
        <Reveal as="p" mode="words" scrub className="mt-6 max-w-5xl text-[clamp(1.9rem,4.4vw,4rem)] font-medium leading-[1.08] tracking-[-0.035em]">
          {why.statement}
        </Reveal>
      </Container>
      <div className="why-pin relative flex min-h-svh items-center overflow-hidden py-16 [perspective:1400px]">
        <div ref={track} className="flex w-full flex-col gap-5 px-5 sm:px-8 min-[900px]:w-max min-[900px]:flex-row min-[900px]:pl-[max(3rem,calc((100vw-1320px)/2+3rem))] min-[900px]:pr-24">
          {why.pillars.map((p) => (
            <article
              key={p.k}
              className="why-card relative flex min-h-[340px] w-full flex-col justify-between overflow-hidden rounded-[2rem] border border-line bg-panel p-9 min-[900px]:h-[62vh] min-[900px]:w-[min(460px,38vw)]"
            >
              <div className="absolute -right-16 -top-16 size-56 rounded-full bg-[radial-gradient(circle,rgba(91,231,255,0.14),transparent_70%)]" aria-hidden />
              <span className="font-mono text-sm text-cyan">{p.k}</span>
              <div>
                <h3 className="text-3xl font-semibold leading-tight tracking-tight">{p.title}</h3>
                <p className="mt-4 text-base leading-relaxed text-muted">{p.body}</p>
              </div>
            </article>
          ))}
        </div>
      </div>
    </section>
  );
}
