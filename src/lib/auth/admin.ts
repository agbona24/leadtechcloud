import "server-only";
import { createHmac, timingSafeEqual } from "node:crypto";
import { cookies } from "next/headers";
import { redirect } from "next/navigation";
import { env, isProduction } from "@/lib/env";
import { verifyPassword } from "./password";

const COOKIE = "ltc_admin";
const MAX_AGE_S = 60 * 60 * 8;

function secret() {
  if (env.ADMIN_SESSION_SECRET && env.ADMIN_SESSION_SECRET.length >= 32) return env.ADMIN_SESSION_SECRET;
  if (isProduction) throw new Error("ADMIN_SESSION_SECRET must be set (32+ characters) in production");
  return "dev-only-admin-session-secret-change-me-please";
}

function sign(payload: string) {
  return createHmac("sha256", secret()).update(payload).digest("base64url");
}

/** In development with no hash configured, the password is "admin" so the dashboard is explorable. */
export function adminConfigured() {
  return Boolean(env.ADMIN_PASSWORD_HASH) || !isProduction;
}

export function checkCredentials(email: string, password: string) {
  const expectedEmail = (env.ADMIN_EMAIL ?? "admin@example.com").toLowerCase();
  const emailOk = email.trim().toLowerCase() === expectedEmail;
  let passOk = false;
  if (env.ADMIN_PASSWORD_HASH) passOk = verifyPassword(password, env.ADMIN_PASSWORD_HASH);
  else if (!isProduction) passOk = password === "admin";
  return emailOk && passOk;
}

export async function createSession(email: string) {
  const exp = Date.now() + MAX_AGE_S * 1000;
  const payload = Buffer.from(JSON.stringify({ sub: email, exp })).toString("base64url");
  const jar = await cookies();
  jar.set(COOKIE, `${payload}.${sign(payload)}`, {
    httpOnly: true,
    secure: isProduction,
    sameSite: "lax",
    path: "/",
    maxAge: MAX_AGE_S,
  });
}

export async function destroySession() {
  (await cookies()).delete(COOKIE);
}

export async function getAdmin(): Promise<{ email: string } | null> {
  const raw = (await cookies()).get(COOKIE)?.value;
  if (!raw) return null;
  const [payload, sig] = raw.split(".");
  if (!payload || !sig) return null;
  const expected = Buffer.from(sign(payload));
  const actual = Buffer.from(sig);
  if (expected.length !== actual.length || !timingSafeEqual(expected, actual)) return null;
  try {
    const data = JSON.parse(Buffer.from(payload, "base64url").toString()) as { sub: string; exp: number };
    if (data.exp < Date.now()) return null;
    return { email: data.sub };
  } catch {
    return null;
  }
}

/** Use at the top of every admin page and server action. */
export async function requireAdmin() {
  const admin = await getAdmin();
  if (!admin) redirect("/admin/login");
  return admin;
}
