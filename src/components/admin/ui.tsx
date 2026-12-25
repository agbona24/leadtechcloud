import type { ReactNode } from "react";
import type { OrderStatus } from "@/lib/db/schema";
import { cn } from "@/lib/utils";

export function PageTitle({ title, sub, actions }: { title: string; sub?: string; actions?: ReactNode }) {
  return (
    <div className="mb-8 flex flex-wrap items-end justify-between gap-4">
      <div>
        <h1 className="text-2xl font-semibold tracking-tight">{title}</h1>
        {sub && <p className="mt-1 text-sm text-muted">{sub}</p>}
      </div>
      {actions && <div className="flex gap-2">{actions}</div>}
    </div>
  );
}

export function Card({ children, className }: { children: ReactNode; className?: string }) {
  return <div className={cn("rounded-2xl border border-line bg-panel", className)}>{children}</div>;
}

const STATUS_STYLE: Record<OrderStatus, string> = {
  pending_payment: "bg-white/5 text-muted",
  paid: "bg-cyan/10 text-cyan",
  provisioning: "bg-violet/15 text-violet",
  completed: "bg-success/10 text-success",
  needs_attention: "bg-danger/10 text-danger",
  cancelled: "bg-white/5 text-dim",
  refunded: "bg-white/5 text-dim",
};

export const STATUS_LABEL: Record<OrderStatus, string> = {
  pending_payment: "Awaiting payment",
  paid: "Paid",
  provisioning: "Provisioning",
  completed: "Completed",
  needs_attention: "Needs attention",
  cancelled: "Cancelled",
  refunded: "Refunded",
};

export function StatusBadge({ status }: { status: OrderStatus }) {
  return <span className={cn("inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium", STATUS_STYLE[status])}>{STATUS_LABEL[status]}</span>;
}

export function Flash({ message, tone = "success" }: { message?: string | null; tone?: "success" | "error" }) {
  if (!message) return null;
  return (
    <p role="status" className={cn("mb-6 rounded-xl border px-4 py-3 text-sm", tone === "success" ? "border-success/30 bg-success/10 text-success" : "border-danger/30 bg-danger/10 text-danger")}>
      {message}
    </p>
  );
}

export const th = "px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-dim";
export const td = "px-4 py-3 align-middle";
