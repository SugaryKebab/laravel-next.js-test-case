"use client";

import { useEffect, useState } from "react";
import Link from "next/link";
import { api } from "@/lib/api";
import { RequireAuth } from "@/components/RequireAuth";
import type { Paginated, Product } from "@/lib/types";

export default function AdminPage() {
  return (
    <RequireAuth adminOnly>
      <Admin />
    </RequireAuth>
  );
}

interface ProductForm {
  name: string;
  description: string;
  price: string;
  stock: string;
  is_active: boolean;
}

const EMPTY: ProductForm = {
  name: "",
  description: "",
  price: "",
  stock: "0",
  is_active: true,
};

function Admin() {
  const [items, setItems] = useState<Product[]>([]);
  const [loading, setLoading] = useState(true);
  const [editingId, setEditingId] = useState<number | null>(null);
  const [form, setForm] = useState<ProductForm>(EMPTY);
  const [submitting, setSubmitting] = useState(false);
  const [err, setErr] = useState<string | null>(null);

  async function load() {
    setLoading(true);
    try {
      const r = await api<Paginated<Product>>("/api/products", {
        query: { per_page: 100, with_inactive: 1 },
      });
      setItems(r.data);
    } finally {
      setLoading(false);
    }
  }

  useEffect(() => {
    load();
  }, []);

  function startCreate() {
    setEditingId(null);
    setForm(EMPTY);
    setErr(null);
  }

  function startEdit(p: Product) {
    setEditingId(p.id);
    setForm({
      name: p.name,
      description: p.description ?? "",
      price: String(p.price),
      stock: String(p.stock),
      is_active: p.is_active,
    });
    setErr(null);
  }

  async function submit(e: React.FormEvent) {
    e.preventDefault();
    setSubmitting(true);
    setErr(null);
    const payload = {
      name: form.name,
      description: form.description || null,
      price: Number(form.price),
      stock: Number(form.stock),
      is_active: form.is_active,
    };
    try {
      if (editingId) {
        await api(`/api/products/${editingId}`, { method: "PATCH", body: payload });
      } else {
        await api("/api/products", { method: "POST", body: payload });
      }
      setForm(EMPTY);
      setEditingId(null);
      await load();
    } catch (e) {
      setErr(e instanceof Error ? e.message : "Hata");
    } finally {
      setSubmitting(false);
    }
  }

  async function remove(p: Product) {
    if (!confirm(`"${p.name}" silinsin mi?`)) return;
    try {
      await api(`/api/products/${p.id}`, { method: "DELETE" });
      await load();
    } catch (e) {
      alert(e instanceof Error ? e.message : "Silinemedi");
    }
  }

  return (
    <div>
      <div className="flex items-center justify-between mb-6">
        <h1 className="text-2xl font-bold text-slate-900">Admin — Urun Yonetimi</h1>
        <div className="flex items-center gap-3">
          <Link
            href="/admin/orders"
            className="text-sm px-3 py-1.5 rounded bg-slate-100 text-slate-700 hover:bg-slate-200"
          >
            Siparis Yonetimi →
          </Link>
          <span className="text-xs px-2 py-1 rounded bg-amber-100 text-amber-800">
            admin
          </span>
        </div>
      </div>

      <div className="grid lg:grid-cols-3 gap-6">
        {/* Form */}
        <form onSubmit={submit} className="card p-5 lg:col-span-1 h-fit space-y-4">
          <h2 className="font-semibold text-slate-900">
            {editingId ? `#${editingId} Guncelle` : "Yeni Urun"}
          </h2>

          <div>
            <label className="label">Ad</label>
            <input
              type="text"
              required
              value={form.name}
              onChange={(e) => setForm({ ...form, name: e.target.value })}
              className="input"
            />
          </div>
          <div>
            <label className="label">Aciklama</label>
            <textarea
              rows={3}
              value={form.description}
              onChange={(e) => setForm({ ...form, description: e.target.value })}
              className="input"
            />
          </div>
          <div className="grid grid-cols-2 gap-3">
            <div>
              <label className="label">Fiyat (TRY)</label>
              <input
                type="number"
                step="0.01"
                min="0"
                required
                value={form.price}
                onChange={(e) => setForm({ ...form, price: e.target.value })}
                className="input"
              />
            </div>
            <div>
              <label className="label">Stok</label>
              <input
                type="number"
                min="0"
                required
                value={form.stock}
                onChange={(e) => setForm({ ...form, stock: e.target.value })}
                className="input"
              />
            </div>
          </div>
          <label className="flex items-center gap-2 text-sm text-slate-700">
            <input
              type="checkbox"
              checked={form.is_active}
              onChange={(e) => setForm({ ...form, is_active: e.target.checked })}
            />
            Aktif (listede gorunsun)
          </label>

          {err && (
            <div className="rounded-md bg-red-50 border border-red-200 p-3 text-sm text-red-700">
              {err}
            </div>
          )}

          <div className="flex gap-2">
            <button type="submit" disabled={submitting} className="btn-primary flex-1">
              {submitting ? "..." : editingId ? "Guncelle" : "Ekle"}
            </button>
            {editingId && (
              <button
                type="button"
                onClick={startCreate}
                className="btn-ghost"
              >
                Iptal
              </button>
            )}
          </div>
        </form>

        {/* Tablo */}
        <div className="lg:col-span-2 card overflow-hidden">
          {loading ? (
            <div className="p-8 text-center text-slate-400">Yukleniyor...</div>
          ) : items.length === 0 ? (
            <div className="p-8 text-center text-slate-400">Urun yok</div>
          ) : (
            <table className="w-full text-sm">
              <thead className="bg-slate-50 text-slate-600">
                <tr>
                  <th className="text-left px-4 py-2.5 font-medium">Ad</th>
                  <th className="text-right px-4 py-2.5 font-medium">Fiyat</th>
                  <th className="text-right px-4 py-2.5 font-medium">Stok</th>
                  <th className="text-center px-4 py-2.5 font-medium">Durum</th>
                  <th className="px-4 py-2.5"></th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {items.map((p) => (
                  <tr key={p.id}>
                    <td className="px-4 py-2.5 font-medium text-slate-900">
                      {p.name}
                    </td>
                    <td className="px-4 py-2.5 text-right">
                      {Number(p.price).toLocaleString("tr-TR")} TRY
                    </td>
                    <td className="px-4 py-2.5 text-right">{p.stock}</td>
                    <td className="px-4 py-2.5 text-center">
                      {p.is_active ? (
                        <span className="text-xs px-2 py-0.5 rounded bg-green-100 text-green-700">
                          aktif
                        </span>
                      ) : (
                        <span className="text-xs px-2 py-0.5 rounded bg-slate-100 text-slate-500">
                          pasif
                        </span>
                      )}
                    </td>
                    <td className="px-4 py-2.5 text-right">
                      <div className="flex justify-end gap-1">
                        <button
                          onClick={() => startEdit(p)}
                          className="text-xs px-2 py-1 rounded text-brand hover:bg-brand/10"
                        >
                          Duzenle
                        </button>
                        <button
                          onClick={() => remove(p)}
                          className="text-xs px-2 py-1 rounded text-red-600 hover:bg-red-50"
                        >
                          Sil
                        </button>
                      </div>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          )}
        </div>
      </div>
    </div>
  );
}
