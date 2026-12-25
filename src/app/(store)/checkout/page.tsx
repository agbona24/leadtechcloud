import type { Metadata } from "next";
import { CheckoutForm } from "@/components/cart/CheckoutForm";
import { Container } from "@/components/ui/Container";
import { env } from "@/lib/env";

export const dynamic = "force-dynamic";
export const metadata: Metadata = { title: "Checkout", robots: { index: false } };

const LABELS = { mock: "our demo payment page", paystack: "Paystack", flutterwave: "Flutterwave" } as const;

export default function CheckoutPage() {
  return (
    <Container className="max-w-6xl pb-28 pt-36">
      <p className="eyebrow">Secure checkout</p>
      <h1 className="mt-4 text-4xl font-semibold tracking-tight sm:text-5xl">Almost live.</h1>
      <div className="mt-10">
        <CheckoutForm currency={env.STORE_CURRENCY} gatewayLabel={LABELS[env.PAYMENT_GATEWAY]} />
      </div>
    </Container>
  );
}
