# 🛍️ PasarBebas — E-Commerce Jual Beli Apa Aja

Marketplace sederhana yang **jalan penuh di Netlify** dan otomatis ter-update dari GitHub.
Ada dua jenis akun: **👑 Admin** dan **🙋 Pengguna**.

| | Pengguna | Admin |
|---|:-:|:-:|
| Lihat, cari & filter barang | ✅ | ✅ |
| Daftar / masuk akun | ✅ | ✅ |
| Pasang & hapus iklan sendiri | ✅ | ✅ |
| Keranjang & checkout | ✅ | ✅ |
| Lihat pesanan sendiri | ✅ | ✅ |
| Dashboard ringkasan penjualan | ❌ | ✅ |
| Lihat semua pesanan & ubah status | ❌ | ✅ |
| Hapus produk siapa saja | ❌ | ✅ |
| Kelola pengguna (ubah role / hapus) | ❌ | ✅ |

## 🔑 Akun demo (dibuat otomatis saat web pertama dibuka)
- Admin: `admin` / `admin123`
- Pengguna: `budi` / `budi123`

## 📁 Struktur
```
├── public/                    # tampilan (frontend)
│   ├── index.html             # toko: beranda, detail, jual, keranjang, checkout, akun, login, daftar
│   ├── admin.html             # dashboard admin
│   ├── common.js              # fungsi bersama
│   └── style.css
├── netlify/functions/api.mjs  # backend API (/api/*) + login + hak akses
├── netlify.toml               # setting Netlify
└── package.json               # library @netlify/blobs (database)
```
Data (akun, produk, pesanan) disimpan di **Netlify Blobs**, penyimpanan bawaan Netlify
yang gratis. Tidak perlu MySQL.

---

## 🚀 Cara online (GitHub → Netlify)
1. **Upload ke GitHub**: extract zip lalu upload semua isinya ke repo (ganti isi lama).
2. **Netlify**: kalau project sudah tersambung ke repo ini, Netlify otomatis deploy ulang.
   Kalau belum: **Add new project → Import from Git → GitHub → pilih repo → Deploy**
   (setting build biarkan default, sudah diatur di `netlify.toml`).
3. ⚠️ **Sebelum web dibuka pertama kali**, isi Environment variables di Netlify:
   **Project configuration → Environment variables → Add a variable**

   | Key | Isi |
   |---|---|
   | `ADMIN_PASSWORD` | password admin kamu (jangan pakai admin123) |
   | `JWT_SECRET` | teks acak panjang, mis. `pasarbebas-9f8a7s6d5f4g3h2j1k` |
   | `ADMIN_USERNAME` | (opsional) default `admin` |

   Lalu **Deploys → Trigger deploy → Deploy project**.
4. Buka `https://NAMA-PROJECT.netlify.app` → **Masuk** pakai akun admin → menu **⚙️ Admin**.

Setiap kali kamu edit & commit di GitHub, Netlify otomatis update website (±1 menit).

> 💡 Akun admin dibuat sekali saat API pertama dipanggil. Kalau sudah terlanjur dibuat
> dengan password lama, buka Netlify **Blobs → store `pasarbebas`**, hapus key `users`,
> lalu buka web lagi — akun admin dibuat ulang dengan `ADMIN_PASSWORD` yang baru.

## 🔌 Daftar API
| Method | Endpoint | Akses |
|---|---|---|
| POST | `/api/register`, `/api/login` | publik |
| GET | `/api/me` | login |
| GET | `/api/products`, `/api/products/:id` | publik |
| POST | `/api/products` | login |
| DELETE | `/api/products/:id` | pemilik / admin |
| GET, POST | `/api/orders` | login (`?all=1` khusus admin) |
| PATCH | `/api/orders/:kode` | admin |
| GET, PATCH, DELETE | `/api/users`, `/api/users/:username` | admin |
| GET | `/api/stats` | admin |

---
Catatan: ini contoh untuk belajar. Pembayaran masih simulasi (belum ada payment gateway).
