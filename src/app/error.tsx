"use client";

export default function GlobalError({ reset }: { error: Error & { digest?: string }; reset: () => void }) {
  return (
    <main className="grid min-h-svh place-items-center px-6 text-center">
      <div>
        <h1 className="text-4xl font-semibold tracking-tight">Something went wrong.</h1>
        <p className="mt-4 text-muted">Please try again. If it keeps happening, contact support.</p>
        <button onClick={reset} className="mt-8 rounded-full bg-fg px-6 py-3 font-medium text-ink">
          Try again
        </button>
      </div>
    </main>
  );
}
