-- =========================================================
--  PasarBebas — Database MySQL
--  Buat database dulu (mis. pasarbebas), pilih database itu,
--  lalu Import file ini lewat phpMyAdmin.
-- =========================================================

SET NAMES utf8mb4;

DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS categories;

-- ---------- Kategori ----------
CREATE TABLE categories (
  id    INT AUTO_INCREMENT PRIMARY KEY,
  name  VARCHAR(50) NOT NULL UNIQUE,
  icon  VARCHAR(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Produk ----------
CREATE TABLE products (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  category_id  INT NOT NULL,
  name         VARCHAR(150) NOT NULL,
  price        INT UNSIGNED NOT NULL,
  `condition`  ENUM('Baru','Bekas') NOT NULL DEFAULT 'Baru',
  location     VARCHAR(100) NOT NULL,
  emoji        VARCHAR(10) NOT NULL DEFAULT '📦',
  seller_name  VARCHAR(100) NOT NULL DEFAULT 'Penjual',
  seller_phone VARCHAR(20)  NULL,
  description  TEXT NULL,
  created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories(id),
  INDEX idx_products_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Pesanan ----------
CREATE TABLE orders (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  order_code     VARCHAR(20) NOT NULL UNIQUE,
  customer_name  VARCHAR(100) NOT NULL,
  phone          VARCHAR(20)  NOT NULL,
  address        TEXT NOT NULL,
  shipping       VARCHAR(50)  NOT NULL,
  shipping_cost  INT UNSIGNED NOT NULL DEFAULT 0,
  payment        VARCHAR(30)  NOT NULL,
  subtotal       INT UNSIGNED NOT NULL,
  total          INT UNSIGNED NOT NULL,
  status         ENUM('Menunggu Pembayaran','Diproses','Dikirim','Selesai','Dibatalkan')
                 NOT NULL DEFAULT 'Menunggu Pembayaran',
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Detail barang per pesanan ----------
CREATE TABLE order_items (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  order_id      INT NOT NULL,
  product_id    INT NULL,
  product_name  VARCHAR(150) NOT NULL,
  price         INT UNSIGNED NOT NULL,
  qty           INT UNSIGNED NOT NULL,
  CONSTRAINT fk_items_order   FOREIGN KEY (order_id)   REFERENCES orders(id)   ON DELETE CASCADE,
  CONSTRAINT fk_items_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Data contoh ----------
INSERT INTO categories (name, icon) VALUES
('Elektronik','📱'), ('Fashion','👕'), ('Kendaraan','🏍️'), ('Rumah Tangga','🛋️'),
('Hobi','🎮'), ('Makanan','🍜'), ('Hewan','🐱'), ('Lainnya','📦');

INSERT INTO products (category_id, name, price, `condition`, location, emoji, seller_name, seller_phone, description) VALUES
(1, 'iPhone 13 128GB Mulus',         6500000, 'Bekas', 'Jakarta Selatan', '📱', 'Andi',  '081200000001', 'Battery health 88%, fullset dus.'),
(1, 'Laptop Asus Vivobook 14',       7200000, 'Baru',  'Surabaya',        '💻', 'Toko Komputer Jaya', '081200000002', 'Garansi resmi 2 tahun.'),
(3, 'Honda Beat 2021 Pajak Hidup',  13500000, 'Bekas', 'Bekasi',          '🛵', 'Rudi',  '081200000003', 'Surat lengkap, mesin halus.'),
(2, 'Sepatu Sneakers Putih Size 42',  350000, 'Baru',  'Bandung',         '👟', 'Sneak Store', '081200000004', NULL),
(2, 'Kemeja Batik Pria Premium',      185000, 'Baru',  'Solo',            '👔', 'Batik Laweyan', '081200000005', 'Bahan katun, tersedia M-XXL.'),
(4, 'Sofa 3 Dudukan Abu-abu',        2100000, 'Bekas', 'Depok',           '🛋️', 'Sari',  '081200000006', 'Pemakaian 1 tahun, ambil di tempat.'),
(4, 'Rice Cooker Miyako 1.8L',        275000, 'Baru',  'Medan',           '🍚', 'Elektro Medan', '081200000007', NULL),
(5, 'PS5 Digital + 2 Stik',          6800000, 'Bekas', 'Tangerang',       '🎮', 'Dimas', '081200000008', 'Bonus 3 game digital.'),
(5, 'Gitar Akustik Yamaha F310',     1350000, 'Bekas', 'Yogyakarta',      '🎸', 'Bayu',  '081200000009', NULL),
(6, 'Keripik Pedas Homemade 250g',     25000, 'Baru',  'Malang',          '🌶️', 'Dapur Bu Ani', '081200000010', 'Level pedas 1-5.'),
(6, 'Kopi Gayo Arabika 500g',         120000, 'Baru',  'Aceh',            '☕', 'Kopi Gayo Asli', '081200000011', 'Biji / bubuk.'),
(7, 'Anak Kucing Persia 3 Bulan',    1500000, 'Baru',  'Bogor',           '🐱', 'Cattery Bogor', '081200000012', 'Sudah vaksin & obat cacing.'),
(3, 'Sepeda Lipat 20 inch',          1800000, 'Bekas', 'Semarang',        '🚲', 'Tono',  '081200000013', NULL),
(8, 'Tanaman Monstera Pot Besar',     150000, 'Baru',  'Lembang',         '🪴', 'Kebun Lembang', '081200000014', NULL),
(1, 'Headphone Bluetooth Sony',       950000, 'Baru',  'Makassar',        '🎧', 'Gadget Makassar', '081200000015', NULL),
(2, 'Jam Tangan Casio Original',      650000, 'Bekas', 'Palembang',       '⌚', 'Fajar', '081200000016', 'Mulus, tali baru.');
