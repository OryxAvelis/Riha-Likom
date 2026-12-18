"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";

const links = [
  { href: "/admin", label: "Vue d’ensemble" },
  { href: "/admin/products", label: "Produits" },
  { href: "/admin/orders", label: "Commandes" },
  { href: "/admin/inventory", label: "Inventaire" },
  { href: "/admin/settings", label: "Paramètres" },
];

export default function AdminNavigation() {
  const pathname = usePathname();
  return (
    <nav aria-label="Administration">
      {links.map(({ href, label }) => (
        <Link
          href={href}
          key={href}
          aria-current={pathname === href ? "page" : undefined}
        >
          {label}
        </Link>
      ))}
    </nav>
  );
}
