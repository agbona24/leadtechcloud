import { NextResponse, type NextRequest } from "next/server";
import { getActiveTlds } from "@/lib/catalog";
import { parseDomainInput } from "@/lib/domains";
import { jsonError } from "@/lib/http";
import { clientIp, rateLimit } from "@/lib/rate-limit";
import { provider } from "@/lib/resellerpanel";

export const dynamic = "force-dynamic";

export async function GET(req: NextRequest) {
  const limited = rateLimit(`domain:${clientIp(req.headers)}`, 30, 60_000);
  if (!limited.ok) return jsonError("Too many searches. Please wait a moment.", 429);

  const q = req.nextUrl.searchParams.get("q") ?? "";
  const tlds = await getActiveTlds();
  const names = tlds.map((t) => t.tld);
  const parsed = parseDomainInput(q, names);
  if (!parsed) return jsonError("Enter a domain name using letters, numbers and hyphens.");

  if (parsed.tld && !names.includes(parsed.tld)) {
    return jsonError(`We don't sell .${parsed.tld} domains yet.`, 422, { sld: parsed.sld });
  }

  // Exact match first, then featured extensions, then the rest (max 8 lookups).
  const ordered = [
    ...(parsed.tld ? [parsed.tld] : []),
    ...tlds.filter((t) => t.featured).map((t) => t.tld),
    ...names,
  ].filter((t, i, a) => a.indexOf(t) === i).slice(0, 8);

  try {
    const results = await provider().checkAvailability(parsed.sld, ordered);
    const priceMap = new Map(tlds.map((t) => [t.tld, t]));
    return NextResponse.json(
      {
        sld: parsed.sld,
        exact: parsed.tld ? `${parsed.sld}.${parsed.tld}` : null,
        results: results.map((r) => ({
          ...r,
          registerPrice: priceMap.get(r.tld)?.registerPrice ?? 0,
          renewPrice: priceMap.get(r.tld)?.renewPrice ?? 0,
          transferPrice: priceMap.get(r.tld)?.transferPrice ?? 0,
        })),
      },
      { headers: { "Cache-Control": "no-store" } },
    );
  } catch (err) {
    console.error("[domains/check]", err);
    return jsonError("Domain search is temporarily unavailable. Please try again shortly.", 502);
  }
}
