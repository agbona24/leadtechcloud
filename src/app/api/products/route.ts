import { NextResponse } from "next/server";
import { getActiveProducts, getActiveTlds } from "@/lib/catalog";
import { env } from "@/lib/env";

export const dynamic = "force-dynamic";

export async function GET() {
  const [plans, domains] = await Promise.all([getActiveProducts(), getActiveTlds()]);
  return NextResponse.json({ currency: env.STORE_CURRENCY, plans, domains });
}
