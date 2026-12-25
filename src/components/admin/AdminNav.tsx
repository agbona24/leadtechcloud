"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";
import { cn } from "@/lib/utils";

const links = [
  { href: "/admin", label: "Overview" },
  { href: "/admin/orders", label: "Orders" },
  { href: "/admin/products", label: "Hosting plans" },
  { href: "/admin/domains", label: "Domain pricing" },
  { href: "/admin/settings", label: "Integrations" },
];

export function AdminNav() {
  const path = usePathname();
  return (
    <nav aria-label="Admin" className="flex gap-1 overflow-x-auto lg:flex-col">
      {links.map((l) => {
        const active = l.href === "/admin" ? path === "/admin" : path.startsWith(l.href);
        return (
          <Link
            key={l.href}
            href={l.href}
            className={cn("whitespace-nowrap rounded-xl px-3 py-2 text-sm transition", active ? "bg-white/[0.07] text-fg" : "text-muted hover:text-fg")}
          >
            {l.label}
          </Link>
        );
      })}
    </nav>
  );
}
