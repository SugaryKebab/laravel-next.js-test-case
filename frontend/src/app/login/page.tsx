"use client";

import Link from "next/link";
import { useRouter } from "next/navigation";
import { useEffect, useState } from "react";
import { useAuth } from "@/lib/AuthContext";

export default function LoginPage() {
  const { user, loading, login } = useAuth();
  const router = useRouter();
  const [email, setEmail] = useState("demo@example.com");
  const [password, setPassword] = useState("sifre123");
  const [err, setErr] = useState<string | null>(null);
  const [submitting, setSubmitting] = useState(false);

  useEffect(() => {
    if (!loading && user) router.replace("/");
  }, [user, loading, router]);

  async function onSubmit(e: React.FormEvent) {
    e.preventDefault();
    setErr(null);
    setSubmitting(true);
    try {
      await login(email, password);
    } catch (e) {
      setErr(e instanceof Error ? e.message : "Giris basarisiz");
    } finally {
      setSubmitting(false);
    }
  }

  return (
    <div className="min-h-screen flex items-center justify-center -my-8 px-4">
      <div className="card w-full max-w-md p-8">
        <h1 className="text-2xl font-bold text-slate-900 mb-1">Giris Yap</h1>
        <p className="text-sm text-slate-500 mb-6">
          Demo: <code>demo@example.com</code> / <code>sifre123</code>{" "}
          <span className="text-slate-400">veya</span>{" "}
          <code>admin@example.com</code>
        </p>

        <form onSubmit={onSubmit} className="space-y-4">
          <div>
            <label className="label">E-posta</label>
            <input
              type="email"
              required
              value={email}
              onChange={(e) => setEmail(e.target.value)}
              className="input"
              autoComplete="email"
            />
          </div>
          <div>
            <label className="label">Sifre</label>
            <input
              type="password"
              required
              value={password}
              onChange={(e) => setPassword(e.target.value)}
              className="input"
              autoComplete="current-password"
            />
          </div>

          {err && (
            <div className="rounded-md bg-red-50 border border-red-200 p-3 text-sm text-red-700">
              {err}
            </div>
          )}

          <button type="submit" disabled={submitting} className="btn-primary w-full">
            {submitting ? "Giris yapiliyor..." : "Giris Yap"}
          </button>
        </form>

        <p className="text-center text-sm text-slate-600 mt-6">
          Hesabin yok mu?{" "}
          <Link href="/register" className="text-brand hover:underline font-medium">
            Kayit ol
          </Link>
        </p>
      </div>
    </div>
  );
}
