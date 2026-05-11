# E-Ticaret

Üç katmanlı bir e-ticaret uygulaması: **Laravel JWT REST API** + **Next.js proxy katmanı** + **Next.js & Tailwind frontend**. Para birimi dönüşümleri için TCMB günlük XML feed'i kullanılır.

---

<img width="1917" height="947" alt="Screenshot 2026-05-11 075717" src="https://github.com/user-attachments/assets/3348412c-c5a5-4359-8086-a016ac4df046" />

<img width="1917" height="940" alt="Screenshot 2026-05-11 075732" src="https://github.com/user-attachments/assets/7a35c4a8-38b3-4b65-997e-1c2a241f385c" />
<img width="1918" height="946" alt="Screenshot 2026-05-11 075749" src="https://github.com/user-attachments/assets/8333e991-333d-4123-8d9a-7d84fd45640a" />

<img width="1918" height="943" alt="ürün ekleme" src="https://github.com/user-attachments/assets/5ca39b6f-5534-4af5-b6e6-8b60806add0b" />
<img width="1915" height="945" alt="sipariş güncelleme" src="https://github.com/user-attachments/assets/b328d43c-4460-4203-bc14-78dffeb279e6" />


## İçindekiler

1. [Mimari](#mimari)
2. [Teknoloji yığını](#teknoloji-yığını)
3. [Klasör yapısı](#klasör-yapısı)
4. [Veritabanı şeması](#veritabanı-şeması)
5. [API endpointleri](#api-endpointleri)
6. [Auth & güvenlik akışı](#auth--güvenlik-akışı)
7. [Roller ve yetkilendirme](#roller-ve-yetkilendirme)
8. [Döviz kuru entegrasyonu](#döviz-kuru-entegrasyonu)
9. [Kurulum](#kurulum)
10. [Çalıştırma](#çalıştırma)
11. [Demo hesaplar ve URL'ler](#demo-hesaplar-ve-urller)
12. [Geliştirme notları](#geliştirme-notları)

---

## Mimari

```
┌─────────────────┐    /api/*       ┌─────────────────┐   Bearer    ┌──────────────────┐
│   Browser       │ ──────────────► │   Frontend      │  rewrite    │   Proxy Layer    │
│   (kullanıcı)   │                 │   Next.js :3001 │ ──────────► │   Next.js :3000  │
└─────────────────┘                 └─────────────────┘             └────────┬─────────┘
                                                                             │ Authorization:
                                                                             │   Bearer <token>
                                                                             ▼
                                                                    ┌──────────────────┐
                                                                    │   Laravel API    │
                                                                    │   :8000          │
                                                                    └────────┬─────────┘
                                                                             │
                                                              ┌──────────────┴───────┐
                                                              ▼                      ▼
                                                       ┌──────────────┐    ┌──────────────┐
                                                       │  MySQL       │    │  TCMB XML    │
                                                       │  eticaret    │    │  (kurlar)    │
                                                       └──────────────┘    └──────────────┘
```

**Akışın özeti:**

1. Browser sadece **frontend (3001)** ile konuşur. Proxy ve Laravel URL'lerini hiçbir zaman görmez.
2. **Frontend** kodu sadece `/api/*` çağırır. `next.config.mjs` rewrites bu istekleri sunucu tarafında **proxy (3000)**'e iletir.
3. **Proxy** login/register cevabındaki JWT'yi **httpOnly cookie**'de tutar. Frontend JavaScript token'ı asla okuyamaz (XSS koruması).
4. Sonraki isteklerde proxy cookie'den token'ı alıp `Authorization: Bearer ...` header'ı olarak **Laravel**'e iletir.
5. Laravel JWT'yi doğrular, role kontrolü yapar, MySQL'le konuşur, gerektiğinde TCMB'den kuru çeker.

---

## Teknoloji yığını

| Katman         | Stack                                         | Ana paketler                                                    |
| -------------- | --------------------------------------------- | --------------------------------------------------------------- |
| **Backend**    | PHP 8.3, Laravel 11, MySQL 8.4                | `tymon/jwt-auth`, `darkaonline/l5-swagger`, `guzzlehttp/guzzle` |
| **Proxy**      | Node 20, Next.js 14 (App Router), TypeScript  | (bağımlılık yok, sadece Next ve React)                          |
| **Frontend**   | Node 20, Next.js 14, TypeScript, Tailwind 3.4 | (Tailwind, autoprefixer, postcss)                               |
| **Geliştirme** | Laragon (Windows), Composer 2.9, npm 10       |                                                                 |

---

## Klasör yapısı

```
lara/
├── backend/                       # Laravel REST API (port 8000)
│   ├── app/
│   │   ├── Console/Commands/      # FetchExchangeRates komutu
│   │   ├── Http/
│   │   │   ├── Controllers/Api/   # AuthController, ProductController, ...
│   │   │   └── Middleware/        # ForceJsonResponse, EnsureAdmin
│   │   ├── Models/                # User, Product, Cart, Order, ExchangeRate
│   │   ├── Providers/             # AppServiceProvider (DI bindings)
│   │   └── Services/              # ExchangeRateService (TCMB)
│   ├── bootstrap/app.php          # Laravel 11 yeni bootstrap (middleware, exceptions)
│   ├── config/                    # auth.php, jwt.php, l5-swagger.php, services.php
│   ├── database/
│   │   ├── migrations/            # 8 migration (users -> role'e kadar)
│   │   └── seeders/               # admin + demo user + örnek ürünler
│   ├── routes/api.php             # Tüm API rotaları
│   ├── routes/console.php         # Schedule (24h kur fetch)
│   ├── schema.sql                 # Referans MySQL şeması
│   └── storage/api-docs/          # l5-swagger üretilen OpenAPI spec
│
├── proxylayer/                    # Next.js proxy (port 3000)
│   ├── src/
│   │   ├── lib/laravel.ts         # proxyToLaravel + buildAuthResponse
│   │   └── app/api/
│   │       ├── auth/
│   │       │   ├── login/route.ts     # Cookie set
│   │       │   ├── register/route.ts  # Cookie set
│   │       │   └── logout/route.ts    # Cookie clear + Laravel blacklist
│   │       └── [...path]/route.ts     # Catch-all proxy (GET/POST/PUT/PATCH/DELETE)
│   └── package.json
│
├── frontend/                      # Next.js + Tailwind UI (port 3001)
│   ├── src/
│   │   ├── lib/
│   │   │   ├── api.ts             # fetch wrapper (sadece /api/*)
│   │   │   ├── types.ts           # User, Product, Cart, Order tipleri
│   │   │   └── AuthContext.tsx    # useAuth() hook (login/logout/me)
│   │   ├── components/
│   │   │   ├── Header.tsx
│   │   │   └── RequireAuth.tsx    # Route guard (auth + admin)
│   │   └── app/
│   │       ├── layout.tsx
│   │       ├── globals.css        # Tailwind + .btn/.card/.input bileşenleri
│   │       ├── page.tsx           # Ürün listesi (anasayfa)
│   │       ├── login/page.tsx
│   │       ├── register/page.tsx
│   │       ├── cart/page.tsx
│   │       ├── orders/page.tsx
│   │       └── admin/
│   │           ├── page.tsx         # Sadece admin — ürün yönetimi
│   │           └── orders/page.tsx  # Sadece admin — sipariş yönetimi (status değiştirme)
│   ├── next.config.mjs            # Rewrites: /api/* -> proxy
│   └── tailwind.config.ts
│
├── .gitignore
└── README.md                      # bu dosya
```

---

## Veritabanı şeması

 <img width="959" height="871" alt="Screenshot 2026-05-11 080006" src="https://github.com/user-attachments/assets/563c6546-3da9-44c4-8b14-b9cfc44bd74d" />

### `users`

| Sütun      | Tip                  | Not                   |
| ---------- | -------------------- | --------------------- |
| id         | INT PK AI            |                       |
| name       | VARCHAR(100)         |                       |
| email      | VARCHAR(150) UNIQUE  |                       |
| password   | VARCHAR(255)         | bcrypt hash           |
| role       | ENUM('admin','user') | default 'user', INDEX |
| timestamps |                      |                       |

### `products`

| Sütun       | Tip           | Not                 |
| ----------- | ------------- | ------------------- |
| id          | INT PK AI     |                     |
| name        | VARCHAR(200)  |                     |
| description | TEXT NULL     |                     |
| price       | DECIMAL(12,2) | TRY tabanlı         |
| stock       | INT           |                     |
| is_active   | BOOLEAN       | INDEX, default true |
| timestamps  |               |                     |

### `carts`

| Sütun      | Tip                | Not                       |
| ---------- | ------------------ | ------------------------- |
| id         | INT PK AI          |                           |
| user_id    | FK users.id UNIQUE | bir kullanıcı = bir sepet |
| timestamps |                    |                           |

### `cart_items`

| Sütun                 | Tip                              | Not                           |
| --------------------- | -------------------------------- | ----------------------------- |
| id                    | INT PK AI                        |                               |
| cart_id               | FK carts.id ON DELETE CASCADE    |                               |
| product_id            | FK products.id ON DELETE CASCADE |                               |
| quantity              | INT > 0                          |                               |
| added_at              | TIMESTAMP                        |                               |
| (cart_id, product_id) | UNIQUE                           | aynı ürün iki kez satır olmaz |

### `orders`

| Sütun       | Tip                                    | Not                             |
| ----------- | -------------------------------------- | ------------------------------- |
| id          | INT PK AI                              |                                 |
| user_id     | FK users.id ON DELETE RESTRICT         |                                 |
| total_price | DECIMAL(12,2)                          | sipariş anındaki para biriminde |
| currency    | ENUM('TRY','USD','EUR')                |                                 |
| status      | ENUM('beklemede','tamamlandi','iptal') | INDEX                           |
| timestamps  |                                        |                                 |

### `order_items`

| Sütun      | Tip                               | Not                                       |
| ---------- | --------------------------------- | ----------------------------------------- |
| id         | INT PK AI                         |                                           |
| order_id   | FK orders.id ON DELETE CASCADE    |                                           |
| product_id | FK products.id ON DELETE RESTRICT |                                           |
| quantity   | INT > 0                           |                                           |
| unit_price | DECIMAL(12,2)                     | **snapshot** — sipariş anındaki TRY fiyat |

### `exchange_rates`

| Sütun                     | Tip           | Not                     |
| ------------------------- | ------------- | ----------------------- |
| id                        | INT PK AI     |                         |
| base_currency             | ENUM          | her zaman 'TRY'         |
| target_currency           | ENUM          | 'USD' veya 'EUR'        |
| rate                      | DECIMAL(14,6) | 1 TRY = rate \* target  |
| rate_date                 | DATE          | TCMB Tarih              |
| fetched_at                | TIMESTAMP     |                         |
| (base, target, rate_date) | UNIQUE        | aynı gün için tek kayıt |

Tam SQL: [backend/schema.sql](backend/schema.sql)

---

## API endpointleri

Tüm endpoint'ler `/api` ön ekiyle. JWT zorunlu — sadece `register` ve `login` açık.

### Auth (`/api/auth`)

| Method | Path        | Açıklama                         | JWT |
| ------ | ----------- | -------------------------------- | --- |
| POST   | `/register` | Kayıt ol (her zaman role=user)   | ❌  |
| POST   | `/login`    | Giriş yap, JWT al                | ❌  |
| GET    | `/me`       | Mevcut kullanıcı                 | ✅  |
| POST   | `/refresh`  | Token yenile                     | ✅  |
| POST   | `/logout`   | Token blacklist + cookie temizle | ✅  |

### Products (`/api/products`)

| Method | Path                        | Açıklama                         | Yetki        |
| ------ | --------------------------- | -------------------------------- | ------------ |
| GET    | `/products`                 | Aktif ürünleri listele (sayfalı) | auth         |
| GET    | `/products?with_inactive=1` | Pasifler dahil                   | auth + admin |
| GET    | `/products/{id}`            | Ürün detayı                      | auth         |
| POST   | `/products`                 | Yeni ürün ekle                   | **admin**    |
| PATCH  | `/products/{id}`            | Güncelle                         | **admin**    |
| DELETE | `/products/{id}`            | Sil                              | **admin**    |

> Her ürün cevabında `prices: {TRY, USD, EUR}` objesi gelir — frontend para birimi değiştirirken ek istek atmaz.

### Cart (`/api/cart`)

| Method | Path               | Açıklama                 | Yetki        |
| ------ | ------------------ | ------------------------ | ------------ |
| GET    | `/cart`            | Sepeti gör               | auth         |
| POST   | `/cart/items`      | Ürün ekle / miktar artır | auth         |
| PATCH  | `/cart/items/{id}` | Miktarı değiştir         | auth (sahip) |
| DELETE | `/cart/items/{id}` | Ürünü çıkar              | auth (sahip) |
| DELETE | `/cart`            | Sepeti boşalt            | auth         |

### Orders (`/api/orders`)

| Method | Path                  | Açıklama                                                                                  | Yetki                       |
| ------ | --------------------- | ----------------------------------------------------------------------------------------- | --------------------------- |
| GET    | `/orders`             | Siparişler (user → kendi; **admin → tüm kullanıcıların siparişleri**, müşteri bilgisiyle) | auth                        |
| GET    | `/orders/{id}`        | Sipariş detayı                                                                            | auth (sahip **veya admin**) |
| POST   | `/orders`             | Sepetten sipariş oluştur (`{currency}`)                                                   | auth                        |
| PATCH  | `/orders/{id}/status` | Durum güncelle (`beklemede` / `tamamlandi` / `iptal`)                                     | auth (sahip **veya admin**) |
| DELETE | `/orders/{id}`        | İptal et + stoğu geri yükle                                                               | auth (sahip **veya admin**) |

> **Admin sipariş yönetimi:** Admin kullanıcı `/api/orders` listesinde tüm müşterilerin siparişlerini görür ve her birinin durumunu (`beklemede` → `tamamlandi` / `iptal`) güncelleyebilir. Frontend tarafında bu işlem `/admin/orders` sayfasından yapılır.

### Exchange Rates (`/api/exchange-rates`)

| Method | Path                      | Açıklama                          | Yetki |
| ------ | ------------------------- | --------------------------------- | ----- |
| GET    | `/exchange-rates`         | Güncel kurlar + son 30 gün geçmiş | auth  |
| POST   | `/exchange-rates/refresh` | TCMB'den yeniden çek              | auth  |

> **Tam interaktif dokümantasyon:** http://localhost:8000/api/documentation (Swagger UI)

---

## Auth & güvenlik akışı

### Login akışı

```
1. Frontend     →  POST /api/auth/login {email, password}
                   (frontend kodu /api/* yazar; rewrites proxy'e götürür)

2. Proxy        →  POST :8000/api/auth/login (Laravel'e geçirir)

3. Laravel      →  email/password doğrula → JWT üret →
                   { access_token: "eyJ...", expires_in: 3600, user: {...} }

4. Proxy        →  access_token'ı Set-Cookie: auth_token=... HttpOnly; SameSite=Lax
                   Frontend'e DÖNEN body: { user, expires_in }   ← TOKEN YOK

5. Browser      →  Cookie kaydeder. JS document.cookie ile auth_token'ı OKUYAMAZ.

6. Sonraki istek (örn. /api/products):
                   Browser cookie'yi otomatik gönderir →
                   Proxy cookie'den token'ı okur →
                   Authorization: Bearer ... ile Laravel'e iletir.
```

### Token expiry / refresh

- JWT TTL: 60 dk (`.env` `JWT_TTL=60`)
- Refresh TTL: 14 gün
- Token expire olduğunda Laravel 401 döner → proxy cookie'yi temizler → frontend `/login`'e atar

---

## Roller ve yetkilendirme

İki rol: `admin` ve `user`.

- **Açık kayıt** (`/api/auth/register`) her zaman `user` döner — body'de `role: "admin"` gönderilse bile bypass edilemez ([AuthController.php:38](backend/app/Http/Controllers/Api/AuthController.php#L38)).
- Admin yapmak için DB'den elle güncelle veya seeder kullan.
- **Admin guard:** `EnsureAdmin` middleware ([app/Http/Middleware/EnsureAdmin.php](backend/app/Http/Middleware/EnsureAdmin.php)) — admin değilse `403 JSON`.
- Route'lara `->middleware('admin')` ile uygulanır ([routes/api.php](backend/routes/api.php)).
- Frontend de [RequireAuth.tsx](frontend/src/components/RequireAuth.tsx) ile UI tarafında guard yapar (sadece UX iyileştirmesi — esas zorunluluk backend'de).

---

## Döviz kuru entegrasyonu

**Kaynak:** TCMB resmi günlük XML feed'i — `https://www.tcmb.gov.tr/kurlar/today.xml`

**Strateji:** Sistem günü tabanlı lazy auto-refresh + günlük schedule.

```
GET /api/products
   └─► ProductController calls $rates->convertAll(price)
         └─► ExchangeRateService::currentRates()
              ├─► ensureFresh()
              │    ├─ Sistem günü icin kayit (rate_date=bugun
              │    │  veya fetched_at=bugun) var mi?
              │    │     ├─ Var  → no-op
              │    │     └─ Yok  → TCMB'den cek, DB'ye yaz
              └─► DB'den oku, return
```

Bu sayede:

- İlk kullanım: DB boş → otomatik çeker
- Bugün için kayıt varsa: DB'den hızlı oku, TCMB'ye gitme
- Yeni güne geçildiğinde: bir sonraki API çağrısı yenisini çeker
- TCMB henüz bugünün kurunu yayınlamamışsa (sabah erken / hafta sonu): bir kez çekip `fetched_at=bugun` ile işaretliyoruz, gün boyu tekrar denemeye gitmiyoruz

**Schedule (opsiyonel proaktif):** [routes/console.php:6](backend/routes/console.php#L6) `Schedule::command('rates:fetch')->dailyAt('06:00')`. Aktive etmek için cron veya `php artisan schedule:work` gerekir; yine de auto-refresh sayesinde olmasa da olur.

**TCMB → TRY-base dönüşüm:** TCMB `1 USD = 38.50 TRY` verir. Biz `1 TRY = 1/38.50 USD = 0.0259...` olarak saklarız.

---

## Kurulum

### Önkoşullar

- **PHP 8.2+** (Laravel için)
- **Composer 2+**
- **MySQL 8+**
- **Node.js 20+** (Next.js için)

> **Windows kullanıyorsan:** [Laragon Full](https://laragon.org/download/) tek tıkla hepsini kurar (PHP + MySQL + Composer + nginx).

### 1) Backend (Laravel)

```bash
cd backend

# Bağımlılıklar
composer install

# Ortam dosyası (Linux/Mac: cp ; Windows PowerShell: Copy-Item)
cp .env.example .env

# Anahtarlar
php artisan key:generate
php artisan jwt:secret

# MySQL veritabanı oluştur (şifresizse aşağıdaki komutu kullan)
mysql -u root -p -e "CREATE DATABASE eticaret CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# ⚠ Devam etmeden önce backend/.env dosyasını aç ve DB ayarlarını YAP (aşağıya bak)

# Şema + seed
php artisan migrate --seed

# Kurları ilk kez çek (auto-fetch zaten yapacak ama hızlandırır)
php artisan rates:fetch

# Swagger dokümantasyonu üret
php artisan l5-swagger:generate
```

#### `backend/.env` — Detaylı Konfigürasyon

`.env.example`'i `.env` olarak kopyaladıktan sonra aşağıdaki bölümleri **kendi makinene göre** düzenle.

##### 🔴 Veritabanı (zorunlu — yanlış girersen `migrate` patlar)

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=eticaret
DB_USERNAME=root
DB_PASSWORD=
```

| Değişken        | Ne yazmalı?           | Notlar                                                                                                                                                                                                |
| --------------- | --------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `DB_CONNECTION` | `mysql`               | MySQL kullandığımız için sabit. PostgreSQL kullanmak istersen `pgsql` + sürücü kurulumu gerekir.                                                                                                      |
| `DB_HOST`       | Genelde `127.0.0.1`   | MySQL aynı makinede çalışıyorsa `127.0.0.1` veya `localhost`. **Docker MySQL** kullanıyorsan container adı veya `host.docker.internal`. Uzak sunucuda ise sunucu IP/hostname.                         |
| `DB_PORT`       | `3306`                | MySQL'in varsayılan portu. Laragon başka port kullanıyorsa değiştir (Laragon UI'da Tools → MySQL Port'tan bakılabilir).                                                                               |
| `DB_DATABASE`   | `eticaret`            | Yukarıdaki `CREATE DATABASE` komutuyla oluşturulan veritabanı adı. Farklı isim verdiysen burayı da uydur.                                                                                             |
| `DB_USERNAME`   | `root` (lokalde)      | Production'da **asla root kullanma** — sadece bu veritabanına yetkili ayrı bir kullanıcı aç.                                                                                                          |
| `DB_PASSWORD`   | Boş veya kendi şifren | **Laragon'un default'u boş.** XAMPP/MAMP'te de genelde boş. Kendi MySQL'in için şifre belirlediysen burayı doldur. Boşsa `=` işaretinden sonra hiçbir şey yazma (boşluk bile bırakma): `DB_PASSWORD=` |

**Bağlantıyı sınamak için:**

```bash
php artisan migrate:status
# Hata almazsan bağlantı OK. "Access denied" → şifre/kullanıcı yanlış.
# "Unknown database" → DB oluşturulmamış (yukarıdaki CREATE komutunu çalıştır).
# "Connection refused" → MySQL servisi çalışmıyor (Laragon'u başlat).
```

---

> **MySQL şifresi varsa:** `.env`'deki `DB_PASSWORD=` satırına yazmayı unutma. Yukarıdaki `mysql -u root -p ...` komutu da `-p` ile şifreyi soracak. Laragon'un default'u boş şifredir; senin kurulumun farklıysa kontrol et.

> **Windows PowerShell kullananlar için:** `cp` PowerShell'de `Copy-Item` alias'ı olarak çalışır. `mysql.exe` varsayılan PATH'te değilse `C:\laragon\bin\mysql\<sürüm>\bin\mysql.exe` tam yolunu kullan.

### 2) Proxy

```bash
cd proxylayer
npm install
cp .env.local.example .env.local
```

### 3) Frontend

```bash
cd frontend
npm install
cp .env.local.example .env.local
```

#### `frontend/.env.local` — Detaylı Konfigürasyon

```dotenv
# Proxy katmanının URL'i. SADECE sunucu tarafında (next.config.mjs rewrites)
# kullanılır — browser bu değeri görmez. NEXT_PUBLIC_ prefix'i YOK, kasıtlı.
PROXY_URL=http://127.0.0.1:3000
```

| Değişken    | Ne zaman değiştirilir?                                                     |
| ----------- | -------------------------------------------------------------------------- |
| `PROXY_URL` | Proxy farklı portta/hostta çalışıyorsa veya production'da deploy ettiysen. |

> **`NEXT_PUBLIC_` prefix'i niye yok?** Çünkü bu URL'in browser bundle'ına dahil olmasını istemiyoruz. Test case'in "backend URL sızmamalı" kuralı gereği proxy URL'i bile sadece server-side rewrite mantığında kullanılıyor.

### Windows SSL notu

Laragon'da PHP'nin cURL'ü için CA bundle bağlanmamış olabilir. `php.ini`'yi düzenle:

```ini
curl.cainfo = "C:\laragon\etc\ssl\cacert.pem"
openssl.cafile = "C:\laragon\etc\ssl\cacert.pem"
```

Sonra Laravel'i yeniden başlat. Bu olmadan TCMB HTTPS çağrısı SSL hatası verir.

---

## Çalıştırma

3 ayrı terminal aç:

```bash
# Terminal 1 — Backend (Laravel API)
cd backend
php artisan serve              # http://localhost:8000

# Terminal 2 — Proxy
cd proxylayer
npm run dev                    # http://localhost:3000

# Terminal 3 — Frontend
cd frontend
npm run dev                    # http://localhost:3001
```

**Tarayıcıda:** http://localhost:3001

---

## Demo hesaplar

### Hazır kullanıcılar (seed'den)

| Email               | Şifre      | Rol   | Yetki               |
| ------------------- | ---------- | ----- | ------------------- |
| `admin@example.com` | `sifre123` | admin | Ürün CRUD + her şey |
| `demo@example.com`  | `sifre123` | user  | Alışveriş yapabilir |

## Geliştirme notları

### Yeni endpoint eklemek

1. **Backend:** `routes/api.php`'ye route ekle, controller method yaz, üzerine `@OA\*` annotation koy
2. `php artisan l5-swagger:generate` ile dokümantasyonu yenile
3. **Proxy:** Hiçbir şey yapma — catch-all `[...path]/route.ts` otomatik proxy'ler
4. **Frontend:** `src/lib/api.ts`'i kullanarak `/api/yeni-endpoint` çağır

### Yeni rol/yetki

1. `users.role` ENUM'una yeni değer ekleyen migration yaz
2. `User` modeline sabit + helper ekle (örn. `isModerator()`)
3. `EnsureAdmin` benzeri yeni bir middleware
4. `bootstrap/app.php`'de alias kaydet
5. Route'a uygula

### Cache temizleme

```bash
cd backend
php artisan config:clear
php artisan route:clear
php artisan cache:clear
```

Frontend/proxy'de:

```bash
rm -rf .next
npm run dev
```

### Loglar

- Laravel: `backend/storage/logs/laravel.log`
- Next.js dev sunucusu: terminal stdout

---

## Güvenlik kontrol listesi

- [x] JWT httpOnly cookie (XSS'de token çalınamaz)
- [x] SameSite=Lax (CSRF koruması)
- [x] Mass assignment koruması (`$fillable`)
- [x] Şifre bcrypt hash (`password` cast)
- [x] Rol bazlı yetkilendirme (admin guard)
- [x] Sahiplik kontrolü (sepet, sipariş)
- [x] Stok kontrolü (sepete ekleme + sipariş)
- [x] Token blacklist (logout)
- [x] SQL injection koruması (Eloquent parametrize sorgu)
- [ ] Production: `.env` rotate et, `APP_DEBUG=false`, HTTPS, `secure: true` cookie

---
