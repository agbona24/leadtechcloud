"use client";

import { useRef, type ElementType, type ReactNode } from "react";
import { gsap, prefersReducedMotion, SplitText, useGSAP } from "@/lib/gsap";
import { cn } from "@/lib/utils";

type Props = {
  as?: ElementType;
  children: ReactNode;
  className?: string;
  /** "lines" masks each line and slides it up; "words" fades words in with a blur. */
  mode?: "lines" | "words" | "fade";
  delay?: number;
  /** Scrub the reveal with scroll instead of playing once. */
  scrub?: boolean;
  start?: string;
  id?: string;
};

/** Scroll-triggered text reveal built on GSAP SplitText (re-splits on resize). */
export function Reveal({ as: Tag = "div", children, className, mode = "lines", delay = 0, scrub = false, start = "top 85%", id }: Props) {
  const ref = useRef<HTMLElement>(null);

  useGSAP(
    () => {
      const el = ref.current;
      if (!el) return;
      if (prefersReducedMotion()) {
        gsap.set(el, { autoAlpha: 1 });
        return;
      }
      gsap.set(el, { autoAlpha: 1 });
      if (mode === "fade") {
        gsap.from(el, { y: 40, autoAlpha: 0, duration: 1.2, delay, scrollTrigger: { trigger: el, start } });
        return;
      }
      const split = SplitText.create(el, {
        type: mode === "lines" ? "lines" : "words",
        mask: mode === "lines" ? "lines" : undefined,
        autoSplit: true,
        onSplit(self) {
          const targets = mode === "lines" ? self.lines : self.words;
          return gsap.from(targets, {
            yPercent: mode === "lines" ? 110 : 0,
            y: mode === "words" ? 12 : 0,
            opacity: mode === "words" ? 0.08 : 1,
            filter: mode === "words" ? "blur(6px)" : "none",
            duration: mode === "lines" ? 1.25 : 0.9,
            ease: "expo.out",
            stagger: mode === "lines" ? 0.1 : 0.035,
            delay,
            scrollTrigger: scrub
              ? { trigger: el, start: "top 80%", end: "bottom 45%", scrub: 0.6 }
              : { trigger: el, start, once: true },
          });
        },
      });
      return () => split.revert();
    },
    { scope: ref, dependencies: [mode, scrub] },
  );

  return (
    <Tag ref={ref} id={id} className={cn("reveal-pending", className)}>
      {children}
    </Tag>
  );
}
