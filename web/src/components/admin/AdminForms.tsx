"use client";

import { useActionState } from "react";
import {
  adjustInventoryAction,
  updateOrderAction,
  updateProductAction,
  updateSettingAction,
  type AdminActionState,
} from "@/app/admin/actions";

function ActionFeedback({ state }: { state: AdminActionState }) {
  if (!state.error && !state.success) return null;
  return (
    <p
      className={state.error ? "admin-form-error" : "admin-form-success"}
      role={state.error ? "alert" : "status"}
      aria-live="polite"
    >
      {state.error ?? state.success}
    </p>
  );
}

export function ProductStatusForm({
  productId,
  isActive,
}: {
  productId: string;
  isActive: boolean;
}) {
  const [state, action, pending] = useActionState(updateProductAction, {});
  return (
    <form action={action} className="admin-inline-form">
      <input type="hidden" name="productId" value={productId} />
      <input type="hidden" name="active" value={String(!isActive)} />
      <button className="admin-action-button" type="submit" disabled={pending}>
        {pending ? "Enregistrement…" : isActive ? "Archiver" : "Réactiver"}
      </button>
      <ActionFeedback state={state} />
    </form>
  );
}

const orderStatusOptions = [
  ["pending_confirmation", "À confirmer"],
  ["confirmed", "Confirmée"],
  ["processing", "En préparation"],
  ["shipped", "Expédiée"],
  ["delivered", "Livrée"],
  ["cancelled", "Annulée"],
  ["returned", "Retournée"],
];

const paymentStatusOptions = [
  ["pending_collection", "À percevoir"],
  ["collected", "Perçu"],
  ["cancelled", "Annulé"],
  ["refunded", "Remboursé"],
];

export function OrderUpdateForm({
  orderId,
  status,
  paymentStatus,
}: {
  orderId: string;
  status: string;
  paymentStatus: string;
}) {
  const [state, action, pending] = useActionState(updateOrderAction, {});
  return (
    <form action={action} className="admin-row-form">
      <input type="hidden" name="orderId" value={orderId} />
      <label>
        <span className="sr-only">Statut de la commande</span>
        <select name="status" defaultValue={status} aria-label="Statut de la commande">
          {orderStatusOptions.map(([value, label]) => (
            <option key={value} value={value}>{label}</option>
          ))}
        </select>
      </label>
      <label>
        <span className="sr-only">Statut du paiement</span>
        <select name="paymentStatus" defaultValue={paymentStatus} aria-label="Statut du paiement">
          {paymentStatusOptions.map(([value, label]) => (
            <option key={value} value={value}>{label}</option>
          ))}
        </select>
      </label>
      <button className="admin-action-button" type="submit" disabled={pending}>
        {pending ? "…" : "Enregistrer"}
      </button>
      <ActionFeedback state={state} />
    </form>
  );
}

export function InventoryAdjustmentForm({
  variantId,
}: {
  variantId: string;
}) {
  const [state, action, pending] = useActionState(adjustInventoryAction, {});
  return (
    <form action={action} className="admin-row-form">
      <input type="hidden" name="variantId" value={variantId} />
      <label>
        <span className="sr-only">Variation du stock</span>
        <input
          name="quantityChange"
          type="number"
          step="1"
          required
          aria-label="Variation du stock"
          placeholder="+/-"
        />
      </label>
      <label>
        <span className="sr-only">Motif de l’ajustement</span>
        <input
          name="note"
          type="text"
          maxLength={500}
          required
          aria-label="Motif de l’ajustement"
          placeholder="Motif"
        />
      </label>
      <button className="admin-action-button" type="submit" disabled={pending}>
        {pending ? "…" : "Ajuster"}
      </button>
      <ActionFeedback state={state} />
    </form>
  );
}

export function SettingEditForm({
  settingKey,
  value,
  type,
}: {
  settingKey: string;
  value: string;
  type: "text" | "number" | "email";
}) {
  const [state, action, pending] = useActionState(updateSettingAction, {});
  return (
    <form action={action} className="admin-row-form admin-setting-form">
      <input type="hidden" name="key" value={settingKey} />
      <label>
        <span className="sr-only">Nouvelle valeur</span>
        <input
          name="value"
          type={type}
          defaultValue={value}
          maxLength={254}
          required={![
            "freeDeliveryThresholdCents",
            "supportEmail",
            "supportPhone",
            "whatsappNumber",
          ].includes(settingKey)}
          aria-label={`Valeur du paramètre ${settingKey}`}
        />
      </label>
      <button className="admin-action-button" type="submit" disabled={pending}>
        {pending ? "…" : "Enregistrer"}
      </button>
      <ActionFeedback state={state} />
    </form>
  );
}
