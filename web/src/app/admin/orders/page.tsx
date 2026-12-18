import { createClient } from "@/lib/supabase/server";
import { OrderUpdateForm } from "@/components/admin/AdminForms";

export default async function AdminOrdersPage() {
  const supabase = await createClient();
  const { data: orders, error } = await supabase
    .from("orders")
    .select("id, reference, customer_name, status, payment_status, grand_total, created_at")
    .order("created_at", { ascending: false })
    .limit(100);

  return (
    <>
      <header className="admin-page-header">
        <div>
          <p>Ventes</p>
          <h1>Commandes</h1>
        </div>
      </header>
      {error ? (
        <section className="admin-placeholder"><p>Impossible de charger les commandes.</p></section>
      ) : (
        <div className="admin-table-wrap">
          <table className="admin-table">
            <thead>
              <tr><th>Référence</th><th>Client</th><th>Date</th><th>Total</th><th>Mettre à jour</th></tr>
            </thead>
            <tbody>
              {(orders ?? []).map((order) => (
                <tr key={order.id}>
                  <td>{order.reference}</td>
                  <td>{order.customer_name}</td>
                  <td>{new Intl.DateTimeFormat("fr-MA", { dateStyle: "medium", timeStyle: "short" }).format(new Date(order.created_at))}</td>
                  <td>{new Intl.NumberFormat("fr-MA", { style: "currency", currency: "MAD" }).format(order.grand_total / 100)}</td>
                  <td>
                    <OrderUpdateForm
                      orderId={order.id}
                      status={order.status}
                      paymentStatus={order.payment_status}
                    />
                  </td>
                </tr>
              ))}
              {orders?.length === 0 ? (
                <tr><td colSpan={5}>Aucune commande pour le moment.</td></tr>
              ) : null}
            </tbody>
          </table>
        </div>
      )}
    </>
  );
}
