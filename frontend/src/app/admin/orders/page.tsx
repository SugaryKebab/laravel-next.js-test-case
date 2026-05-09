"use client";

import { useEffect, useState } from "react";
import Link from "next/link";
import { api } from "@/lib/api";
import { RequireAuth } from "@/components/RequireAuth";
import type { Order, OrderStatus, Paginated } from "@/lib/types";

export default function AdminOrdersPage() {
  return (
    <RequireAuth adminOnly>
      <AdminOrders />
    </RequireAuth>
  );
}

const STATUS_STYLES: Record<OrderStatus, string> = {
  beklemede:  "bg-amber-100 text-amber-800",
  tamamlandi: "bg-green-100 text-green-800",
  iptal:      "bg-red-100 text-red-700",
};

const STATUS_OPTIONS: OrderStatus[] = ["beklemede", "tamamlandi", "iptal"];

function AdminOrders() {
  const [orders, setOrders] = useState<Order[]>([]);
  const [loading, setLoading] = useState(true);
  const [busy, setBusy] = useState<number | null>(null);
  const [filter, setFilter] = useState<OrderStatus | "all">("all");
  const [err, setErr] = useState<string | null>(null);

  async function load() {
    setLoading(true);
    setErr(null);
    try {
      const res = await api<Paginated<Order>>("/api/orders", {
        query: { per_page: 100 },
      });
      setOrders(res.data);
    } catch (e) {
      setErr(e instanceof Error ? e.message : "Yuklenemedi");
    } finally {
      setLoading(false);
    }
  }

  useEffect(() => {
    load();
  }, []);

  async function changeStatus(id: number, status: OrderStatus) {
    setBusy(id);
    setErr(null);
    try {
      await api(`/api/orders/${id}/status`, {
        method: "PATCH",
        body: { status },
      });
      await load();
    } catch (e) {
      setErr(e instanceof Error ? e.message : "Guncellenemedi");
    } finally {
      setBusy(null);
    }
  }

  const visible = filter === "all" ? orders : orders.filter((o) => o.status === filter);

  return (
    <div>
      <div className="flex items-center justify-between mb-6">
        <div>
          <h1 className="text-2xl font-bold text-slate-900">Admin — Siparis Yonetimi</h1>
          <Link href="/admin" className="text-sm text-brand hover:underline">
            ← Urun yonetimine don
          </Link>
        </div>
        <span className="text-xs px-2 py-1 rounded bg-amber-100 text-amber-800">admin</span>
      </div>

      <div className="card p-4 mb-4 flex flex-wrap items-center gap-2">
        <span className="text-sm text-slate-600 mr-2">Filtre:</span>
        {(["all", ...STATUS_OPTIONS] as const).map((s) => (
          <button
            key={s}
            onClick={() => setFilter(s)}
            className={`text-xs px-3 py-1 rounded-full font-medium transition ${
              filter === s
                ? "bg-brand text-white"
                : "bg-slate-100 text-slate-600 hover:bg-slate-200"
            }`}
          >
            {s === "all" ? "Tumu" : s}
          </button>
        ))}
        <span className="ml-auto text-xs text-slate-400">
          {visible.length} / {orders.length} siparis
        </span>
      </div>

      {err && (
        <div className="rounded-md bg-red-50 border border-red-200 p-3 text-sm text-red-700 mb-4">
          {err}
        </div>
      )}

      {loading ? (
        <div className="text-center py-12 text-slate-400">Yukleniyor...</div>
      ) : visible.length === 0 ? (
        <div className="card p-12 text-center text-slate-500">Siparis yok.</div>
      ) : (
        <div className="space-y-3">
          {visible.map((o) => (
            <div key={o.id} className="card p-5">
              <div className="flex items-start justify-between mb-3 gap-4">
                <div className="min-w-0">
                  <div className="flex items-center gap-3 flex-wrap">
                    <span className="font-semibold text-slate-900">#{o.id}</span>
                    <span
                      className={`text-xs px-2 py-0.5 rounded-full font-medium ${STATUS_STYLES[o.status]}`}
                    >
                      {o.status}
                    </span>
                    {o.user && (
                      <span className="text-xs px-2 py-0.5 rounded bg-slate-100 text-slate-700">
                        {o.user.name} &lt;{o.user.email}&gt;
                      </span>
                    )}
                  </div>
                  <div className="text-xs text-slate-400 mt-1">
                    {new Date(o.created_at).toLocaleString("tr-TR")}
                  </div>
                </div>
                <div className="text-right">
                  <div className="text-lg font-bold text-slate-900">
                    {Number(o.total_price).toLocaleString("tr-TR")}{" "}
                    <span className="text-sm font-medium text-slate-500">{o.currency}</span>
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

              <div className="mt-4 flex items-center justify-end gap-2">
                <label className="text-xs text-slate-500">Durum:</label>
                <select
                  value={o.status}
                  disabled={busy === o.id}
                  onChange={(e) => changeStatus(o.id, e.target.value as OrderStatus)}
                  className="text-sm border border-slate-200 rounded px-2 py-1 bg-white"
                >
                  {STATUS_OPTIONS.map((s) => (
                    <option key={s} value={s}>
                      {s}
                    </option>
                  ))}
                </select>
                {busy === o.id && (
                  <span className="text-xs text-slate-400">Kaydediliyor...</span>
                )}
              </div>
            </div>
          ))}
        </div>
      )}
    </div>
  );
}
