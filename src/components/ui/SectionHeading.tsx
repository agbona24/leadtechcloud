import type { ReactNode } from "react";
import { Reveal } from "@/components/motion/Reveal";
import { cn } from "@/lib/utils";

export function SectionHeading({
  eyebrow,
  title,
  body,
  align = "left",
  className,
  id,
}: {
  eyebrow: string;
  title: ReactNode;
  body?: ReactNode;
  align?: "left" | "center";
  className?: string;
  id?: string;
}) {
  return (
    <div className={cn("max-w-3xl", align === "center" && "mx-auto text-center", className)}>
      <Reveal as="p" mode="fade" className="eyebrow">
        {eyebrow}
      </Reveal>
      <Reveal as="h2" id={id} className="mt-5 text-headline font-semibold">
        {title}
      </Reveal>
      {body && (
        <Reveal as="p" mode="fade" delay={0.15} className={cn("mt-6 text-lg leading-relaxed text-muted", align === "center" && "mx-auto max-w-2xl")}>
          {body}
        </Reveal>
      )}
    </div>
  );
}
