export default function Home() {
  const upstream = process.env.LARAVEL_API_URL ?? "http://127.0.0.1:8000";

  const endpoints: Array<{ method: string; path: string; note: string }> = [
    { method: "POST",   path: "/api/auth/register",     note: "Cookie set edilir" },
    { method: "POST",   path: "/api/auth/login",        note: "Cookie set edilir" },
    { method: "POST",   path: "/api/auth/logout",       note: "Cookie temizlenir" },
    { method: "GET",    path: "/api/auth/me",           note: "Cookie okunur" },
    { method: "GET",    path: "/api/products",          note: "Tum kullanicilara acik" },
    { method: "POST",   path: "/api/products",          note: "Sadece admin (Laravel'den)" },
    { method: "GET",    path: "/api/cart",              note: "" },
    { method: "POST",   path: "/api/cart/items",        note: "" },
    { method: "POST",   path: "/api/orders",            note: "Sepetten siparis" },
    { method: "GET",    path: "/api/exchange-rates",    note: "" },
  ];

  return (
    <main style={{ maxWidth: 880, margin: "0 auto", padding: "3rem 1.5rem" }}>
      <h1 style={{ fontSize: "1.8rem", marginBottom: "0.5rem" }}>
        E-Ticaret Proxy Layer
      </h1>
      <p style={{ opacity: 0.75, marginTop: 0 }}>
        Bu Next.js katmani frontend istemcileri ile Laravel REST API arasinda
        kopru kurar. JWT token frontend'e ifsa edilmez — httpOnly cookie'de
        guvenli sekilde tutulur.
      </p>

      <section style={{ marginTop: "2rem" }}>
        <h2 style={{ fontSize: "1rem", opacity: 0.8 }}>Mimari</h2>
        <pre style={pre}>
{`Frontend (3000)
   |  fetch('/api/...', { credentials: 'include' })
   v
Next.js Proxy (this app)        ── token httpOnly cookie'den okunur
   |  Authorization: Bearer ...
   v
Laravel API (${upstream})`}
        </pre>
      </section>

      <section style={{ marginTop: "2rem" }}>
        <h2 style={{ fontSize: "1rem", opacity: 0.8 }}>Endpoint'ler</h2>
        <table style={{ width: "100%", borderCollapse: "collapse" }}>
          <tbody>
            {endpoints.map((e) => (
              <tr key={e.method + e.path} style={{ borderTop: "1px solid #1e293b" }}>
                <td style={{ padding: "0.5rem 0.75rem", width: 70, color: methodColor(e.method) }}>
                  <strong>{e.method}</strong>
                </td>
                <td style={{ padding: "0.5rem 0.75rem", fontFamily: "monospace" }}>
                  {e.path}
                </td>
                <td style={{ padding: "0.5rem 0.75rem", opacity: 0.7, fontSize: ".9rem" }}>
                  {e.note}
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </section>
    </main>
  );
}

const pre: React.CSSProperties = {
  background: "#1e293b",
  padding: "1rem",
  borderRadius: 8,
  overflowX: "auto",
  fontSize: ".85rem",
  lineHeight: 1.45,
};

function methodColor(m: string): string {
  switch (m) {
    case "GET":    return "#22c55e";
    case "POST":   return "#3b82f6";
    case "PATCH":
    case "PUT":    return "#eab308";
    case "DELETE": return "#ef4444";
    default:       return "#e2e8f0";
  }
}
