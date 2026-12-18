import { createClient } from "@/lib/supabase/server";
import { ProductStatusForm } from "@/components/admin/AdminForms";

export default async function AdminProductsPage() {
  const supabase = await createClient();
  const { data: products, error } = await supabase
    .from("products")
    .select("id, name, slug, is_active, is_featured, brand_id")
    .order("name");
  const { data: brands, error: brandsError } = await supabase
    .from("brands")
    .select("id, name");
  const brandNames = new Map(
    (brands ?? []).map((brand) => [brand.id, brand.name])
  );

  return (
    <>
      <header className="admin-page-header">
        <div>
          <p>Catalogue</p>
          <h1>Produits</h1>
        </div>
      </header>
      {error || brandsError ? (
        <section className="admin-placeholder" role="alert"><p>Impossible de charger le catalogue.</p></section>
      ) : (
        <div className="admin-table-wrap">
          <table className="admin-table">
            <thead>
              <tr><th>Produit</th><th>Marque</th><th>Statut</th><th>Vedette</th><th>Action</th></tr>
            </thead>
            <tbody>
              {(products ?? []).map((product) => (
                <tr key={product.id}>
                  <td>{product.name}<small>{product.slug}</small></td>
                  <td>{brandNames.get(product.brand_id) ?? "—"}</td>
                  <td>{product.is_active ? "Actif" : "Archivé"}</td>
                  <td>{product.is_featured ? "Oui" : "Non"}</td>
                  <td><ProductStatusForm productId={product.id} isActive={product.is_active} /></td>
                </tr>
              ))}
              {products?.length === 0 ? (
                <tr><td colSpan={5}>Aucun produit dans le catalogue.</td></tr>
              ) : null}
            </tbody>
          </table>
        </div>
      )}
    </>
  );
}
