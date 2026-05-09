"use client";

import Link from "next/link";
import { useRouter } from "next/navigation";
import { useEffect, useState } from "react";
import { useAuth } from "@/lib/AuthContext";

export default function RegisterPage() {
  const { user, loading, register } = useAuth();
  const router = useRouter();
  const [name, setName] = useState("");
  const [email, setEmail] = useState("");
  const [password, setPassword] = useState("");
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
      await register(name, email, password);
    } catch (e) {
      setErr(e instanceof Error ? e.message : "Kayit basarisiz");
    } finally {
      setSubmitting(false);
    }
  }

  return (
    <div className="min-h-screen flex items-center justify-center -my-8 px-4">
      <div className="card w-full max-w-md p-8">
        <h1 className="text-2xl font-bold text-slate-900 mb-1">Kayit Ol</h1>
        <p className="text-sm text-slate-500 mb-6">
          Yeni hesap olustur — varsayilan rol <code>user</code>.
        </p>

        <form onSubmit={onSubmit} className="space-y-4">
          <div>
            <label className="label">Ad Soyad</label>
            <input
              type="text"
              required
              value={name}
              onChange={(e) => setName(e.target.value)}
              className="input"
              autoComplete="name"
            />
          </div>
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
            <label className="label">Sifre (en az 6 karakter)</label>
            <input
              type="password"
              required
              minLength={6}
              value={password}
              onChange={(e) => setPassword(e.target.value)}
              className="input"
              autoComplete="new-password"
            />
          </div>

          {err && (
            <div className="rounded-md bg-red-50 border border-red-200 p-3 text-sm text-red-700">
              {err}
            </div>
          )}

          <button type="submit" disabled={submitting} className="btn-primary w-full">
            {submitting ? "Kayit olunuyor..." : "Kayit Ol"}
          </button>
        </form>

        <p className="text-center text-sm text-slate-600 mt-6">
          Zaten hesabin var mi?{" "}
          <Link href="/login" className="text-brand hover:underline font-medium">
            Giris yap
          </Link>
        </p>
      </div>
    </div>
  );
}
