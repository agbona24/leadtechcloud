"use client";

import { useActionState } from "react";
import { Button } from "@/components/ui/Button";
import { login } from "./actions";

export function LoginForm({ devHint }: { devHint: boolean }) {
  const [state, action, pending] = useActionState(login, undefined);
  return (
    <form action={action} className="space-y-4">
      <label className="block text-sm">
        <span className="text-muted">Email</span>
        <input name="email" type="email" required autoComplete="username" className="field mt-1.5" />
      </label>
      <label className="block text-sm">
        <span className="text-muted">Password</span>
        <input name="password" type="password" required autoComplete="current-password" className="field mt-1.5" />
      </label>
      {state?.error && <p className="text-sm text-danger">{state.error}</p>}
      <Button type="submit" className="w-full" disabled={pending}>
        {pending ? "Signing in…" : "Sign in"}
      </Button>
      {devHint && (
        <p className="text-xs text-dim">
          Development mode: no ADMIN_PASSWORD_HASH is set, so the password is <code>admin</code> with ADMIN_EMAIL (default admin@example.com).
        </p>
      )}
    </form>
  );
}
