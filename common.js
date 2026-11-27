// =========================================================
//  Fungsi bersama untuk halaman toko & admin
// =========================================================
const CATEGORIES = {
  "Elektronik": "📱", "Fashion": "👕", "Kendaraan": "🏍️", "Rumah Tangga": "🛋️",
  "Hobi": "🎮", "Makanan": "🍜", "Hewan": "🐱", "Lainnya": "📦",
};
const SHIPPING = { reguler: ["Reguler", 10000], express: ["Express", 25000], cod: ["COD / Ambil sendiri", 0] };
const PAYMENTS = ["Transfer Bank", "E-Wallet", "COD"];
const STATUSES = ["Menunggu Pembayaran", "Diproses", "Dikirim", "Selesai", "Dibatalkan"];

// ---- Penyimpanan di browser ----
const local = {
  get(k, d) { try { const v = localStorage.getItem(k); return v === null ? d : JSON.parse(v); } catch { return d; } },
  set(k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch {} },
  del(k)    { try { localStorage.removeItem(k); } catch {} },
};

// ---- Login ----
const Auth = {
  get token() { return local.get("pb_token", null); },
  get user()  { return local.get("pb_user", null); },
  get isAdmin() { return this.user?.role === "admin"; },
  save(token, user) { local.set("pb_token", token); local.set("pb_user", user); },
  logout() { local.del("pb_token"); local.del("pb_user"); },
};

// ---- Panggil API ----
async function api(path, { method = "GET", body } = {}) {
  const headers = { "content-type": "application/json" };
  if (Auth.token) headers.authorization = "Bearer " + Auth.token;
  const res = await fetch("/api" + path, { method, headers, body: body ? JSON.stringify(body) : undefined });
  const data = await res.json().catch(() => ({ error: "Server tidak merespon dengan benar." }));
  if (res.status === 401 && Auth.token && path !== "/login") Auth.logout();
  if (!res.ok) throw new Error(data.error || "Terjadi kesalahan.");
  return data;
}

// ---- Helper tampilan ----
const rupiah = (n) => "Rp" + Number(n || 0).toLocaleString("id-ID");
const esc = (s) => String(s ?? "").replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
const tanggal = (iso) => new Date(iso).toLocaleString("id-ID", { day: "2-digit", month: "short", year: "numeric", hour: "2-digit", minute: "2-digit" });
const waLink = (p) => { const d = String(p || "").replace(/\D/g, ""); return "https://wa.me/" + (d.startsWith("0") ? "62" + d.slice(1) : d); };

function toast(msg, isError = false) {
  let t = document.getElementById("toast");
  if (!t) { t = document.createElement("div"); t.id = "toast"; t.className = "toast"; document.body.appendChild(t); }
  t.textContent = msg; t.classList.toggle("err", isError); t.classList.add("show");
  clearTimeout(t._t); t._t = setTimeout(() => t.classList.remove("show"), 2600);
}

// Kunci tombol submit selama proses
async function withBusy(form, fn) {
  const btn = form.querySelector("button[type=submit], button:not([type])");
  const label = btn?.textContent; if (btn) { btn.disabled = true; btn.textContent = "Memproses..."; }
  try { await fn(); } catch (e) { toast(e.message, true); }
  finally { if (btn && document.body.contains(btn)) { btn.disabled = false; btn.textContent = label; } }
}
