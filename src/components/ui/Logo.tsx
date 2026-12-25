import Link from "next/link";
import { site } from "@/lib/site";

export function LogoMark({ className = "size-7" }: { className?: string }) {
  return (
    <svg viewBox="0 0 32 32" className={className} aria-hidden>
      <defs>
        <linearGradient id="lm" x1="0" y1="0" x2="1" y2="1">
          <stop offset="0" stopColor="#5be7ff" />
          <stop offset="1" stopColor="#8f7cff" />
        </linearGradient>
      </defs>
      <rect x="1" y="1" width="30" height="30" rx="9" fill="none" stroke="url(#lm)" strokeWidth="1.5" />
      <path d="M9 21.5V10.5M9 21.5h7" stroke="#eef1f7" strokeWidth="2.2" strokeLinecap="round" />
      <circle cx="21.5" cy="12" r="2.3" fill="url(#lm)" />
      <path d="M21.5 16.5v5" stroke="url(#lm)" strokeWidth="2.2" strokeLinecap="round" />
    </svg>
  );
}

export function Logo() {
  return (
    <Link href="/" className="flex items-center gap-2.5 font-semibold tracking-tight text-fg" aria-label={`${site.name} home`}>
      <LogoMark />
      <span className="text-[1.05rem]">{site.name}</span>
    </Link>
  );
}
