<?php
/* =========================================================
   PasarBebas — Contoh E-Commerce Jual Beli Apa Aja
   PHP + MySQL (PDO)
   Halaman: home, detail, jual, cart, checkout, sukses, pesanan
   ========================================================= */
session_start();
require __DIR__ . '/config.php';

$shipping = ['reguler' => ['Reguler', 10000], 'express' => ['Express', 25000], 'cod' => ['COD / Ambil sendiri', 0]];
$payments = ['Transfer Bank', 'E-Wallet', 'COD'];

/* ---------- Helper ---------- */
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function rupiah($n) { return 'Rp' . number_format((int)$n, 0, ',', '.'); }
function go($url) { header("Location: $url"); exit; }
function flash($msg = null) {
    if ($msg !== null) { $_SESSION['flash'] = $msg; return null; }
    $m = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $m;
}
function wa($phone) { $p = preg_replace('/\D/', '', $phone); return 'https://wa.me/' . (str_starts_with($p, '0') ? '62' . substr($p, 1) : $p); }

/* ---------- Data dasar ---------- */
$categories = $pdo->query("SELECT * FROM categories ORDER BY id")->fetchAll();
$catById = array_column($categories, null, 'id');

$_SESSION['cart'] = $_SESSION['cart'] ?? [];
$cart = &$_SESSION['cart'];

/* ---------- Aksi POST ---------- */
$action = $_POST['action'] ?? '';
$errors = [];

if ($action === 'add_cart') {
    $id = (int)$_POST['id'];
    $st = $pdo->prepare("SELECT name FROM products WHERE id = ?"); $st->execute([$id]);
    if ($name = $st->fetchColumn()) { $cart[$id] = ($cart[$id] ?? 0) + 1; flash("🛒 $name masuk keranjang"); }
    go($_POST['back'] ?? '?');
}
if ($action === 'qty') {
    $id = (int)$_POST['id'];
    $cart[$id] = ($cart[$id] ?? 0) + (int)$_POST['d'];
    if ($cart[$id] <= 0) unset($cart[$id]);
    go('?page=cart');
}
if ($action === 'remove') { unset($cart[(int)$_POST['id']]); go('?page=cart'); }

