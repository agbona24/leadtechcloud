"use client";

import dynamic from "next/dynamic";
import { useRef, useState } from "react";
import { useClientValue } from "@/lib/use-hydrated";
import { hero } from "@/content/site";
import { gsap, prefersReducedMotion, useGSAP } from "@/lib/gsap";
import { formatMoney } from "@/lib/money";
import type { PublicTld } from "@/lib/catalog";
import { ButtonLink } from "@/components/ui/Button";
import { Magnetic } from "@/components/motion/Magnetic";
import { DomainSearchForm } from "./DomainSearchForm";

const HeroScene = dynamic(() => import("@/components/three/HeroScene"), { ssr: false });

let webglSupport: boolean | undefined;
function detectWebgl() {
  if (webglSupport === undefined) {
    try {
      const c = document.createElement("canvas");
      webglSupport = Boolean(c.getContext("webgl2") || c.getContext("webgl"));
    } catch {
      webglSupport = false;
    }
  }
  return webglSupport;
}

export function Hero({ tlds, currency }: { tlds: PublicTld[]; currency: string }) {
  const root = useRef<HTMLElement>(null);
  const progress = useRef(0);
  const [sceneActive, setSceneActive] = useState(true);
  const webgl = useClientValue(detectWebgl, false);

  useGSAP(
    () => {
      const reduce = prefersReducedMotion();
      const q = gsap.utils.selector(root);

      // Intro choreography.
      const intro = gsap.timeline({ defaults: { ease: "expo.out" } });
      intro
        .from(q(".hero-scene"), { opacity: 0, scale: 1.15, duration: 2.4 }, 0)
        .from(q(".hero-line > span"), { yPercent: 115, rotate: 2, duration: 1.5, stagger: 0.09 }, 0.15)
        .from(q(".hero-fade"), { y: 24, opacity: 0, duration: 1.2, stagger: 0.08 }, 0.6);
      if (reduce) intro.progress(1);

      if (reduce) return;
      // Scroll: pin the hero, dive the camera into the globe and zoom the type through the viewport.
      const tl = gsap.timeline({
        defaults: { ease: "none" },
        scrollTrigger: {
          trigger: root.current,
          start: "top top",
          end: "+=160%",
          pin: true,
          scrub: 0.8,
          onUpdate: (self) => (progress.current = self.progress),
          onToggle: (self) => setSceneActive(self.isActive || self.progress < 1),
        },
      });
      tl.to(q(".hero-copy"), { scale: 2.4, opacity: 0, filter: "blur(14px)", transformOrigin: "50% 45%", duration: 0.55 }, 0)
        .to(q(".hero-ui"), { y: 80, opacity: 0, duration: 0.3 }, 0)
        .to(q(".hero-stats"), { y: 60, opacity: 0, duration: 0.3 }, 0.05)
        .to(q(".hero-scene"), { scale: 1.35, duration: 1 }, 0)
        .fromTo(q(".hero-portal"), { clipPath: "circle(0% at 50% 50%)" }, { clipPath: "circle(75% at 50% 50%)", duration: 0.45 }, 0.55)
        .from(q(".hero-portal-text > *"), { scale: 0.6, opacity: 0, duration: 0.3, stagger: 0.05 }, 0.68);
    },
    { scope: root },
  );

  const featured = tlds.filter((t) => t.featured).slice(0, 5);

  return (
    <section ref={root} className="relative h-svh min-h-[640px] w-full overflow-hidden" aria-labelledby="hero-title">
      {/* Background */}
      <div className="grid-bg absolute inset-0 opacity-60" aria-hidden />
      <div
        className="absolute inset-0"
        aria-hidden
        style={{ background: "radial-gradient(60% 50% at 50% 55%, rgba(91,231,255,0.10), transparent 70%)" }}
      />
      <div className="hero-scene absolute inset-0 will-change-transform" aria-hidden>
        {webgl ? (
          <HeroScene progress={progress} active={sceneActive} />
        ) : (
          <div className="absolute left-1/2 top-1/2 size-[min(70vw,560px)] -translate-x-1/2 -translate-y-1/2 rounded-full bg-[radial-gradient(circle_at_35%_35%,rgba(91,231,255,0.35),rgba(143,124,255,0.15)_45%,transparent_70%)] blur-2xl" />
        )}
      </div>
      <div className="pointer-events-none absolute inset-x-0 bottom-0 h-48 bg-gradient-to-t from-ink to-transparent" aria-hidden />

      {/* Copy */}
      <div className="relative z-10 flex h-full flex-col items-center justify-center px-5 pt-16 text-center">
        <div className="hero-copy will-change-transform">
          <p className="hero-fade eyebrow mb-6">{hero.eyebrow}</p>
          <h1 id="hero-title" className="text-display font-semibold">
            {hero.lines.map((line, i) => (
              <span key={line} className="hero-line reveal-line">
                <span className={i === hero.lines.length - 1 ? "text-gradient" : undefined}>{line}</span>
              </span>
            ))}
          </h1>
        </div>
        <div className="hero-ui mt-8 w-full max-w-2xl">
          <p className="hero-fade mx-auto max-w-xl text-balance text-base leading-relaxed text-muted sm:text-lg">{hero.sub}</p>
          <div className="hero-fade mt-8">
            <DomainSearchForm />
          </div>
          {featured.length > 0 && (
            <ul className="hero-fade mt-4 flex flex-wrap justify-center gap-x-5 gap-y-2 text-sm text-muted" aria-label="Popular domain prices">
              {featured.map((t) => (
                <li key={t.tld}>
                  <span className="font-medium text-fg">.{t.tld}</span> {formatMoney(t.registerPrice, currency)}
                </li>
              ))}
            </ul>
          )}
          <div className="hero-fade mt-8 flex flex-wrap items-center justify-center gap-3">
            <Magnetic>
              <ButtonLink href="#plans" size="lg" variant="accent" arrow>
                View hosting plans
              </ButtonLink>
            </Magnetic>
            <ButtonLink href="/domains?mode=transfer" size="lg" variant="secondary">
              Transfer a domain
            </ButtonLink>
          </div>
        </div>
        <dl className="hero-stats absolute inset-x-0 bottom-6 mx-auto hidden max-w-4xl grid-cols-4 gap-6 px-6 md:grid">
          {hero.stats.map((s) => (
            <div key={s.label} className="hero-fade border-t border-line pt-3 text-left">
              <dt className="eyebrow !text-[0.65rem]">{s.label}</dt>
              <dd className="mt-1 text-xl font-semibold tracking-tight">{s.value}</dd>
            </div>
          ))}
        </dl>
      </div>

      {/* Portal: the zoom lands inside a lit field that becomes the next section */}
      <div
        className="hero-portal pointer-events-none absolute inset-0 z-20 grid place-items-center bg-[radial-gradient(circle_at_50%_50%,#0e1430_0%,var(--color-ink)_70%)]"
        style={{ clipPath: "circle(0% at 50% 50%)" }}
        aria-hidden
      >
        <div className="hero-portal-text text-center">
          <p className="eyebrow">Now entering</p>
          <p className="mt-4 text-headline font-semibold">
            The <span className="text-gradient">{"edge"}</span> of fast.
          </p>
        </div>
      </div>
    </section>
  );
}
