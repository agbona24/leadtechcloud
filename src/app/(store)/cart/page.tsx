import type { Metadata } from "next";
import { CartView } from "@/components/cart/CartView";
import { Container } from "@/components/ui/Container";
import { env } from "@/lib/env";

export const dynamic = "force-dynamic";
export const metadata: Metadata = { title: "Your cart", robots: { index: false } };

export default function CartPage() {
  return (
    <Container className="max-w-6xl pb-28 pt-36">
      <p className="eyebrow">Cart</p>
      <h1 className="mt-4 text-4xl font-semibold tracking-tight sm:text-5xl">Review your order</h1>
      <div className="mt-10">
        <CartView currency={env.STORE_CURRENCY} />
      </div>
    </Container>
  );
}
