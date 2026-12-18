"use client";

import { useState } from "react";
import { useRouter } from "next/navigation";
import { createClient } from "@/lib/supabase/browser";

export default function SignOutButton() {
  const router = useRouter();
  const [error, setError] = useState("");

  async function signOut() {
    setError("");
    const { error: signOutError } = await createClient().auth.signOut();
    if (signOutError) {
      setError("Impossible de fermer la session. Réessayez.");
      return;
    }
    router.replace("/login");
    router.refresh();
  }

  return (
    <>
      <button className="admin-signout" type="button" onClick={signOut}>
        Déconnexion
      </button>
      {error ? <span className="admin-form-error" role="alert">{error}</span> : null}
    </>
  );
}
