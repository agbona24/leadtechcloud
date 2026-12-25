"use client";

import { useRef } from "react";
import { wordpress } from "@/content/site";
import { gsap, prefersReducedMotion, useGSAP } from "@/lib/gsap";
import { ButtonLink } from "@/components/ui/Button";
import { Container } from "@/components/ui/Container";
import { SectionHeading } from "@/components/ui/SectionHeading";

/** Split section with layered parallax UI panels that drift at different depths. */
export function WordPress() {
  const root = useRef<HTMLElement>(null);

  useGSAP(
    () => {
      if (prefersReducedMotion()) return;
      gsap.utils.toArray<HTMLElement>("[data-depth]").forEach((el) => {
        const depth = Number(el.dataset.depth);
        gsap.fromTo(
          el,
          { yPercent: depth * 40 },
          { yPercent: depth * -40, ease: "none", scrollTrigger: { trigger: root.current, start: "top bottom", end: "bottom top", scrub: true } },
        );
      });
      gsap.fromTo(".wp-ring", { strokeDashoffset: 302 }, { strokeDashoffset: 302 * 0.03, duration: 2, ease: "expo.out", scrollTrigger: { trigger: ".wp-ring", start: "top 85%", once: true } });
      gsap.from(".wp-point", { opacity: 0, x: -20, stagger: 0.1, duration: 0.9, ease: "expo.out", scrollTrigger: { trigger: ".wp-points", start: "top 85%", once: true } });
    },
    { scope: root },
  );

  return (
    <section ref={root} id="wordpress" className="relative scroll-mt-24 overflow-hidden py-28 sm:py-40" aria-labelledby="wp-title">
      <Container className="grid items-center gap-16 lg:grid-cols-2">
        <div>
          <SectionHeading
            id="wp-title"
            eyebrow={wordpress.eyebrow}
            title={<>{wordpress.title[0]} <span className="text-gradient">{wordpress.title[1]}</span></>}
            body={wordpress.body}
          />
          <ul className="wp-points mt-10 grid gap-6 sm:grid-cols-2">
            {wordpress.points.map((p) => (
              <li key={p.title} className="wp-point border-l border-line-strong pl-5">
                <h3 className="font-medium">{p.title}</h3>
                <p className="mt-1 text-sm text-muted">{p.body}</p>
              </li>
            ))}
          </ul>
          <div className="mt-10 flex flex-wrap gap-3">
            <ButtonLink href="#plans" variant="accent" arrow>
              See WordPress plans
            </ButtonLink>
            <ButtonLink href="#plans" variant="secondary">
              Business hosting
            </ButtonLink>
          </div>
        </div>

        <div className="relative h-[560px]" aria-hidden>
          <div className="absolute inset-0 rounded-full bg-[radial-gradient(circle_at_50%_50%,rgba(143,124,255,0.18),transparent_60%)] blur-2xl" />
          {/* Main dashboard panel */}
          <div data-depth="0.15" className="glass absolute left-[6%] top-[12%] w-[78%] rounded-3xl p-6">
            <div className="flex items-center justify-between">
              <div className="flex gap-1.5">
                <span className="size-2.5 rounded-full bg-white/15" />
                <span className="size-2.5 rounded-full bg-white/15" />
                <span className="size-2.5 rounded-full bg-white/15" />
              </div>
              <span className="font-mono text-[0.65rem] tracking-widest text-dim">yourbrand.com</span>
            </div>
            <div className="mt-8 flex items-center gap-6">
              <svg viewBox="0 0 110 110" className="size-28 -rotate-90">
                <circle cx="55" cy="55" r="48" fill="none" stroke="rgba(255,255,255,0.08)" strokeWidth="8" />
                <circle className="wp-ring" cx="55" cy="55" r="48" fill="none" stroke="url(#wpg)" strokeWidth="8" strokeLinecap="round" strokeDasharray="302" strokeDashoffset="302" />
                <defs>
                  <linearGradient id="wpg">
                    <stop offset="0" stopColor="#5be7ff" />
                    <stop offset="1" stopColor="#c4ff6b" />
                  </linearGradient>
                </defs>
              </svg>
              <div>
                <p className="eyebrow">Performance</p>
                <p className="mt-1 text-5xl font-semibold tracking-tight">97</p>
                <p className="text-sm text-muted">Core Web Vitals · passing</p>
              </div>
            </div>
            <div className="mt-8 grid grid-cols-3 gap-3 text-center">
              {[["0.6s", "LCP"], ["12ms", "TTFB edge"], ["A+", "SSL"]].map(([v, k]) => (
                <div key={k} className="rounded-2xl border border-line bg-white/[0.02] p-3">
                  <p className="text-lg font-semibold">{v}</p>
                  <p className="text-[0.7rem] text-dim">{k}</p>
                </div>
              ))}
            </div>
          </div>
          {/* Floating notifications */}
          <div data-depth="0.6" className="glass absolute right-0 top-[4%] flex items-center gap-3 rounded-2xl px-4 py-3">
            <span className="size-2 rounded-full bg-success" />
            <span className="text-sm">Backup completed · 02:00</span>
          </div>
          <div data-depth="0.9" className="glass absolute bottom-[14%] right-[4%] w-60 rounded-2xl p-4">
            <p className="text-sm font-medium">Staging → Live</p>
            <div className="mt-3 h-1.5 overflow-hidden rounded-full bg-white/10">
              <div className="h-full w-4/5 rounded-full bg-[linear-gradient(90deg,var(--color-cyan),var(--color-violet))]" />
            </div>
            <p className="mt-2 text-xs text-muted">Pushing 14 changes…</p>
          </div>
          <div data-depth="0.4" className="glass absolute bottom-[6%] left-0 rounded-2xl px-4 py-3">
            <p className="font-mono text-xs text-lime">WordPress 6.x · auto-updated</p>
          </div>
        </div>
      </Container>
    </section>
  );
}
