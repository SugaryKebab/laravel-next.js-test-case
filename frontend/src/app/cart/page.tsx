"use client";

import { useRouter } from "next/navigation";
import { useEffect, useState } from "react";
import { api } from "@/lib/api";
import { RequireAuth } from "@/components/RequireAuth";
import type { Cart, Currency } from "@/lib/types";

export default function CartPage() {
  return (
    <RequireAuth>
      <CartView />
    </RequireAuth>
  );
}

function CartView() {
  const router = useRouter();
  const [cart, setCart] = useState<Cart | null>(null);
  const [loading, setLoading] = useState(true);
  const [busy, setBusy] = useState<number | null>(null);
  const [err, setErr] = useState<string | null>(null);
  const [currency, setCurrency] = useState<Currency>("TRY");

  async function load() {
    setLoading(true);
    try {
      const c = await api<Cart>("/api/cart");
      setCart(c);
    } finally {
      setLoading(false);
    }
  }

  useEffect(() => {
    load();
  }, []);

  async function setQty(itemId: number, quantity: number) {
    setBusy(itemId);
    setErr(null);
    try {
      const c = await api<Cart>(`/api/cart/items/${itemId}`, {
        method: "PATCH",
        body: { quantity },
      });
      setCart(c);
    } catch (e) {
      setErr(e instanceof Error ? e.message : "Hata");
    } finally {
      setBusy(null);
    }
  }

  async function removeItem(itemId: number) {
    setBusy(itemId);
    try {
      const c = await api<Cart>(`/api/cart/items/${itemId}`, { method: "DELETE" });
      setCart(c);
    } finally {
      setBusy(null);
    }
  }

  async function clearCart() {
    if (!confirm("Sepeti tamamen bosaltmak istiyor musun?")) return;
    await api("/api/cart", { method: "DELETE" });
    await load();
  }

  async function createOrder() {
    setBusy(-1);
    setErr(null);
    try {
      await api("/api/orders", { method: "POST", body: { currency } });
      router.push("/orders");
    } catch (e) {
      setErr(e instanceof Error ? e.message : "Siparis olusturulamadi");
    } finally {
      setBusy(null);
    }
  }

  if (loading) {
    return <div className="text-center py-12 text-slate-400">Yukleniyor...</div>;
  }

  const empty = !cart || cart.items.length === 0;

  return (
    <div>
      <div className="flex items-center justify-between mb-6">
        <h1 className="text-2xl font-bold text-slate-900">Sepetim</h1>
        {!empty && (
          <button onClick={clearCart} className="btn-ghost text-sm text-red-600 hover:bg-red-50">
            Sepeti Bosalt
          </button>
        )}
      </div>

      {empty ? (
        <div className="card p-12 text-center text-slate-500">
          Sepetin bos.{" "}
          <button onClick={() => router.push("/")} className="text-brand hover:underline">
            Urunlere git
          </button>
        </div>
      ) : (
        <div className="grid lg:grid-cols-3 gap-6">
          <div className="lg:col-span-2 card divide-y divide-slate-200">
            {cart!.items.map((it) => (
              <div key={it.id} className="p-4 flex items-center gap-4">
                <div className="flex-1 min-w-0">
                  <div className="font-medium text-slate-900">{it.name}</div>
                  <div className="text-sm text-slate-500">
                    {it.unit_price.toLocaleString("tr-TR")} TRY / adet
                  </div>
                </div>

                <div className="flex items-center gap-1">
                  <button
                    onClick={() => setQty(it.id, it.quantity - 1)}
                    disabled={busy === it.id || it.quantity <= 1}
                    className="w-8 h-8 rounded-md border border-slate-300 hover:bg-slate-100 disabled:opacity-40"
                  >
                    −
                  </button>
                  <span className="w-10 text-center font-medium">{it.quantity}</span>
                  <button
                    onClick={() => setQty(it.id, it.quantity + 1)}
                    disabled={busy === it.id}
                    className="w-8 h-8 rounded-md border border-slate-300 hover:bg-slate-100 disabled:opacity-40"
                  >
                    +
                  </button>
                </div>

                <div className="w-24 text-right font-semibold text-slate-900">
                  {it.subtotal.toLocaleString("tr-TR")} TRY
                </div>

                <button
                  onClick={() => removeItem(it.id)}
                  disabled={busy === it.id}
                  className="text-red-600 hover:bg-red-50 rounded p-2"
                  title="Cikar"
                >
                  ✕
                </button>
              </div>
            ))}
          </div>

          <div className="card p-5 h-fit space-y-4">
            <div>
              <div className="flex justify-between text-sm text-slate-600 mb-1">
                <span>Toplam (TRY)</span>
                <span className="font-semibold text-slate-900">
                  {cart!.total.toLocaleString("tr-TR")}
                </span>
              </div>
              {(["USD", "EUR"] as Currency[]).map((c) => (
                <div key={c} className="flex justify-between text-xs text-slate-400">
                  <span>{c}</span>
                  <span>{cart!.currencies[c]?.toLocaleString("tr-TR")}</span>
                </div>
              ))}
            </div>

            <div>
              <label className="label">Siparis para birimi</label>
              <select
                value={currency}
                onChange={(e) => setCurrency(e.target.value as Currency)}
                className="input"
              >
                {(["TRY", "USD", "EUR"] as Currency[]).map((c) => (
                  <option key={c} value={c}>{c}</option>
                ))}
              </select>
            </div>

            {err && (
              <div className="rounded-md bg-red-50 border border-red-200 p-3 text-sm text-red-700">
                {err}
              </div>
            )}

            <button
              onClick={createOrder}
              disabled={busy === -1}
              className="btn-primary w-full"
            >
              {busy === -1 ? "Olusturuluyor..." : "Siparisi Tamamla"}
            </button>
          </div>
        </div>
      )}
    </div>
  );
}
