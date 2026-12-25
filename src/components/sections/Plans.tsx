"use client";

import { useMemo, useRef, useState } from "react";
import type { PublicProduct } from "@/lib/catalog";
import { gsap, prefersReducedMotion, useGSAP } from "@/lib/gsap";
import { formatMoney } from "@/lib/money";
import { cn } from "@/lib/utils";
import { useCart } from "@/store/cart";
import { Button } from "@/components/ui/Button";
import { Container } from "@/components/ui/Container";
import { SectionHeading } from "@/components/ui/SectionHeading";

const CATEGORY_LABEL: Record<PublicProduct["category"], string> = {
  shared: "Shared",
  wordpress: "WordPress",
  business: "Business",
  vps: "Cloud VPS",
};

function PlanCard({ plan, cycle, currency }: { plan: PublicProduct; cycle: "monthly" | "annual"; currency: string }) {
  const add = useCart((s) => s.add);
  const card = useRef<HTMLDivElement>(null);
  const monthlyAvailable = plan.priceMonthly > 0;
  const useMonthly = cycle === "monthly" && monthlyAvailable;
  const perMonth = useMonthly ? plan.priceMonthly : Math.round(plan.priceAnnual / 12);
  const saving = monthlyAvailable ? Math.max(0, Math.round((1 - plan.priceAnnual / (plan.priceMonthly * 12)) * 100)) : 0;

  // Pointer-tracked light + tilt.
  const onMove = (e: React.PointerEvent) => {
    const el = card.current;
    if (!el || prefersReducedMotion() || e.pointerType !== "mouse") return;
    const r = el.getBoundingClientRect();
    const x = (e.clientX - r.left) / r.width;
    const y = (e.clientY - r.top) / r.height;
    el.style.setProperty("--mx", `${x * 100}%`);
    el.style.setProperty("--my", `${y * 100}%`);
    gsap.to(el, { rotateY: (x - 0.5) * 6, rotateX: (0.5 - y) * 6, duration: 0.6, ease: "power3.out" });
  };
  const onLeave = () => card.current && gsap.to(card.current, { rotateX: 0, rotateY: 0, duration: 0.8, ease: "elastic.out(1, 0.5)" });

  return (
    <div className="plan-card [perspective:1200px]">
      <div
        ref={card}
        onPointerMove={onMove}
        onPointerLeave={onLeave}
        className={cn(
          "group relative flex h-full flex-col overflow-hidden rounded-[1.75rem] border p-7 transition-colors duration-500 [transform-style:preserve-3d]",
          plan.featured ? "border-cyan/30 bg-panel-2" : "border-line bg-panel hover:border-line-strong",
        )}
        style={{ backgroundImage: "radial-gradient(500px circle at var(--mx,50%) var(--my,0%), rgba(91,231,255,0.09), transparent 45%)" }}
      >
        {plan.featured && (
          <>
            <div className="absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-cyan to-transparent" aria-hidden />
            <span className="absolute right-6 top-6 rounded-full bg-cyan/10 px-3 py-1 font-mono text-[0.65rem] uppercase tracking-[0.18em] text-cyan">
              Most popular
            </span>
          </>
        )}
        <h3 className="text-2xl font-semibold tracking-tight">{plan.name}</h3>
        <p className="mt-1 text-sm text-muted">{plan.tagline}</p>
        <div className="mt-8 flex items-end gap-1.5">
          <span className="text-5xl font-semibold tracking-[-0.04em] tabular-nums">{formatMoney(perMonth, currency)}</span>
          <span className="pb-1.5 text-sm text-muted">/mo</span>
        </div>
        <p className="mt-2 h-5 text-sm text-muted">
          {useMonthly ? "Billed monthly" : `Billed ${formatMoney(plan.priceAnnual, currency)} yearly`}
          {!useMonthly && saving > 0 && <span className="ml-2 text-lime">Save {saving}%</span>}
        </p>
        <Button
          className="mt-7 w-full"
          variant={plan.featured ? "accent" : "secondary"}
          arrow
          onClick={() =>
            add({
              type: "hosting",
              productId: plan.id,
              termMonths: useMonthly ? 1 : 12,
              domain: "",
              name: `${plan.name} hosting`,
              priceHint: (useMonthly ? plan.priceMonthly : plan.priceAnnual) + plan.setupFee,
            })
          }
        >
          Choose {plan.name}
        </Button>
        <ul className="mt-8 space-y-3 border-t border-line pt-6 text-sm">
          {plan.features.map((f) => (
            <li key={f} className="flex gap-3 text-fg/85">
              <svg viewBox="0 0 16 16" className="mt-0.5 size-4 shrink-0 text-cyan" aria-hidden>
                <path d="m3.5 8.5 3 3 6-7" fill="none" stroke="currentColor" strokeWidth="1.7" strokeLinecap="round" strokeLinejoin="round" />
              </svg>
              {f}
            </li>
          ))}
        </ul>
      </div>
    </div>
  );
}

