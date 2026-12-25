import { z } from "zod";

/** Shapes shared by the client cart and the server pricing/checkout endpoints. */
export const HOSTING_TERMS = [1, 12, 24, 36] as const;

export const cartItemSchema = z.discriminatedUnion("type", [
  z.object({
    type: z.literal("hosting"),
    productId: z.string().min(1).max(64),
    termMonths: z.union([z.literal(1), z.literal(12), z.literal(24), z.literal(36)]),
    domain: z.string().max(253).default(""),
  }),
  z.object({
    type: z.literal("domain_register"),
    domain: z.string().min(3).max(253),
    years: z.number().int().min(1).max(10),
  }),
  z.object({
    type: z.literal("domain_transfer"),
    domain: z.string().min(3).max(253),
    authCode: z.string().max(128).default(""),
  }),
]);

export type CartItemInput = z.infer<typeof cartItemSchema>;

export const cartSchema = z.array(cartItemSchema).min(1, "Your cart is empty").max(20, "Too many items in one order");

export const customerSchema = z.object({
  name: z.string().trim().min(2, "Enter your full name").max(120),
  email: z.string().trim().toLowerCase().email("Enter a valid email address").max(200),
  phone: z
    .string()
    .trim()
    .regex(/^\+?[0-9 ()-]{7,20}$/, "Enter a valid phone number"),
  company: z.string().trim().max(120).optional().or(z.literal("")),
  address: z.string().trim().min(3, "Enter your street address").max(200),
  city: z.string().trim().min(2, "Enter your city").max(80),
  state: z.string().trim().min(2, "Enter your state or region").max(80),
  postalCode: z.string().trim().max(20).optional().or(z.literal("")),
  country: z
    .string()
    .trim()
    .toUpperCase()
    .regex(/^[A-Z]{2}$/, "Choose a country"),
  acceptTerms: z.literal(true, { message: "Please accept the terms of service" }),
});

export type CustomerInput = z.infer<typeof customerSchema>;

export const checkoutSchema = z.object({ items: cartSchema, customer: customerSchema });
