import "server-only";

/**
 * Small fixed-window limiter, per process. Good enough to blunt abuse of the
 * domain-check and checkout endpoints on a single instance; put a shared store
 * (e.g. Redis / Upstash) behind the same function when running many instances.
 */
const buckets = (globalThis as unknown as { __rl?: Map<string, { count: number; reset: number }> }).__rl ??= new Map();

export function rateLimit(key: string, limit: number, windowMs: number) {
  const now = Date.now();
  const b = buckets.get(key);
  if (!b || b.reset < now) {
    buckets.set(key, { count: 1, reset: now + windowMs });
    if (buckets.size > 5000) for (const [k, v] of buckets) if (v.reset < now) buckets.delete(k);
    return { ok: true, remaining: limit - 1 };
  }
  b.count++;
  return { ok: b.count <= limit, remaining: Math.max(0, limit - b.count), retryAfter: Math.ceil((b.reset - now) / 1000) };
}

export function clientIp(headers: Headers) {
  return headers.get("x-forwarded-for")?.split(",")[0]?.trim() || headers.get("x-real-ip") || "unknown";
}
