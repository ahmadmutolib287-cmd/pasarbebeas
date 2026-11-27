// =========================================================
//  PasarBebas — Backend API (Netlify Functions + Netlify Blobs)
//  Semua request ke /api/* masuk ke sini.
//  Role: "admin" & "pengguna"
// =========================================================
import { getStore } from "@netlify/blobs";
import crypto from "node:crypto";

export const config = { path: "/api/*" };

// ---- Setting (isi lewat Netlify → Project configuration → Environment variables) ----
const SECRET     = process.env.JWT_SECRET     || "ganti-secret-ini-di-netlify";
const ADMIN_USER = process.env.ADMIN_USERNAME || "admin";
const ADMIN_PASS = process.env.ADMIN_PASSWORD || "admin123";

const CATEGORIES = {
  "Elektronik": "📱", "Fashion": "👕", "Kendaraan": "🏍️", "Rumah Tangga": "🛋️",
  "Hobi": "🎮", "Makanan": "🍜", "Hewan": "🐱", "Lainnya": "📦",
};
const SHIPPING = { reguler: ["Reguler", 10000], express: ["Express", 25000], cod: ["COD / Ambil sendiri", 0] };
const PAYMENTS = ["Transfer Bank", "E-Wallet", "COD"];
const STATUSES = ["Menunggu Pembayaran", "Diproses", "Dikirim", "Selesai", "Dibatalkan"];
const ROLES    = ["admin", "pengguna"];

// ---------------- Helper ----------------
class HttpError extends Error { constructor(status, msg) { super(msg); this.status = status; } }
const json = (data, status = 200) =>
  new Response(JSON.stringify(data), { status, headers: { "content-type": "application/json; charset=utf-8" } });
const db = () => getStore({ name: "pasarbebas", consistency: "strong" });
const read  = async (key) => (await db().get(key, { type: "json" })) || [];
const write = (key, val) => db().setJSON(key, val);
const str = (v, max = 200) => String(v ?? "").trim().slice(0, max);

function hashPassword(pw, salt = crypto.randomBytes(16).toString("hex")) {
  return salt + ":" + crypto.scryptSync(pw, salt, 64).toString("hex");
}
function checkPassword(pw, stored) {
  const [salt, hash] = String(stored).split(":");
  if (!salt || !hash) return false;
  const a = Buffer.from(hash, "hex"), b = crypto.scryptSync(pw, salt, 64);
  return a.length === b.length && crypto.timingSafeEqual(a, b);
}
const b64 = (s) => Buffer.from(s).toString("base64url");
const sign = (data) => crypto.createHmac("sha256", SECRET).update(data).digest("base64url");
function makeToken(username) {
  const body = b64(JSON.stringify({ u: username, exp: Date.now() + 7 * 864e5 })); // berlaku 7 hari
  return body + "." + sign(body);
}
function readToken(token) {
  const [body, sig] = String(token || "").split(".");
  if (!body || !sig) return null;
  const expected = sign(body);
  if (sig.length !== expected.length || !crypto.timingSafeEqual(Buffer.from(sig), Buffer.from(expected))) return null;
  try { const p = JSON.parse(Buffer.from(body, "base64url").toString()); return p.exp > Date.now() ? p : null; }
  catch { return null; }
}
const publicUser = ({ password, ...u }) => u;

// ---------------- Data awal ----------------
async function seed() {
  let users = await read("users");
  if (!users.length) {
    users = [
      { username: ADMIN_USER, name: "Administrator", phone: "", role: "admin",    password: hashPassword(ADMIN_PASS), created: new Date().toISOString() },
      { username: "budi",     name: "Budi Santoso",  phone: "081234567890", role: "pengguna", password: hashPassword("budi123"), created: new Date().toISOString() },
    ];
    await write("users", users);
  }
  let products = await read("products");
  if (!products.length) {
    const rows = [
      ["iPhone 13 128GB Mulus", 6500000, "Elektronik", "Bekas", "Jakarta Selatan", "📱", "Battery health 88%, fullset dus."],
      ["Laptop Asus Vivobook 14", 7200000, "Elektronik", "Baru", "Surabaya", "💻", "Garansi resmi 2 tahun."],
      ["Honda Beat 2021 Pajak Hidup", 13500000, "Kendaraan", "Bekas", "Bekasi", "🛵", "Surat lengkap, mesin halus."],
      ["Sepatu Sneakers Putih Size 42", 350000, "Fashion", "Baru", "Bandung", "👟", ""],
      ["Kemeja Batik Pria Premium", 185000, "Fashion", "Baru", "Solo", "👔", "Bahan katun, tersedia M-XXL."],
      ["Sofa 3 Dudukan Abu-abu", 2100000, "Rumah Tangga", "Bekas", "Depok", "🛋️", "Pemakaian 1 tahun, ambil di tempat."],
      ["Rice Cooker Miyako 1.8L", 275000, "Rumah Tangga", "Baru", "Medan", "🍚", ""],
      ["PS5 Digital + 2 Stik", 6800000, "Hobi", "Bekas", "Tangerang", "🎮", "Bonus 3 game digital."],
      ["Gitar Akustik Yamaha F310", 1350000, "Hobi", "Bekas", "Yogyakarta", "🎸", ""],
      ["Keripik Pedas Homemade 250g", 25000, "Makanan", "Baru", "Malang", "🌶️", "Level pedas 1-5."],
      ["Kopi Gayo Arabika 500g", 120000, "Makanan", "Baru", "Aceh", "☕", "Biji / bubuk."],
      ["Anak Kucing Persia 3 Bulan", 1500000, "Hewan", "Baru", "Bogor", "🐱", "Sudah vaksin & obat cacing."],
      ["Sepeda Lipat 20 inch", 1800000, "Kendaraan", "Bekas", "Semarang", "🚲", ""],
      ["Tanaman Monstera Pot Besar", 150000, "Lainnya", "Baru", "Lembang", "🪴", ""],
      ["Headphone Bluetooth Sony", 950000, "Elektronik", "Baru", "Makassar", "🎧", ""],
      ["Jam Tangan Casio Original", 650000, "Fashion", "Bekas", "Palembang", "⌚", "Mulus, tali baru."],
    ];
    products = rows.map((r, i) => ({
      id: i + 1, name: r[0], price: r[1], cat: r[2], cond: r[3], loc: r[4], emoji: r[5], desc: r[6],
      seller: ADMIN_USER, sellerName: "PasarBebas Official", sellerPhone: "081200000000", created: new Date().toISOString(),
    }));
    await write("products", products);
  }
  return users;
}

