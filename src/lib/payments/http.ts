import { PaymentError } from "./types";

export async function jsonRequest<T>(url: string, init: RequestInit & { timeoutMs?: number } = {}): Promise<T> {
  const controller = new AbortController();
  const timer = setTimeout(() => controller.abort(), init.timeoutMs ?? 15000);
  try {
    const res = await fetch(url, { ...init, signal: controller.signal, cache: "no-store" });
    const text = await res.text();
    let data: unknown = null;
    try {
      data = text ? JSON.parse(text) : null;
    } catch {
      throw new PaymentError(`Payment gateway returned a non-JSON response (HTTP ${res.status})`);
    }
    if (!res.ok) {
      const message = (data as { message?: string } | null)?.message ?? `HTTP ${res.status}`;
      throw new PaymentError(`Payment gateway error: ${message}`);
    }
    return data as T;
  } catch (err) {
    if (err instanceof PaymentError) throw err;
    throw new PaymentError((err as Error).name === "AbortError" ? "Payment gateway timed out" : "Could not reach the payment gateway");
  } finally {
    clearTimeout(timer);
  }
}
