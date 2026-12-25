import Link from "next/link";
import { notFound } from "next/navigation";
import { ProductForm } from "@/components/admin/ProductForm";
import { Flash, PageTitle } from "@/components/admin/ui";
import { getProduct } from "@/lib/catalog";
import { env } from "@/lib/env";
import { deleteProduct } from "../../actions";

export default async function EditProduct({ params, searchParams }: PageProps<"/admin/products/[id]">) {
  const { id } = await params;
  const sp = await searchParams;
  const isNew = id === "new";
  const product = isNew ? null : await getProduct(id);
  if (!isNew && !product) notFound();
  return (
    <>
      <Link href="/admin/products" className="text-sm text-muted hover:text-fg">
        ← Hosting plans
      </Link>
      <div className="mt-3">
        <PageTitle title={isNew ? "New plan" : product!.name} />
      </div>
      <Flash message={typeof sp.err === "string" ? sp.err : null} tone="error" />
      <ProductForm product={product} currency={env.STORE_CURRENCY} />
      {product && (
        <form action={deleteProduct} className="mt-12 border-t border-line pt-6">
          <input type="hidden" name="id" value={product.id} />
          <p className="text-sm text-muted">To stop selling a plan without losing it, untick “On sale” instead.</p>
          <button className="mt-3 rounded-xl border border-danger/40 px-4 py-2 text-sm text-danger hover:bg-danger/10">Delete plan</button>
        </form>
      )}
    </>
  );
}
