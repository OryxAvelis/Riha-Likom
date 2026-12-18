import { createClient } from "@/lib/supabase/server";
import { InventoryAdjustmentForm } from "@/components/admin/AdminForms";

type InventoryVariant = {
  id: string;
  product_id: string;
  sku: string;
  stock_quantity: number;
  is_active: boolean;
};

function isInventoryVariant(value: unknown): value is InventoryVariant {
  if (typeof value !== "object" || value === null) return false;
  return (
    "id" in value &&
    typeof value.id === "string" &&
    "product_id" in value &&
    typeof value.product_id === "string" &&
    "sku" in value &&
    typeof value.sku === "string" &&
    "stock_quantity" in value &&
    typeof value.stock_quantity === "number" &&
    "is_active" in value &&
    typeof value.is_active === "boolean"
  );
}

export default async function AdminInventoryPage() {
  const supabase = await createClient();
  const { data: inventory, error } = await supabase.rpc("admin_list_inventory");
  const variants = Array.isArray(inventory) ? inventory.filter(isInventoryVariant) : [];
  const { data: products, error: productsError } = await supabase
    .from("products")
    .select("id, name");
  const productNames = new Map(
    (products ?? []).map((product) => [product.id, product.name])
  );

  return (
    <>
      <header className="admin-page-header">
        <div>
          <p>Stock</p>
          <h1>Inventaire</h1>
        </div>
      </header>
      {error || productsError || variants.length !== (inventory?.length ?? 0) ? (
        <section className="admin-placeholder" role="alert"><p>Impossible de charger l’inventaire.</p></section>
      ) : (
        <div className="admin-table-wrap">
          <table className="admin-table">
            <thead><tr><th>Produit</th><th>SKU</th><th>Stock</th><th>Statut</th><th>Ajustement</th></tr></thead>
            <tbody>
              {(variants ?? []).map((variant) => (
                <tr key={variant.id}>
                  <td>{productNames.get(variant.product_id) ?? "—"}</td>
                  <td>{variant.sku}</td>
                  <td>{variant.stock_quantity}</td>
                  <td>{variant.is_active ? "Actif" : "Archivé"}</td>
                  <td><InventoryAdjustmentForm variantId={variant.id} /></td>
                </tr>
              ))}
              {variants?.length === 0 ? (
                <tr><td colSpan={5}>Aucune variation de produit.</td></tr>
              ) : null}
            </tbody>
          </table>
        </div>
      )}
    </>
  );
}