if ($action === 'sell') {
    $f = array_map('trim', $_POST);
    $price = (int)($f['price'] ?? 0);
    $catId = (int)($f['category_id'] ?? 0);
    $cond  = in_array($f['condition'] ?? '', ['Baru', 'Bekas']) ? $f['condition'] : 'Baru';
    if (($f['name'] ?? '') === '')        $errors[] = 'Nama barang wajib diisi.';
    if ($price < 1000)                    $errors[] = 'Harga minimal Rp1.000.';
    if (!isset($catById[$catId]))         $errors[] = 'Kategori tidak valid.';
    if (($f['location'] ?? '') === '')    $errors[] = 'Lokasi wajib diisi.';
    if (($f['seller_name'] ?? '') === '') $errors[] = 'Nama penjual wajib diisi.';
    if (!$errors) {
        $emoji = mb_substr($f['emoji'] ?? '', 0, 2) ?: $catById[$catId]['icon'];
        $pdo->prepare("INSERT INTO products (category_id, name, price, `condition`, location, emoji, seller_name, seller_phone, description)
                       VALUES (?,?,?,?,?,?,?,?,?)")
            ->execute([$catId, $f['name'], $price, $cond, $f['location'], $emoji, $f['seller_name'],
                       ($f['seller_phone'] ?? '') ?: null, ($f['description'] ?? '') ?: null]);
        flash('✅ Iklan "' . $f['name'] . '" berhasil dipasang!');
        go('?page=detail&id=' . $pdo->lastInsertId());
    }
}

/* ---------- Isi keranjang dari DB ---------- */
$cartItems = []; $subtotal = 0; $cartCount = 0;
if ($cart) {
    $ids = array_keys($cart);
    $st = $pdo->prepare("SELECT * FROM products WHERE id IN (" . implode(',', array_fill(0, count($ids), '?')) . ")");
    $st->execute($ids);
    foreach ($st->fetchAll() as $p) {
        $qty = $cart[$p['id']];
        $cartItems[] = ['p' => $p, 'qty' => $qty, 'sum' => $p['price'] * $qty];
        $subtotal += $p['price'] * $qty; $cartCount += $qty;
    }
}

if ($action === 'checkout') {
    $nama = trim($_POST['nama'] ?? ''); $hp = trim($_POST['hp'] ?? ''); $alamat = trim($_POST['alamat'] ?? '');
    $ship = isset($shipping[$_POST['ship'] ?? '']) ? $_POST['ship'] : 'reguler';
    $bayar = in_array($_POST['bayar'] ?? '', $payments) ? $_POST['bayar'] : 'Transfer Bank';
    if (!$cartItems)                                  $errors[] = 'Keranjang masih kosong.';
    if ($nama === '' || $hp === '' || $alamat === '') $errors[] = 'Nama, No. HP, dan alamat wajib diisi.';
    if (!$errors) {
        $kode = 'PB' . date('ymd') . random_int(1000, 9999);
        $ongkir = $shipping[$ship][1];
        $pdo->beginTransaction();
        try {
            $pdo->prepare("INSERT INTO orders (order_code, customer_name, phone, address, shipping, shipping_cost, payment, subtotal, total)
                           VALUES (?,?,?,?,?,?,?,?,?)")
                ->execute([$kode, $nama, $hp, $alamat, $shipping[$ship][0], $ongkir, $bayar, $subtotal, $subtotal + $ongkir]);
            $orderId = $pdo->lastInsertId();
            $ins = $pdo->prepare("INSERT INTO order_items (order_id, product_id, product_name, price, qty) VALUES (?,?,?,?,?)");
            foreach ($cartItems as $it) $ins->execute([$orderId, $it['p']['id'], $it['p']['name'], $it['p']['price'], $it['qty']]);
            $pdo->commit();
        } catch (Throwable $ex) {
            $pdo->rollBack();
            throw $ex;
        }
        $cart = [];
        $_SESSION['last_order'] = $kode;
        go('?page=sukses');
    }
}

/* ---------- Routing ---------- */
$page = $_GET['page'] ?? 'home';
$msg  = flash();

if ($page === 'home') {
    $q    = trim($_GET['q'] ?? '');
    $cat  = (int)($_GET['cat'] ?? 0);
    $cond = in_array($_GET['cond'] ?? '', ['Baru', 'Bekas']) ? $_GET['cond'] : '';
    $sort = $_GET['sort'] ?? 'new';
    $order = ['low' => 'p.price ASC', 'high' => 'p.price DESC'][$sort] ?? 'p.id DESC';

    $sql = "SELECT p.*, c.name AS cat_name FROM products p JOIN categories c ON c.id = p.category_id WHERE 1";
    $params = [];
    if ($q !== '') { $sql .= " AND (p.name LIKE ? OR p.location LIKE ?)"; $params[] = "%$q%"; $params[] = "%$q%"; }
    if ($cat)      { $sql .= " AND p.category_id = ?"; $params[] = $cat; }
    if ($cond)     { $sql .= " AND p.`condition` = ?"; $params[] = $cond; }
    $st = $pdo->prepare("$sql ORDER BY $order"); $st->execute($params);
    $list = $st->fetchAll();
    $back = '?' . http_build_query(array_filter(['q' => $q, 'cat' => $cat, 'cond' => $cond, 'sort' => $sort !== 'new' ? $sort : '']));
}
if ($page === 'detail') {
    $st = $pdo->prepare("SELECT p.*, c.name AS cat_name FROM products p JOIN categories c ON c.id = p.category_id WHERE p.id = ?");
    $st->execute([(int)($_GET['id'] ?? 0)]);
    $product = $st->fetch();
}
if ($page === 'sukses' && !empty($_SESSION['last_order'])) {
    $st = $pdo->prepare("SELECT * FROM orders WHERE order_code = ?"); $st->execute([$_SESSION['last_order']]);
    $order = $st->fetch();
    $st = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?"); $st->execute([$order['id']]);
    $orderItems = $st->fetchAll();
}
if ($page === 'pesanan') {
    $orders = $pdo->query("SELECT o.*, (SELECT SUM(qty) FROM order_items WHERE order_id = o.id) AS jml
                           FROM orders o ORDER BY o.id DESC LIMIT 50")->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>PasarBebas — Jual Beli Apa Aja</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>

<header>
  <nav class="nav">
    <a href="?" class="logo">Pasar<span>Bebas</span></a>
    <form class="search" method="get">
      <input name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="Cari apa aja... HP, motor, baju, kucing">
      <button>🔍</button>
    </form>
    <a class="nav-btn" href="?page=pesanan">📋 Pesanan</a>
    <a class="nav-btn btn-sell" href="?page=jual">+ Jual Barang</a>
    <a class="nav-btn" href="?page=cart">🛒 Keranjang <span class="badge"><?= $cartCount ?></span></a>
  </nav>
</header>

<main class="container">
  <?php if ($msg): ?><div class="alert ok"><?= e($msg) ?></div><?php endif; ?>
  <?php if ($errors): ?><div class="alert err"><?= implode('<br>', array_map('e', $errors)) ?></div><?php endif; ?>

<?php if ($page === 'detail'): ?>
  <!-- ================= DETAIL PRODUK ================= -->
  <?php if (!$product): ?>
    <div class="panel"><p class="empty">Produk tidak ditemukan.</p><a class="btn-full" href="?">Kembali</a></div>
  <?php else: ?>
  <div class="panel detail">
    <div class="detail-img"><span class="tag <?= e($product['condition']) ?>"><?= e($product['condition']) ?></span><?= e($product['emoji']) ?></div>
    <div class="detail-info">
      <div class="meta"><?= e($product['cat_name']) ?></div>
      <h2><?= e($product['name']) ?></h2>
      <div class="price big"><?= rupiah($product['price']) ?></div>
      <p class="meta">📍 <?= e($product['location']) ?> · Diiklankan <?= date('d M Y', strtotime($product['created_at'])) ?></p>
      <p class="desc"><?= nl2br(e($product['description'] ?: 'Tidak ada deskripsi.')) ?></p>
      <div class="seller">👤 <b><?= e($product['seller_name']) ?></b>
        <?php if ($product['seller_phone']): ?> · <a href="<?= e(wa($product['seller_phone'])) ?>" target="_blank">💬 Chat WhatsApp</a><?php endif; ?>
      </div>
      <form method="post">
        <input type="hidden" name="action" value="add_cart"><input type="hidden" name="id" value="<?= $product['id'] ?>">
        <input type="hidden" name="back" value="?page=detail&id=<?= $product['id'] ?>">
        <button class="btn-full">+ Masukkan Keranjang</button>
      </form>
      <a class="btn-full btn-ghost" href="?">← Kembali</a>
    </div>
  </div>
  <?php endif; ?>

<?php elseif ($page === 'jual'): ?>
  <!-- ================= JUAL BARANG ================= -->
  <div class="panel">
    <h2>📦 Jual Barang</h2>
    <form class="form" method="post" action="?page=jual">
      <input type="hidden" name="action" value="sell">
      <label>Nama barang *</label>
      <input name="name" required value="<?= e($_POST['name'] ?? '') ?>" placeholder="cth: Sepeda lipat bekas">
      <div class="row">
        <div><label>Harga (Rp) *</label><input name="price" type="number" min="1000" required value="<?= e($_POST['price'] ?? '') ?>" placeholder="250000"></div>
        <div><label>Kondisi</label><select name="condition"><option>Baru</option><option>Bekas</option></select></div>
      </div>
      <div class="row">
        <div><label>Kategori</label>
          <select name="category_id"><?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>"><?= $c['icon'] ?> <?= e($c['name']) ?></option><?php endforeach; ?></select>
        </div>
        <div><label>Lokasi *</label><input name="location" required value="<?= e($_POST['location'] ?? '') ?>" placeholder="cth: Bandung"></div>
      </div>
      <label>Deskripsi</label>
      <textarea name="description" rows="3" placeholder="Kondisi, kelengkapan, alasan jual..."><?= e($_POST['description'] ?? '') ?></textarea>
      <div class="row">
        <div><label>Nama penjual *</label><input name="seller_name" required value="<?= e($_POST['seller_name'] ?? '') ?>"></div>
        <div><label>No. WhatsApp</label><input name="seller_phone" type="tel" value="<?= e($_POST['seller_phone'] ?? '') ?>" placeholder="08xxxxxxxxxx"></div>
      </div>
      <label>Emoji gambar (opsional)</label>
      <input name="emoji" maxlength="4" placeholder="cth: 🚲">
      <button class="btn-full">Pasang Iklan</button>
      <a class="btn-full btn-ghost" href="?">Batal</a>
    </form>
  </div>

<?php elseif ($page === 'cart'): ?>
  <!-- ================= KERANJANG ================= -->
  <div class="panel">
    <h2>🛒 Keranjang Belanja</h2>
    <?php if (!$cartItems): ?>
      <p class="empty">Keranjang masih kosong 🛍️</p><a class="btn-full" href="?">Mulai Belanja</a>
    <?php else: foreach ($cartItems as $it): $p = $it['p']; ?>
      <div class="ci">
        <div class="ci-emoji"><?= e($p['emoji']) ?></div>
        <div class="ci-info">
          <a href="?page=detail&id=<?= $p['id'] ?>"><strong><?= e($p['name']) ?></strong></a>
          <div class="price small"><?= rupiah($p['price']) ?></div>
          <div class="qty">
            <form method="post"><input type="hidden" name="action" value="qty"><input type="hidden" name="id" value="<?= $p['id'] ?>"><input type="hidden" name="d" value="-1"><button>−</button></form>
            <b><?= $it['qty'] ?></b>
            <form method="post"><input type="hidden" name="action" value="qty"><input type="hidden" name="id" value="<?= $p['id'] ?>"><input type="hidden" name="d" value="1"><button>+</button></form>
            <form method="post"><input type="hidden" name="action" value="remove"><input type="hidden" name="id" value="<?= $p['id'] ?>"><button class="remove">Hapus</button></form>
          </div>
        </div>
        <strong><?= rupiah($it['sum']) ?></strong>
      </div>
    <?php endforeach; ?>
      <div class="total"><span>Subtotal</span><span><?= rupiah($subtotal) ?></span></div>
      <a class="btn-full" href="?page=checkout">Lanjut Checkout</a>
      <a class="btn-full btn-ghost" href="?">Belanja Lagi</a>
    <?php endif; ?>
  </div>

<?php elseif ($page === 'checkout'): ?>
  <!-- ================= CHECKOUT ================= -->
  <div class="panel">
    <h2>💳 Checkout</h2>
    <?php if (!$cartItems): ?>
      <p class="empty">Keranjang kosong.</p><a class="btn-full" href="?">Kembali</a>
    <?php else: ?>
    <form class="form" method="post" action="?page=checkout">
      <input type="hidden" name="action" value="checkout">
      <label>Nama penerima *</label><input name="nama" required value="<?= e($_POST['nama'] ?? '') ?>">
      <label>No. HP *</label><input name="hp" type="tel" required value="<?= e($_POST['hp'] ?? '') ?>" placeholder="08xxxxxxxxxx">
      <label>Alamat lengkap *</label><textarea name="alamat" rows="3" required><?= e($_POST['alamat'] ?? '') ?></textarea>
      <div class="row">
        <div><label>Pengiriman</label>
          <select name="ship" id="ship" onchange="hitung()">
            <?php foreach ($shipping as $k => $s): ?><option value="<?= $k ?>" data-ongkir="<?= $s[1] ?>"><?= $s[0] ?> — <?= $s[1] ? rupiah($s[1]) : 'Gratis' ?></option><?php endforeach; ?>
          </select>
        </div>
        <div><label>Pembayaran</label>
          <select name="bayar"><?php foreach ($payments as $pm): ?><option><?= $pm ?></option><?php endforeach; ?></select>
        </div>
      </div>
      <div class="sub"><span>Subtotal (<?= $cartCount ?> barang)</span><span><?= rupiah($subtotal) ?></span></div>
      <div class="sub"><span>Ongkir</span><span id="ongkir"></span></div>
      <div class="total"><span>Total bayar</span><span id="grand"></span></div>
      <button class="btn-full">Bayar Sekarang</button>
    </form>
    <script>
      const sub = <?= $subtotal ?>, rp = n => 'Rp' + n.toLocaleString('id-ID');
      function hitung(){ const o = +document.querySelector('#ship option:checked').dataset.ongkir;
        document.getElementById('ongkir').textContent = o ? rp(o) : 'Gratis';
        document.getElementById('grand').textContent = rp(sub + o); }
      hitung();
    </script>
    <?php endif; ?>
  </div>

<?php elseif ($page === 'sukses' && !empty($order)): ?>
  <!-- ================= SUKSES ================= -->
  <div class="panel center">
    <div class="huge">🎉</div>
    <h2>Pesanan Berhasil!</h2>
    <p>Kode pesanan: <strong><?= e($order['order_code']) ?></strong> · Status: <span class="status"><?= e($order['status']) ?></span></p>
    <table>
      <tr><th>Barang</th><th>Qty</th><th>Harga</th></tr>
      <?php foreach ($orderItems as $i): ?><tr><td><?= e($i['product_name']) ?></td><td><?= $i['qty'] ?></td><td><?= rupiah($i['price'] * $i['qty']) ?></td></tr><?php endforeach; ?>
      <tr><td colspan="2">Ongkir (<?= e($order['shipping']) ?>)</td><td><?= rupiah($order['shipping_cost']) ?></td></tr>
      <tr><th colspan="2">Total</th><th><?= rupiah($order['total']) ?></th></tr>
    </table>
    <p class="meta" style="margin-top:14px">Dikirim ke <?= e($order['customer_name']) ?> — <?= e($order['address']) ?> · Bayar via <?= e($order['payment']) ?></p>
    <a class="btn-full" href="?">Kembali Belanja</a>
  </div>

<?php elseif ($page === 'pesanan'): ?>
  <!-- ================= DAFTAR PESANAN ================= -->
  <div class="panel wide">
    <h2>📋 Daftar Pesanan</h2>
    <?php if (!$orders): ?><p class="empty">Belum ada pesanan.</p><?php else: ?>
    <div style="overflow-x:auto"><table>
      <tr><th>Kode</th><th>Tanggal</th><th>Pembeli</th><th>Barang</th><th>Pembayaran</th><th>Total</th><th>Status</th></tr>
      <?php foreach ($orders as $o): ?>
      <tr><td><b><?= e($o['order_code']) ?></b></td><td><?= date('d/m/Y H:i', strtotime($o['created_at'])) ?></td>
          <td><?= e($o['customer_name']) ?></td><td><?= (int)$o['jml'] ?></td><td><?= e($o['payment']) ?></td>
          <td><?= rupiah($o['total']) ?></td><td><span class="status"><?= e($o['status']) ?></span></td></tr>
      <?php endforeach; ?>
    </table></div>
    <?php endif; ?>
  </div>

<?php else: ?>
  <!-- ================= HALAMAN UTAMA ================= -->
  <div class="hero-box">
    <div>
      <h1>Jual Beli Apa Aja, Gampang!</h1>
      <p>Barang baru atau bekas, dari elektronik sampai kebutuhan dapur. Pasang iklan gratis.</p>
      <a class="cta" href="?page=jual">Mulai Jualan Sekarang</a>
    </div>
    <div class="hero-emoji">🛍️</div>
  </div>

  <h2 class="section-title">Kategori</h2>
  <div class="cats">
    <a class="cat <?= !$cat ? 'active' : '' ?>" href="?<?= http_build_query(array_filter(['q' => $q])) ?>">🏪 Semua</a>
    <?php foreach ($categories as $c): ?>
      <a class="cat <?= $cat === (int)$c['id'] ? 'active' : '' ?>" href="?<?= http_build_query(array_filter(['cat' => $c['id'], 'q' => $q])) ?>"><?= $c['icon'] ?> <?= e($c['name']) ?></a>
    <?php endforeach; ?>
  </div>

  <div class="toolbar">
    <strong><?= count($list) ?> produk<?= $q !== '' ? ' untuk "' . e($q) . '"' : '' ?></strong>
    <form method="get">
      <input type="hidden" name="q" value="<?= e($q) ?>"><?php if ($cat): ?><input type="hidden" name="cat" value="<?= $cat ?>"><?php endif; ?>
      <select name="cond" onchange="this.form.submit()">
        <option value="">Semua kondisi</option>
        <option <?= $cond === 'Baru' ? 'selected' : '' ?>>Baru</option>
        <option <?= $cond === 'Bekas' ? 'selected' : '' ?>>Bekas</option>
      </select>
      <select name="sort" onchange="this.form.submit()">
        <option value="new">Terbaru</option>
        <option value="low"  <?= $sort === 'low' ? 'selected' : '' ?>>Harga terendah</option>
        <option value="high" <?= $sort === 'high' ? 'selected' : '' ?>>Harga tertinggi</option>
      </select>
    </form>
  </div>

  <div class="grid">
    <?php if (!$list): ?><div class="empty">😕 Barang tidak ditemukan. Coba kata kunci lain.</div><?php endif; ?>
    <?php foreach ($list as $p): ?>
      <div class="card">
        <a href="?page=detail&id=<?= $p['id'] ?>" class="thumb"><span class="tag <?= e($p['condition']) ?>"><?= e($p['condition']) ?></span><?= e($p['emoji']) ?></a>
        <div class="info">
          <a href="?page=detail&id=<?= $p['id'] ?>"><h3><?= e($p['name']) ?></h3></a>
          <div class="price"><?= rupiah($p['price']) ?></div>
          <div class="meta">📍 <?= e($p['location']) ?> · <?= e($p['cat_name']) ?></div>
          <form method="post">
            <input type="hidden" name="action" value="add_cart"><input type="hidden" name="id" value="<?= $p['id'] ?>">
            <input type="hidden" name="back" value="<?= e($back) ?>">
            <button class="add">+ Keranjang</button>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
</main>

<footer>© <?= date('Y') ?> PasarBebas — Contoh website e-commerce PHP + MySQL</footer>
</body>
</html>
