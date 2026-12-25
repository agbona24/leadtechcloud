"use server";

import { redirect } from "next/navigation";
import { headers } from "next/headers";
import { checkCredentials, createSession, destroySession } from "@/lib/auth/admin";
import { clientIp, rateLimit } from "@/lib/rate-limit";

export async function login(_: { error?: string } | undefined, formData: FormData) {
  const ip = clientIp(await headers());
  if (!rateLimit(`admin-login:${ip}`, 8, 15 * 60_000).ok) return { error: "Too many attempts. Try again in 15 minutes." };
  const email = String(formData.get("email") ?? "");
  const password = String(formData.get("password") ?? "");
  if (!checkCredentials(email, password)) return { error: "Incorrect email or password." };
  await createSession(email.trim().toLowerCase());
  redirect("/admin");
}

export async function logout() {
  await destroySession();
  redirect("/admin/login");
}
