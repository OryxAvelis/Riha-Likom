import { createClient } from "@/lib/supabase/server";

export default async function AdminDashboardPage() {
  const supabase = await createClient();
  const [products, orders, pendingOrders] = await Promise.all([
    supabase
      .from("products")
      .select("id", { count: "exact", head: true })
      .eq("is_active", true),
    supabase
      .from("orders")
      .select("id", { count: "exact", head: true }),
    supabase
      .from("orders")
      .select("id", { count: "exact", head: true })
      .in("status", ["pending_confirmation", "confirmed", "processing"]),
  ]);

  const loadError = products.error ?? orders.error ?? pendingOrders.error;
  return (
    <>
      <header className="admin-page-header">
        <div>
          <p>Administration</p>
          <h1>Vue d’ensemble</h1>
        </div>
      </header>
      {loadError ? (
        <section className="admin-placeholder" role="alert">
          <h2>Tableau de bord indisponible</h2>
          <p>Les données n’ont pas pu être chargées. Vérifiez la connexion à Supabase et réessayez.</p>
        </section>
      ) : (
        <>
          <div className="admin-stats">
            <article>
              <span>Produits actifs</span>
              <strong>{products.count ?? 0}</strong>
            </article>
            <article>
              <span>Commandes</span>
              <strong>{orders.count ?? 0}</strong>
            </article>
            <article>
              <span>À traiter</span>
              <strong>{pendingOrders.count ?? 0}</strong>
            </article>
          </div>
          <nav className="admin-shortcuts" aria-label="Raccourcis d’administration">
            <a href="/admin/orders">Gérer les commandes <span aria-hidden="true">→</span></a>
            <a href="/admin/inventory">Ajuster le stock <span aria-hidden="true">→</span></a>
            <a href="/admin/products">Gérer le catalogue <span aria-hidden="true">→</span></a>
          </nav>
        </>
      )}
    </>
  );
}
