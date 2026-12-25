"use client";

import { useRef, useState } from "react";
import { infrastructure } from "@/content/site";
import { gsap, prefersReducedMotion, useGSAP } from "@/lib/gsap";
import { cn } from "@/lib/utils";
import { Container } from "@/components/ui/Container";
import { Reveal } from "@/components/motion/Reveal";

/**
 * Scroll-pinned exploded view of the hosting stack. Isometric layers separate
 * in Z as you scroll; the active layer lights up and its description swaps in.
 */
export function Infrastructure() {
  const root = useRef<HTMLElement>(null);
  const [active, setActive] = useState(0);
  const layers = infrastructure.layers;

  useGSAP(
    () => {
      const q = gsap.utils.selector(root);
      if (prefersReducedMotion()) return;
      const n = layers.length;
      const tl = gsap.timeline({
        defaults: { ease: "none" },
        scrollTrigger: {
          trigger: q(".infra-pin")[0],
          start: "top top",
          end: "+=220%",
          pin: true,
          scrub: 0.8,
          onUpdate: (self) => setActive(Math.min(n - 1, Math.floor(self.progress * n * 0.999))),
        },
      });
      // Explode the stack.
      q(".infra-layer").forEach((el, i) => {
        tl.fromTo(el, { z: i * 14 }, { z: i * 78 - 120, duration: 1 }, 0);
      });
      tl.fromTo(q(".infra-stack"), { rotateX: 62, rotateZ: -38, scale: 0.85 }, { rotateX: 54, rotateZ: -28, scale: 1, duration: 1 }, 0)
        .fromTo(q(".infra-beam"), { scaleY: 0 }, { scaleY: 1, duration: 1 }, 0);

      gsap.from(q(".infra-feature"), {
        opacity: 0,
        y: 20,
        stagger: 0.04,
        duration: 0.8,
        ease: "expo.out",
        scrollTrigger: { trigger: q(".infra-features")[0], start: "top 85%", once: true },
      });
    },
    { scope: root },
  );

  return (
    <section ref={root} id="infrastructure" className="relative scroll-mt-24" aria-labelledby="infra-title">
      <div className="infra-pin relative flex min-h-svh items-center overflow-hidden">
        <div className="grid-bg absolute inset-0 opacity-40" aria-hidden />
        <Container className="relative grid items-center gap-10 py-24 lg:grid-cols-2">
          <div>
            <p className="eyebrow">{infrastructure.eyebrow}</p>
            <h2 id="infra-title" className="mt-5 text-headline font-semibold">
              {infrastructure.title[0]} <span className="text-gradient">{infrastructure.title[1]}</span>
            </h2>
            <ol className="mt-10 space-y-1" aria-label="Hosting stack layers">
              {layers.map((l, i) => (
                <li
                  key={l.name}
                  className={cn(
                    "rounded-2xl border p-4 transition-all duration-500",
                    i === active ? "border-cyan/30 bg-white/[0.04]" : "border-transparent opacity-45",
                  )}
                >
                  <div className="flex items-center gap-3">
                    <span className={cn("font-mono text-xs", i === active ? "text-cyan" : "text-dim")}>{l.metric}</span>
                    <h3 className="font-medium">{l.name}</h3>
                  </div>
                  <p className={cn("grid text-sm text-muted transition-all duration-500", i === active ? "mt-2 grid-rows-[1fr]" : "grid-rows-[0fr]")}>
                    <span className="overflow-hidden">{l.detail}</span>
                  </p>
                </li>
              ))}
            </ol>
          </div>

          <div className="relative mx-auto aspect-square w-full max-w-[560px] [perspective:1600px]" aria-hidden>
            <div className="infra-beam absolute left-1/2 top-0 h-full w-px origin-bottom bg-gradient-to-t from-cyan/0 via-cyan/70 to-violet/0" />
            <div className="infra-stack absolute inset-[14%] [transform-style:preserve-3d]" style={{ transform: "rotateX(62deg) rotateZ(-38deg)" }}>
              {layers.map((l, i) => (
                <div
                  key={l.name}
                  className={cn(
                    "infra-layer absolute inset-0 rounded-[2rem] border backdrop-blur-sm transition-[background,border-color,box-shadow] duration-500",
                    i === active
                      ? "border-cyan/70 bg-cyan/[0.08] shadow-[0_0_80px_-10px_rgba(91,231,255,0.55)]"
                      : "border-white/15 bg-white/[0.025]",
                  )}
                  style={{ transform: `translateZ(${i * 14}px)` }}
                >
                  <div className="absolute inset-5 grid grid-cols-6 gap-2 opacity-60">
                    {Array.from({ length: 18 }).map((_, k) => (
                      <span
                        key={k}
                        className={cn("rounded-md border", i === active ? "border-cyan/40 bg-cyan/10" : "border-white/10")}
                        style={{ animationDelay: `${(k % 6) * 0.2}s` }}
                      />
                    ))}
                  </div>
                  <span className="absolute -left-2 bottom-4 -translate-x-full font-mono text-[0.7rem] uppercase tracking-[0.2em] text-muted">
                    {l.metric}
                  </span>
                </div>
              ))}
            </div>
          </div>
        </Container>
      </div>

      <Container className="pb-28 sm:pb-36">
        <Reveal as="h3" className="max-w-2xl text-3xl font-semibold tracking-tight sm:text-4xl">
          Everything included. Nothing to configure.
        </Reveal>
        <ul className="infra-features mt-10 grid grid-cols-2 gap-px overflow-hidden rounded-3xl border border-line bg-line sm:grid-cols-3 lg:grid-cols-4">
          {infrastructure.features.map((f) => (
            <li key={f} className="infra-feature flex items-center gap-3 bg-ink p-5 text-sm sm:p-6">
              <span className="size-1.5 rounded-full bg-cyan shadow-[0_0_12px_rgba(91,231,255,0.9)]" aria-hidden />
              {f}
            </li>
          ))}
        </ul>
      </Container>
    </section>
  );
}
