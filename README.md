# 🛍️ PasarBebas — E-Commerce Jual Beli Apa Aja (PHP + MySQL)

Contoh marketplace: cari & filter barang, detail produk + chat WhatsApp penjual,
pasang iklan, keranjang, checkout, dan daftar pesanan.

## 📁 Isi repo
```
├── index.php                 # semua halaman & logika
├── config.php                # koneksi database
├── database.sql              # tabel + data contoh
├── assets/style.css          # tampilan
├── docs/index.html           # versi demo HTML (untuk GitHub Pages)
├── .devcontainer/            # PHP + MySQL otomatis di GitHub Codespaces
├── .github/workflows/
│   └── deploy.yml            # auto-upload ke hosting setiap push
└── .gitignore
```

---

## 1️⃣ Edit & tes di GitHub Codespaces
1. **Code → Codespaces → Create codespace on main** (tunggu ±3 menit, MySQL + data otomatis siap).
2. Terminal: `php -S 0.0.0.0:8000` → klik **Open in Browser**.
3. Mau dibagikan sementara? Tab **Ports** → klik kanan port 8000 → **Port Visibility → Public**.

## 2️⃣ Demo tampilan di GitHub Pages (gratis, permanen)
**Settings → Pages** → Source: *Deploy from a branch* → Branch **main**, folder **/docs** → Save.
Buka `https://USERNAME.github.io/NAMA-REPO/`.
> Ini versi HTML saja (tanpa database) — GitHub Pages tidak bisa menjalankan PHP.

## 3️⃣ Online permanen PHP + MySQL (hosting + auto-deploy)
**a. Siapkan hosting** (contoh InfinityFree, gratis):
1. Daftar → buat akun hosting + subdomain.
2. **MySQL Databases** → buat database. Catat *host, nama DB, user, password*.
3. **phpMyAdmin** → pilih database tadi → **Import** → `database.sql`.
4. Catat data **FTP** (host, username, password) di halaman akun.

**b. Isi Secrets di GitHub** — **Settings → Secrets and variables → Actions → New repository secret**:

| Nama | Isi (contoh) |
|---|---|
| `FTP_SERVER` | `ftpupload.net` |
| `FTP_USERNAME` | `if0_12345678` |
| `FTP_PASSWORD` | password FTP / akun hosting |
| `DB_HOST` | `sql123.infinityfree.com` |
| `DB_NAME` | `if0_12345678_pasarbebas` |
| `DB_USER` | `if0_12345678` |
| `DB_PASS` | password database |

**c. Deploy** — tab **Actions → Deploy ke Hosting → Run workflow** (atau cukup push/commit apa saja).
Setelah hijau ✅, buka subdomain hosting kamu. Setiap edit + commit berikutnya otomatis ter-upload.

> Folder upload default `/htdocs/` (InfinityFree). Untuk cPanel biasanya ganti `server-dir` di
> `deploy.yml` menjadi `/public_html/`.

---

## 💻 Jalankan di laptop (XAMPP / Laragon)
1. Copy folder ke `htdocs`, nyalakan Apache + MySQL.
2. phpMyAdmin → buat database `pasarbebas` → Import `database.sql`.
3. Buka `http://localhost/NAMA-FOLDER/`.

## 🗄️ Tabel
`categories` · `products` · `orders` · `order_items`