export function Plans({ plans, currency }: { plans: PublicProduct[]; currency: string }) {
  const categories = useMemo(() => Array.from(new Set(plans.map((p) => p.category))), [plans]);
  const [category, setCategory] = useState(categories[0] ?? "shared");
  const [cycle, setCycle] = useState<"monthly" | "annual">("annual");
  const root = useRef<HTMLElement>(null);
  const grid = useRef<HTMLDivElement>(null);
  const visible = plans.filter((p) => p.category === category);

  useGSAP(
    () => {
      if (prefersReducedMotion()) return;
      // Zoom-out entrance: the section scales from a close-up into place.
      gsap.fromTo(
        ".plans-stage",
        { scale: 0.86, borderRadius: "3rem", opacity: 0.4 },
        { scale: 1, borderRadius: "0rem", opacity: 1, ease: "none", scrollTrigger: { trigger: root.current, start: "top bottom", end: "top 20%", scrub: true } },
      );
    },
    { scope: root },
  );

  useGSAP(
    () => {
      if (prefersReducedMotion()) return;
      gsap.from(".plan-card", { y: 60, opacity: 0, duration: 1, stagger: 0.08, ease: "expo.out", scrollTrigger: { trigger: grid.current, start: "top 85%", once: true } });
    },
    { scope: grid, dependencies: [category], revertOnUpdate: true },
  );

  return (
    <section ref={root} id="plans" className="relative scroll-mt-24 py-28 sm:py-36" aria-labelledby="plans-title">
      <div className="plans-stage absolute inset-0 -z-10 bg-ink-2" aria-hidden />
      <Container>
        <div className="flex flex-col justify-between gap-10 lg:flex-row lg:items-end">
          <SectionHeading
            id="plans-title"
            eyebrow="Hosting plans"
            title={<>Pick your <span className="text-gradient">launchpad.</span></>}
            body="Every plan includes free SSL, daily backups, NVMe storage and a global CDN. Upgrade any time."
          />
          <div className="flex flex-col items-start gap-3 lg:items-end">
            <div role="tablist" aria-label="Hosting type" className="hairline flex flex-wrap rounded-full p-1">
              {categories.map((c) => (
                <button
                  key={c}
                  role="tab"
                  aria-selected={c === category}
                  onClick={() => setCategory(c)}
                  className={cn("rounded-full px-4 py-2 text-sm transition", c === category ? "bg-fg text-ink" : "text-muted hover:text-fg")}
                >
                  {CATEGORY_LABEL[c]}
                </button>
              ))}
            </div>
            <div className="flex items-center gap-3 text-sm">
              <span className={cycle === "monthly" ? "text-fg" : "text-muted"}>Monthly</span>
              <button
                role="switch"
                aria-checked={cycle === "annual"}
                aria-label="Bill yearly"
                onClick={() => setCycle((c) => (c === "annual" ? "monthly" : "annual"))}
                className="relative h-7 w-12 rounded-full border border-line-strong bg-white/5"
              >
                <span
                  className={cn(
                    "absolute top-0.5 size-5.5 rounded-full bg-[linear-gradient(135deg,var(--color-cyan),var(--color-violet))] transition-all duration-300",
                    cycle === "annual" ? "left-[calc(100%-1.5rem)]" : "left-0.5",
                  )}
                />
              </button>
              <span className={cycle === "annual" ? "text-fg" : "text-muted"}>
                Yearly <span className="text-lime">· best value</span>
              </span>
            </div>
          </div>
        </div>

        <div ref={grid} role="tabpanel" className={cn("mt-16 grid gap-5", visible.length >= 3 ? "md:grid-cols-3" : "md:grid-cols-2")}>
          {visible.map((p) => (
            <PlanCard key={p.id} plan={p} cycle={cycle} currency={currency} />
          ))}
          {visible.length === 0 && <p className="text-muted">Plans are being updated. Please check back shortly.</p>}
        </div>
      </Container>
    </section>
  );
}