// ---------------- Router ----------------
export default async (req) => {
  try {
    const url = new URL(req.url);
    const parts = url.pathname.replace(/^\/api\/?/, "").split("/").filter(Boolean);
    const [resource, id] = parts;
    const method = req.method;
    const body = ["POST", "PATCH", "PUT"].includes(method) ? await req.json().catch(() => ({})) : {};

    const users = await seed();
    const tok = readToken((req.headers.get("authorization") || "").replace(/^Bearer\s+/i, ""));
    const me = tok ? users.find((u) => u.username === tok.u) || null : null;
    const needLogin = () => { if (!me) throw new HttpError(401, "Silakan login dulu."); };
    const needAdmin = () => { needLogin(); if (me.role !== "admin") throw new HttpError(403, "Khusus admin."); };

    // ---------- AUTH ----------
    if (resource === "register" && method === "POST") {
      const username = str(body.username, 30).toLowerCase();
      const name = str(body.name, 60), phone = str(body.phone, 20), password = String(body.password || "");
      if (!/^[a-z0-9_]{3,30}$/.test(username)) throw new HttpError(400, "Username 3-30 karakter (huruf kecil, angka, _).");
      if (!name) throw new HttpError(400, "Nama wajib diisi.");
      if (password.length < 6) throw new HttpError(400, "Password minimal 6 karakter.");
      if (users.some((u) => u.username === username)) throw new HttpError(409, "Username sudah dipakai.");
      const user = { username, name, phone, role: "pengguna", password: hashPassword(password), created: new Date().toISOString() };
      users.push(user); await write("users", users);
      return json({ token: makeToken(username), user: publicUser(user) }, 201);
    }
    if (resource === "login" && method === "POST") {
      const user = users.find((u) => u.username === str(body.username, 30).toLowerCase());
      if (!user || !checkPassword(String(body.password || ""), user.password)) throw new HttpError(401, "Username atau password salah.");
      return json({ token: makeToken(user.username), user: publicUser(user) });
    }
    if (resource === "me" && method === "GET") { needLogin(); return json({ user: publicUser(me) }); }

    // ---------- PRODUK ----------
    if (resource === "products") {
      let products = await read("products");
      if (method === "GET" && !id) {
        const q = str(url.searchParams.get("q")).toLowerCase(), cat = url.searchParams.get("cat") || "";
        const cond = url.searchParams.get("cond") || "", sort = url.searchParams.get("sort") || "new";
        const seller = url.searchParams.get("seller") || "";
        let list = products.filter((p) =>
          (!cat || p.cat === cat) && (!cond || p.cond === cond) && (!seller || p.seller === seller) &&
          (!q || (p.name + " " + p.loc).toLowerCase().includes(q)));
        list.sort(sort === "low" ? (a, b) => a.price - b.price : sort === "high" ? (a, b) => b.price - a.price : (a, b) => b.id - a.id);
        return json({ products: list });
      }
      if (method === "GET" && id) {
        const p = products.find((x) => x.id === Number(id));
        if (!p) throw new HttpError(404, "Produk tidak ditemukan.");
        return json({ product: p });
      }
      if (method === "POST") {
        needLogin();
        const name = str(body.name, 120), price = Math.floor(Number(body.price) || 0), cat = body.cat;
        const cond = body.cond === "Bekas" ? "Bekas" : "Baru", loc = str(body.loc, 80);
        if (!name) throw new HttpError(400, "Nama barang wajib diisi.");
        if (price < 1000 || price > 1e10) throw new HttpError(400, "Harga minimal Rp1.000.");
        if (!CATEGORIES[cat]) throw new HttpError(400, "Kategori tidak valid.");
        if (!loc) throw new HttpError(400, "Lokasi wajib diisi.");
        const product = {
          id: Math.max(0, ...products.map((p) => p.id)) + 1, name, price, cat, cond, loc,
          emoji: [...str(body.emoji, 8)].slice(0, 2).join("") || CATEGORIES[cat], desc: str(body.desc, 1000),
          seller: me.username, sellerName: me.name, sellerPhone: str(body.phone, 20) || me.phone,
          created: new Date().toISOString(),
        };
        products.push(product); await write("products", products);
        return json({ product }, 201);
      }
      if (method === "DELETE" && id) {
        needLogin();
        const p = products.find((x) => x.id === Number(id));
        if (!p) throw new HttpError(404, "Produk tidak ditemukan.");
        if (me.role !== "admin" && p.seller !== me.username) throw new HttpError(403, "Kamu hanya bisa menghapus iklan sendiri.");
        await write("products", products.filter((x) => x.id !== p.id));
        return json({ ok: true });
      }
    }

    // ---------- PESANAN ----------
    if (resource === "orders") {
      needLogin();
      let orders = await read("orders");
      if (method === "GET") {
        const list = me.role === "admin" && url.searchParams.get("all") === "1" ? orders : orders.filter((o) => o.buyer === me.username);
        return json({ orders: [...list].reverse() });
      }
      if (method === "POST") {
        const products = await read("products");
        const items = [];
        for (const it of Array.isArray(body.items) ? body.items : []) {
          const p = products.find((x) => x.id === Number(it.id));
          const qty = Math.min(99, Math.max(1, Math.floor(Number(it.qty) || 0)));
          if (p) items.push({ id: p.id, name: p.name, emoji: p.emoji, price: p.price, qty, seller: p.seller });
        }
        if (!items.length) throw new HttpError(400, "Keranjang kosong atau barang sudah tidak tersedia.");
        const nama = str(body.nama, 60), hp = str(body.hp, 20), alamat = str(body.alamat, 300);
        if (!nama || !hp || !alamat) throw new HttpError(400, "Nama, No. HP, dan alamat wajib diisi.");
        const ship = SHIPPING[body.ship] ? body.ship : "reguler";
        const bayar = PAYMENTS.includes(body.bayar) ? body.bayar : PAYMENTS[0];
        const subtotal = items.reduce((s, i) => s + i.price * i.qty, 0);
        const d = new Date();
        const order = {
          code: "PB" + d.toISOString().slice(2, 10).replace(/-/g, "") + crypto.randomInt(1000, 9999),
          buyer: me.username, nama, hp, alamat, items,
          shipping: SHIPPING[ship][0], ongkir: SHIPPING[ship][1], payment: bayar,
          subtotal, total: subtotal + SHIPPING[ship][1], status: STATUSES[0], created: d.toISOString(),
        };
        orders.push(order); await write("orders", orders);
        return json({ order }, 201);
      }
      if (method === "PATCH" && id) {
        needAdmin();
        const o = orders.find((x) => x.code === id);
        if (!o) throw new HttpError(404, "Pesanan tidak ditemukan.");
        if (!STATUSES.includes(body.status)) throw new HttpError(400, "Status tidak valid.");
        o.status = body.status; await write("orders", orders);
        return json({ order: o });
      }
    }

    // ---------- PENGGUNA (admin) ----------
    if (resource === "users") {
      needAdmin();
      if (method === "GET") return json({ users: users.map(publicUser) });
      const target = users.find((u) => u.username === id);
      if (!target) throw new HttpError(404, "Pengguna tidak ditemukan.");
      if (target.username === me.username) throw new HttpError(400, "Tidak bisa mengubah/menghapus akun sendiri.");
      if (method === "PATCH") {
        if (!ROLES.includes(body.role)) throw new HttpError(400, "Role tidak valid.");
        target.role = body.role; await write("users", users);
        return json({ user: publicUser(target) });
      }
      if (method === "DELETE") {
        await write("users", users.filter((u) => u.username !== id));
        return json({ ok: true });
      }
    }

    // ---------- STATISTIK (admin) ----------
    if (resource === "stats" && method === "GET") {
      needAdmin();
      const [products, orders] = await Promise.all([read("products"), read("orders")]);
      const valid = orders.filter((o) => o.status !== "Dibatalkan");
      const byStatus = Object.fromEntries(STATUSES.map((s) => [s, orders.filter((o) => o.status === s).length]));
      return json({
        products: products.length, users: users.length, orders: orders.length,
        revenue: valid.reduce((s, o) => s + o.total, 0), byStatus,
        latest: [...orders].reverse().slice(0, 5),
      });
    }

    throw new HttpError(404, "Endpoint tidak ditemukan.");
  } catch (err) {
    if (err instanceof HttpError) return json({ error: err.message }, err.status);
    console.error(err);
    return json({ error: "Terjadi kesalahan di server." }, 500);
  }
};
