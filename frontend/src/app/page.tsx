"use client";

import { useEffect, useState } from "react";
import { api } from "@/lib/api";
import type { Currency, Paginated, Product } from "@/lib/types";
import { RequireAuth } from "@/components/RequireAuth";

export default function HomePage() {
  return (
    <RequireAuth>
      <Products />
    </RequireAuth>
  );
}

function Products() {
  const [items, setItems] = useState<Product[]>([]);
  const [loading, setLoading] = useState(true);
  const [currency, setCurrency] = useState<Currency>("TRY");
  const [addingId, setAddingId] = useState<number | null>(null);
  const [toast, setToast] = useState<string | null>(null);

  async function load() {
    setLoading(true);
    try {
      const res = await api<Paginated<Product>>("/api/products", {
        query: { per_page: 50 },
      });
      setItems(res.data);
    } finally {
      setLoading(false);
    }
  }

  useEffect(() => {
    load();
  }, []);

  async function addToCart(p: Product) {
    setAddingId(p.id);
    try {
      await api("/api/cart/items", {
        method: "POST",
        body: { product_id: p.id, quantity: 1 },
      });
      setToast(`${p.name} sepete eklendi`);
      setTimeout(() => setToast(null), 2200);
    } catch (e) {
      setToast(e instanceof Error ? e.message : "Hata");
      setTimeout(() => setToast(null), 2200);
    } finally {
      setAddingId(null);
    }
  }

  return (
    <div>
      <div className="flex items-center justify-between mb-6">
        <h1 className="text-2xl font-bold text-slate-900">Urunler</h1>
        <div className="flex items-center gap-2">
          <span className="text-sm text-slate-500">Para birimi:</span>
          <div className="inline-flex rounded-md border border-slate-300 bg-white">
            {(["TRY", "USD", "EUR"] as Currency[]).map((c) => (
              <button
                key={c}
                onClick={() => setCurrency(c)}
                className={`px-3 py-1.5 text-sm font-medium first:rounded-l-md last:rounded-r-md ${
                  currency === c
                    ? "bg-brand text-white"
                    : "text-slate-600 hover:bg-slate-100"
                }`}
              >
                {c}
              </button>
            ))}
          </div>
        </div>
      </div>

      {loading ? (
        <div className="text-center py-12 text-slate-400">Yukleniyor...</div>
      ) : items.length === 0 ? (
        <div className="text-center py-12 text-slate-400">Urun bulunamadi</div>
      ) : (
        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
          {items.map((p) => (
            <ProductCard
              key={p.id}
              product={p}
              currency={currency}
              adding={addingId === p.id}
              onAdd={() => addToCart(p)}
            />
          ))}
        </div>
      )}

      {toast && (
        <div className="fixed bottom-6 right-6 bg-slate-900 text-white px-4 py-2.5 rounded-md shadow-lg text-sm">
          {toast}
        </div>
      )}
    </div>
  );
}

function ProductCard({
  product,
  currency,
  adding,
  onAdd,
}: {
  product: Product;
  currency: Currency;
  adding: boolean;
  onAdd: () => void;
}) {
  const price = product.prices[currency] ?? product.price;

  return (
    <div className="card p-5 flex flex-col">
      <h3 className="font-semibold text-slate-900 mb-1">{product.name}</h3>
      {product.description && (
        <p className="text-sm text-slate-500 mb-4 flex-1">{product.description}</p>
      )}
      <div className="flex items-center justify-between mt-auto">
        <div>
          <div className="text-xl font-bold text-slate-900">
            {price.toLocaleString("tr-TR")}{" "}
            <span className="text-sm font-medium text-slate-500">{currency}</span>
          </div>
          <div className="text-xs text-slate-400">Stok: {product.stock}</div>
        </div>
        <button
          onClick={onAdd}
          disabled={adding || product.stock === 0}
          className="btn-primary"
        >
          {adding ? "..." : "Sepete Ekle"}
        </button>
      </div>
    </div>
  );
}
