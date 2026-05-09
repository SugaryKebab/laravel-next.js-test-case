"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";
import { useAuth } from "@/lib/AuthContext";

export function Header() {
  const { user, loading, logout } = useAuth();
  const pathname = usePathname();

  // Login/register sayfalarinda header gosterme
  if (pathname === "/login" || pathname === "/register") return null;

  return (
    <header className="bg-white border-b border-slate-200 sticky top-0 z-10">
      <div className="max-w-6xl mx-auto px-4 h-14 flex items-center justify-between">
        <Link href="/" className="text-lg font-semibold text-brand">
          E-Ticaret
        </Link>

        <nav className="flex items-center gap-1">
          {user && (
            <>
              <NavLink href="/" label="Urunler" />
              <NavLink href="/cart" label="Sepet" />
              <NavLink href="/orders" label="Siparislerim" />
              {user.role === "admin" && <NavLink href="/admin" label="Admin" />}
            </>
          )}
        </nav>

        <div className="flex items-center gap-3">
          {loading ? (
            <span className="text-xs text-slate-400">Yukleniyor...</span>
          ) : user ? (
            <>
              <span className="text-sm text-slate-600 hidden sm:inline">
                {user.name}{" "}
                <span className={`ml-1 inline-block px-1.5 py-0.5 text-xs rounded ${
                  user.role === "admin"
                    ? "bg-amber-100 text-amber-800"
                    : "bg-slate-100 text-slate-600"
                }`}>
                  {user.role}
                </span>
              </span>
              <button onClick={logout} className="btn-ghost text-sm">
                Cikis
              </button>
            </>
          ) : (
            <Link href="/login" className="btn-primary text-sm">
              Giris
            </Link>
          )}
        </div>
      </div>
    </header>
  );
}

function NavLink({ href, label }: { href: string; label: string }) {
  const pathname = usePathname();
  const active = pathname === href;
  return (
    <Link
      href={href}
      className={`px-3 py-1.5 rounded-md text-sm font-medium transition-colors ${
        active
          ? "bg-brand/10 text-brand"
          : "text-slate-600 hover:bg-slate-100"
      }`}
    >
      {label}
    </Link>
  );
}
