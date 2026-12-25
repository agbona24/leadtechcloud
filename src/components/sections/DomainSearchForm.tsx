"use client";

import { useRouter } from "next/navigation";
import { useState } from "react";
import { cn } from "@/lib/utils";

export function DomainSearchForm({
  initial = "",
  mode = "register",
  size = "lg",
  className,
  onSearch,
}: {
  initial?: string;
  mode?: "register" | "transfer";
  size?: "md" | "lg";
  className?: string;
  onSearch?: (q: string) => void;
}) {
  const router = useRouter();
  const [q, setQ] = useState(initial);

  return (
    <form
      role="search"
      className={cn(
        "glass group flex items-center gap-2 rounded-full p-1.5 pl-5 transition-[border-color,box-shadow] duration-300 focus-within:border-cyan/50 focus-within:shadow-[0_0_0_4px_rgba(91,231,255,0.08),0_20px_60px_-20px_rgba(91,231,255,0.35)]",
        className,
      )}
      onSubmit={(e) => {
        e.preventDefault();
        const value = q.trim();
        if (!value) return;
        if (onSearch) onSearch(value);
        else router.push(`/domains?q=${encodeURIComponent(value)}${mode === "transfer" ? "&mode=transfer" : ""}`);
      }}
    >
      <svg viewBox="0 0 24 24" className="size-5 shrink-0 text-muted" aria-hidden>
        <circle cx="11" cy="11" r="6.5" fill="none" stroke="currentColor" strokeWidth="1.6" />
        <path d="m16 16 4 4" stroke="currentColor" strokeWidth="1.6" strokeLinecap="round" />
      </svg>
      <label htmlFor={`domain-q-${mode}`} className="sr-only">
        {mode === "transfer" ? "Domain to transfer" : "Find your domain"}
      </label>
      <input
        id={`domain-q-${mode}`}
        value={q}
        onChange={(e) => setQ(e.target.value)}
        placeholder={mode === "transfer" ? "yourdomain.com" : "Find your perfect domain…"}
        autoComplete="off"
        autoCapitalize="none"
        spellCheck={false}
        inputMode="url"
        className={cn("min-w-0 flex-1 bg-transparent text-fg placeholder:text-dim focus:outline-none", size === "lg" ? "h-12 text-lg" : "h-10")}
      />
      <button
        type="submit"
        className={cn(
          "shrink-0 rounded-full bg-fg font-medium text-ink transition hover:bg-white hover:shadow-[0_0_30px_-4px_rgba(91,231,255,0.6)] active:scale-95",
          size === "lg" ? "h-12 px-6" : "h-10 px-5 text-sm",
        )}
      >
        {mode === "transfer" ? "Transfer" : "Search"}
      </button>
    </form>
  );
}
