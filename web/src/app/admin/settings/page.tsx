import { createClient } from "@/lib/supabase/server";
import { SettingEditForm } from "@/components/admin/AdminForms";

const settings = [
  { key: "storeName", label: "Nom de la boutique", type: "text" as const },
  { key: "currency", label: "Devise", type: "text" as const },
  { key: "deliveryFeeCents", label: "Frais de livraison (centimes)", type: "number" as const },
  { key: "freeDeliveryThresholdCents", label: "Seuil de livraison gratuite (centimes)", type: "number" as const },
  { key: "lowStockThreshold", label: "Seuil de stock faible", type: "number" as const },
  { key: "supportEmail", label: "E-mail du service client", type: "email" as const },
  { key: "supportPhone", label: "Téléphone du service client", type: "text" as const },
  { key: "whatsappNumber", label: "Numéro WhatsApp", type: "text" as const },
];

function displaySetting(value: unknown) {
  if (value === null || value === undefined) return "";
  return String(value);
}

export default async function AdminSettingsPage() {
  const supabase = await createClient();
  const { data: rows, error } = await supabase
    .from("site_settings")
    .select("key, value")
    .in("key", settings.map((setting) => setting.key));
  const values = new Map((rows ?? []).map((row) => [row.key, row.value]));

  return (
    <>
      <header className="admin-page-header">
        <div>
          <p>Boutique</p>
          <h1>Paramètres</h1>
        </div>
      </header>
      {error ? (
        <section className="admin-placeholder" role="alert">
          <p>Impossible de charger les paramètres de la boutique.</p>
        </section>
      ) : (
        <div className="admin-settings-list">
          {settings.map((setting) => (
            <section className="admin-setting" key={setting.key}>
              <div>
                <h2>{setting.label}</h2>
                <p>{values.has(setting.key) ? "Valeur actuelle" : "Non configuré"}</p>
              </div>
              <SettingEditForm
                settingKey={setting.key}
                value={displaySetting(values.get(setting.key))}
                type={setting.type}
              />
            </section>
          ))}
        </div>
      )}
    </>
  );
}
