import type { Metadata } from "next";
import { redirect } from "next/navigation";
import { LogoMark } from "@/components/ui/Logo";
import { getAdmin } from "@/lib/auth/admin";
import { env, isProduction } from "@/lib/env";
import { site } from "@/lib/site";
import { LoginForm } from "./LoginForm";

export const metadata: Metadata = { title: "Admin sign in", robots: { index: false, follow: false } };
export const dynamic = "force-dynamic";

export default async function AdminLogin() {
  if (await getAdmin()) redirect("/admin");
  const misconfigured = isProduction && (!env.ADMIN_PASSWORD_HASH || !env.ADMIN_SESSION_SECRET);
  return (
    <main className="grid min-h-svh place-items-center px-5">
      <div className="w-full max-w-sm rounded-3xl border border-line bg-panel p-8">
        <LogoMark className="size-9" />
        <h1 className="mt-6 text-2xl font-semibold tracking-tight">{site.name} admin</h1>
        <p className="mt-1 text-sm text-muted">Sign in to manage products, pricing and orders.</p>
        <div className="mt-8">
          {misconfigured ? (
            <p className="text-sm text-danger">Admin access is not configured. Set ADMIN_EMAIL, ADMIN_PASSWORD_HASH and ADMIN_SESSION_SECRET.</p>
          ) : (
            <LoginForm devHint={!isProduction && !env.ADMIN_PASSWORD_HASH} />
          )}
        </div>
      </div>
    </main>
  );
}
