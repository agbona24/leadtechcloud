import "server-only";
import { env, mockAllowed } from "@/lib/env";
import { FlutterwaveGateway } from "./flutterwave";
import { MockGateway } from "./mock";
import { PaystackGateway } from "./paystack";
import { PaymentError, type PaymentGateway } from "./types";

export * from "./types";

const cache = new Map<string, PaymentGateway>();

/** Returns a gateway by id (defaults to the configured PAYMENT_GATEWAY). Swappable without touching checkout code. */
export function gateway(id: string = env.PAYMENT_GATEWAY): PaymentGateway {
  const hit = cache.get(id);
  if (hit) return hit;
  let gw: PaymentGateway;
  switch (id) {
    case "paystack":
      gw = new PaystackGateway(env.PAYSTACK_SECRET_KEY ?? "");
      break;
    case "flutterwave":
      gw = new FlutterwaveGateway(env.FLUTTERWAVE_SECRET_KEY ?? "", env.FLUTTERWAVE_WEBHOOK_HASH);
      break;
    case "mock":
      if (!mockAllowed) throw new PaymentError("The demo payment gateway is disabled in production.");
      gw = new MockGateway();
      break;
    default:
      throw new PaymentError(`Unknown payment gateway "${id}"`);
  }
  cache.set(id, gw);
  return gw;
}
