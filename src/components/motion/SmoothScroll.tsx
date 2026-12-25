"use client";

import Lenis from "lenis";
import { usePathname } from "next/navigation";
import { useEffect } from "react";
import { gsap, prefersReducedMotion, ScrollTrigger } from "@/lib/gsap";

const store = globalThis as unknown as { __lenis?: Lenis };
export const getLenis = () => store.__lenis;

/** Lenis inertia scrolling driven by GSAP's ticker so ScrollTrigger stays perfectly in sync. */
export function SmoothScroll() {
  const pathname = usePathname();

  useEffect(() => {
    if (prefersReducedMotion() || pathname.startsWith("/admin")) return;
    const lenis = new Lenis({ lerp: 0.085, wheelMultiplier: 0.95, anchors: { offset: -80 } });
    store.__lenis = lenis;
    lenis.on("scroll", ScrollTrigger.update);
    const tick = (time: number) => lenis.raf(time * 1000);
    gsap.ticker.add(tick);
    gsap.ticker.lagSmoothing(0);
    return () => {
      gsap.ticker.remove(tick);
      lenis.destroy();
      store.__lenis = undefined;
    };
  }, [pathname]);

  useEffect(() => {
    ScrollTrigger.refresh();
  }, [pathname]);

  return null;
}
