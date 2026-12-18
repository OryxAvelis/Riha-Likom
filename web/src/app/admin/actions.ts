"use server";

import { revalidatePath } from "next/cache";
import { createClient } from "@/lib/supabase/server";

export type AdminActionState = {
  error?: string;
  success?: string;
};

async function getAdminClient() {
  if (
    !process.env.NEXT_PUBLIC_SUPABASE_URL ||
    !process.env.NEXT_PUBLIC_SUPABASE_ANON_KEY
  ) {
    return null;
  }

  const supabase = await createClient();
  const {
    data: { user },
    error: userError,
  } = await supabase.auth.getUser();
  if (userError || !user) return null;

  const { data: profile, error: profileError } = await supabase
    .from("admin_profiles")
    .select("role")
    .eq("id", user.id)
    .maybeSingle();
  if (profileError || !profile || !["admin", "owner"].includes(profile.role)) {
    return null;
  }

  return { supabase, user };
}

function validUuid(value: string) {
  return /^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i.test(
    value
  );
}

export async function updateProductAction(
  _previousState: AdminActionState,
  formData: FormData
): Promise<AdminActionState> {
  const admin = await getAdminClient();
  if (!admin) return { error: "Votre session administrateur n’est plus valide." };

  const productId = String(formData.get("productId") ?? "");
  const active = formData.get("active") === "true";
  if (!validUuid(productId)) return { error: "Produit invalide." };

  const { error } = await admin.supabase
    .from("products")
    .update({
      is_active: active,
      deleted_at: active ? null : new Date().toISOString(),
    })
    .eq("id", productId);
  if (error) {
    console.error("Product status update failed:", error.message);
    return { error: "Impossible de modifier le statut du produit." };
  }

  revalidatePath("/admin");
  revalidatePath("/admin/products");
  return { success: active ? "Produit réactivé." : "Produit archivé." };
}

const orderStatuses = [
  "pending_confirmation",
  "confirmed",
  "processing",
  "shipped",
  "delivered",
  "cancelled",
  "returned",
] as const;
const paymentStatuses = [
  "pending_collection",
  "collected",
  "cancelled",
  "refunded",
] as const;

export async function updateOrderAction(
  _previousState: AdminActionState,
  formData: FormData
): Promise<AdminActionState> {
  const admin = await getAdminClient();
  if (!admin) return { error: "Votre session administrateur n’est plus valide." };

  const orderId = String(formData.get("orderId") ?? "");
  const status = String(formData.get("status") ?? "");
  const paymentStatus = String(formData.get("paymentStatus") ?? "");
  if (
    !validUuid(orderId) ||
    !orderStatuses.includes(status as (typeof orderStatuses)[number]) ||
    !paymentStatuses.includes(paymentStatus as (typeof paymentStatuses)[number])
  ) {
    return { error: "Les informations de commande sont invalides." };
  }

  const { error } = await admin.supabase.rpc("admin_set_order_status", {
    p_order_id: orderId,
    p_status: status,
    p_payment_status: paymentStatus,
  });
  if (error) {
    console.error("Order update failed:", error.message);
    return {
      error: "Impossible d’enregistrer ce changement. Vérifiez le statut actuel de la commande.",
    };
  }

  revalidatePath("/admin");
  revalidatePath("/admin/orders");
  revalidatePath("/admin/inventory");
  return { success: "Commande mise à jour." };
}

export async function adjustInventoryAction(
  _previousState: AdminActionState,
  formData: FormData
): Promise<AdminActionState> {
  const admin = await getAdminClient();
  if (!admin) return { error: "Votre session administrateur n’est plus valide." };

  const variantId = String(formData.get("variantId") ?? "");
  const quantityChange = Number(formData.get("quantityChange"));
  const note = String(formData.get("note") ?? "").trim();
  if (
    !validUuid(variantId) ||
    !Number.isSafeInteger(quantityChange) ||
    quantityChange === 0 ||
    note.length < 1 ||
    note.length > 500
  ) {
    return { error: "Saisissez un ajustement entier et un motif valide." };
  }

  const { error } = await admin.supabase.rpc("admin_adjust_inventory", {
    p_variant_id: variantId,
    p_quantity_change: quantityChange,
    p_note: note,
  });
  if (error) {
    console.error("Inventory adjustment failed:", error.message);
    return {
      error: "Impossible d’ajuster le stock. Vérifiez qu’il ne deviendra pas négatif.",
    };
  }

  revalidatePath("/admin/inventory");
  return { success: "Stock ajusté et mouvement enregistré." };
}

const settingValidators: Record<string, (value: unknown) => boolean> = {
  storeName: (value) => typeof value === "string" && value.trim().length <= 120,
  currency: (value) => value === "MAD",
  deliveryFeeCents: (value) =>
    Number.isSafeInteger(value) && Number(value) >= 0,
  freeDeliveryThresholdCents: (value) =>
    value === null || (Number.isSafeInteger(value) && Number(value) >= 0),
  lowStockThreshold: (value) =>
    Number.isSafeInteger(value) && Number(value) >= 0,
  supportEmail: (value) => typeof value === "string" && value.length <= 254,
  supportPhone: (value) => typeof value === "string" && value.length <= 32,
  whatsappNumber: (value) => typeof value === "string" && value.length <= 32,
};

export async function updateSettingAction(
  _previousState: AdminActionState,
  formData: FormData
): Promise<AdminActionState> {
  const admin = await getAdminClient();
  if (!admin) return { error: "Votre session administrateur n’est plus valide." };

  const key = String(formData.get("key") ?? "");
  const rawValue = String(formData.get("value") ?? "");
  const validate = settingValidators[key];
  if (!validate) return { error: "Paramètre non autorisé." };

  const numericKeys = new Set([
    "deliveryFeeCents",
    "freeDeliveryThresholdCents",
    "lowStockThreshold",
  ]);
  if (
    numericKeys.has(key) &&
    key !== "freeDeliveryThresholdCents" &&
    rawValue.trim() === ""
  ) {
    return { error: "Saisissez une valeur numérique." };
  }
  const value: string | number | null =
    key === "freeDeliveryThresholdCents" && rawValue.trim() === ""
      ? null
      : numericKeys.has(key)
        ? Number(rawValue)
        : rawValue.trim();
  if (!validate(value)) return { error: "La valeur ne respecte pas le format attendu." };

  const { error } = await admin.supabase.from("site_settings").upsert(
    { key, value, updated_by: admin.user.id },
    { onConflict: "key" }
  );
  if (error) {
    console.error("Site setting update failed:", error.message);
    return { error: "Impossible d’enregistrer ce paramètre." };
  }

  revalidatePath("/admin/settings");
  revalidatePath("/");
  return { success: "Paramètre enregistré." };
}
