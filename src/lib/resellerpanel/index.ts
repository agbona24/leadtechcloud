import "server-only";
import { env, mockAllowed } from "@/lib/env";
import { ResellersPanelClient } from "./live";
import { MockProvider } from "./mock";
import type { HostingProvider } from "./types";

export * from "./types";

let instance: HostingProvider | undefined;

/** The configured upstream provider (ResellersPanel live API, or the built-in mock). */
export function provider(): HostingProvider {
  if (instance) return instance;
  if (env.RESELLERPANEL_MODE === "live") {
    instance = new ResellersPanelClient();
  } else {
    if (!mockAllowed) {
      throw new Error("RESELLERPANEL_MODE=mock is disabled in production. Set RESELLERPANEL_MODE=live (or DEMO_MODE=true for a demo).");
    }
    instance = new MockProvider();
  }
  return instance;
}
