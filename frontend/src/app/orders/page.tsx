"use client";

import { useEffect, useState } from "react";
import { api } from "@/lib/api";
import { RequireAuth } from "@/components/RequireAuth";
import type { Order, OrderStatus, Paginated } from "@/lib/types";

export default function OrdersPage() {
  return (
    <RequireAuth>
      <Orders />
    </RequireAuth>
  );
}

const STATUS_STYLES: Record<OrderStatus, string> = {
  beklemede:  "bg-amber-100 text-amber-800",
  tamamlandi: "bg-green-100 text-green-800",
  iptal:      "bg-red-100 text-red-700",
};

function Orders() {
  const [orders, setOrders] = useState<Order[]>([]);
  const [loading, setLoading] = useState(true);
  const [busy, setBusy] = useState<number | null>(null);

  async function load() {
    setLoading(true);
    try {
      const res = await api<Paginated<Order>>("/api/orders");
      setOrders(res.data);
    } finally {
      setLoading(false);
    }
  }

  useEffect(() => {
    load();
  }, []);

  async function cancel(id: number) {
    if (!confirm(`#${id} numarali siparisi iptal etmek istiyor musun?`)) return;
    setBusy(id);
    try {
      await api(`/api/orders/${id}`, { method: "DELETE" });
      await load();
    } catch (e) {
      alert(e instanceof Error ? e.message : "Iptal edilemedi");
    } finally {
      setBusy(null);
    }
  }

  if (loading) {
    return <div className="text-center py-12 text-slate-400">Yukleniyor...</div>;
  }

  return (
    <div>
      <h1 className="text-2xl font-bold text-slate-900 mb-6">Siparislerim</h1>

      {orders.length === 0 ? (
        <div className="card p-12 text-center text-slate-500">
          Henuz siparisin yok.
        </div>
      ) : (
        <div className="space-y-3">
          {orders.map((o) => (
            <div key={o.id} className="card p-5">
              <div className="flex items-start justify-between mb-3">
                <div>
                  <div className="flex items-center gap-3">
                    <span className="font-semibold text-slate-900">
                      #{o.id}
                    </span>
                    <span className={`text-xs px-2 py-0.5 rounded-full font-medium ${STATUS_STYLES[o.status]}`}>
                      {o.status}
                    </span>
                  </div>
                  <div className="text-xs text-slate-400 mt-1">
                    {new Date(o.created_at).toLocaleString("tr-TR")}
                  </div>
                </div>
                <div className="text-right">
                  <div className="text-lg font-bold text-slate-900">
                    {Number(o.total_price).toLocaleString("tr-TR")}{" "}
                    <span className="text-sm font-medium text-slate-500">
                      {o.currency}
                    </span>
                  </div>
                </div>
              </div>

              <div className="border-t border-slate-100 pt-3 space-y-1">
                {o.items.map((it) => (
                  <div key={it.id} className="flex justify-between text-sm text-slate-600">
                    <span>
                      {it.product?.name ?? `Urun #${it.product_id}`}{" "}
                      <span className="text-slate-400">x {it.quantity}</span>
                    </span>
                    <span>
                      {(Number(it.unit_price) * it.quantity).toLocaleString("tr-TR")} TRY
                    </span>
                  </div>
                ))}
              </div>

              {o.status === "beklemede" && (
                <div className="mt-4 flex justify-end">
                  <button
                    onClick={() => cancel(o.id)}
                    disabled={busy === o.id}
                    className="btn-ghost text-sm text-red-600 hover:bg-red-50"
                  >
                    {busy === o.id ? "Iptal ediliyor..." : "Siparisi Iptal Et"}
                  </button>
                </div>
              )}
            </div>
          ))}
        </div>
      )}
    </div>
  );
}
