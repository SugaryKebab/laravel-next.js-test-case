"use client";

import { useRouter } from "next/navigation";
import { useEffect, type ReactNode } from "react";
import { useAuth } from "@/lib/AuthContext";

export function RequireAuth({
  children,
  adminOnly = false,
}: {
  children: ReactNode;
  adminOnly?: boolean;
}) {
  const { user, loading } = useAuth();
  const router = useRouter();

  useEffect(() => {
    if (loading) return;
    if (!user) router.replace("/login");
    else if (adminOnly && user.role !== "admin") router.replace("/");
  }, [user, loading, adminOnly, router]);

  if (loading) {
    return (
      <div className="flex justify-center py-12 text-slate-400 text-sm">
        Yukleniyor...
      </div>
    );
  }

  if (!user || (adminOnly && user.role !== "admin")) return null;

  return <>{children}</>;
}
