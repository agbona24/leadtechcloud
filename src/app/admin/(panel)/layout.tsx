import type { Metadata } from "next";
import Link from "next/link";
import { AdminNav } from "@/components/admin/AdminNav";
import { LogoMark } from "@/components/ui/Logo";
import { requireAdmin } from "@/lib/auth/admin";
import { env } from "@/lib/env";
import { logout } from "../login/actions";

export const metadata: Metadata = { title: { default: "Admin", template: "%s · Admin" }, robots: { index: false, follow: false } };
export const dynamic = "force-dynamic";

export default async function AdminLayout({ children }: LayoutProps<"/admin">) {
  const admin = await requireAdmin();
  const demo = env.RESELLERPANEL_MODE === "mock" || env.PAYMENT_GATEWAY === "mock";
  return (
    <div className="min-h-svh lg:grid lg:grid-cols-[240px_1fr]">
      <aside className="border-b border-line bg-ink-2 p-4 lg:sticky lg:top-0 lg:h-svh lg:border-b-0 lg:border-r lg:p-5">
        <div className="flex items-center justify-between lg:block">
          <Link href="/admin" className="flex items-center gap-2 font-semibold">
            <LogoMark className="size-7" /> Admin
          </Link>
          <form action={logout} className="lg:hidden">
            <button className="text-sm text-muted hover:text-fg">Sign out</button>
          </form>
        </div>
        <div className="mt-4 lg:mt-8">
          <AdminNav />
        </div>
        <div className="mt-8 hidden space-y-3 text-xs text-dim lg:block">
          <p className="truncate">{admin.email}</p>
          <Link href="/" className="block hover:text-fg">
            View storefront ↗
          </Link>
          <form action={logout}>
            <button className="hover:text-fg">Sign out</button>
          </form>
        </div>
      </aside>
      <main className="min-w-0 p-5 sm:p-8 lg:p-10">
        {demo && (
          <p className="mb-6 rounded-xl border border-lime/30 bg-lime/5 px-4 py-2.5 text-sm text-lime">
            Demo mode: {env.RESELLERPANEL_MODE === "mock" && "ResellersPanel is mocked"}
            {env.RESELLERPANEL_MODE === "mock" && env.PAYMENT_GATEWAY === "mock" && " · "}
            {env.PAYMENT_GATEWAY === "mock" && "payments are simulated"}. See Integrations to go live.
          </p>
        )}
        {children}
      </main>
    </div>
  );
}
