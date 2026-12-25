import Link from "next/link";

export default function NotFound() {
  return (
    <main className="grid min-h-svh place-items-center px-6 text-center">
      <div>
        <p className="font-mono text-sm text-cyan">404</p>
        <h1 className="mt-3 text-5xl font-semibold tracking-tight">Lost in the cloud.</h1>
        <p className="mt-4 text-muted">The page you&apos;re looking for doesn&apos;t exist or has moved.</p>
        <Link href="/" className="mt-8 inline-block rounded-full bg-fg px-6 py-3 font-medium text-ink">
          Back to home
        </Link>
      </div>
    </main>
  );
}
