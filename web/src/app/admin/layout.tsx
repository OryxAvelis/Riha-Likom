import { redirect } from "next/navigation";
import { createClient } from "@/lib/supabase/server";
import SignOutButton from "@/components/admin/SignOutButton";
import AdminNavigation from "@/components/admin/AdminNavigation";

export default async function AdminLayout({
  children,
}: Readonly<{ children: React.ReactNode }>) {
  const supabaseUrl = process.env.NEXT_PUBLIC_SUPABASE_URL;
  const supabaseAnonKey = process.env.NEXT_PUBLIC_SUPABASE_ANON_KEY;
  if (!supabaseUrl || !supabaseAnonKey) redirect("/login?setup=supabase");

  const supabase = await createClient();
  const {
    data: { user },
  } = await supabase.auth.getUser();
  if (!user) redirect("/login");

  const { data: profile, error: profileError } = await supabase
    .from("admin_profiles")
    .select("display_name, role")
    .eq("id", user.id)
    .maybeSingle();
  if (profileError) {
    console.error("Admin profile lookup failed:", profileError.message);
    redirect("/login?error=profile");
  }
  if (!profile || !["admin", "owner"].includes(profile.role)) {
    redirect("/login?error=unauthorized");
  }

  return (
    <main className="admin-shell">
      <aside className="admin-sidebar">
        <a className="admin-brand" href="/admin">
          <span>Riha</span> <strong>Like</strong>
        </a>
        <AdminNavigation />
        <div className="admin-user">
          <span>{profile.display_name}</span>
          <small>{profile.role}</small>
          <SignOutButton />
        </div>
      </aside>
      <a className="skip-link" href="#admin-main">Aller au contenu</a>
      <section className="admin-content" id="admin-main">{children}</section>
    </main>
  );
}
