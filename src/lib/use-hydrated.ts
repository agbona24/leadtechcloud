"use client";

import { useSyncExternalStore } from "react";

const noop = () => () => {};

/** False during SSR and hydration, true afterwards — for client-only state like the persisted cart. */
export function useHydrated() {
  return useSyncExternalStore(noop, () => true, () => false);
}

/** Client capability check that renders the server fallback during hydration, then the real value. */
export function useClientValue<T>(read: () => T, serverValue: T) {
  return useSyncExternalStore(noop, read, () => serverValue);
}
