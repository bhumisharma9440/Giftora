-- ============================================================================
-- GIFTORA – SQLite Normalized Schema & Seed Data (16 Tables)
-- ============================================================================
PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS users (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  full_name TEXT NOT NULL,
  email TEXT NOT NULL UNIQUE,
  phone TEXT DEFAULT NULL,
  password_hash TEXT NOT NULL,
  reset_token TEXT DEFAULT NULL,
  reset_expires TEXT DEFAULT NULL,
  is_active INTEGER NOT NULL DEFAULT 1,
  created_at TEXT NOT NULL DEFAULT (datetime('now')),
  updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS admin (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  username TEXT NOT NULL UNIQUE,
  full_name TEXT NOT NULL,
  email TEXT NOT NULL UNIQUE,
  password_hash TEXT NOT NULL,
  role TEXT NOT NULL DEFAULT 'super_admin',
  last_login TEXT DEFAULT NULL,
  created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS categories (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL,
  slug TEXT NOT NULL UNIQUE,
  description TEXT DEFAULT NULL,
  icon TEXT NOT NULL DEFAULT 'fa-gift',
  image TEXT DEFAULT NULL,
  is_active INTEGER NOT NULL DEFAULT 1,
  created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS products (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  category_id INTEGER NOT NULL,
  name TEXT NOT NULL,
  slug TEXT NOT NULL UNIQUE,
  sku TEXT NOT NULL UNIQUE,
  short_description TEXT DEFAULT NULL,
  description TEXT NOT NULL,
  price REAL NOT NULL,
  discount_price REAL DEFAULT NULL,
  stock_quantity INTEGER NOT NULL DEFAULT 0,
  low_stock_threshold INTEGER NOT NULL DEFAULT 5,
  occasion_tag TEXT DEFAULT 'All Occasions',
  is_featured INTEGER NOT NULL DEFAULT 0,
  is_trending INTEGER NOT NULL DEFAULT 0,
  is_new_arrival INTEGER NOT NULL DEFAULT 0,
  is_bestseller INTEGER NOT NULL DEFAULT 0,
  is_active INTEGER NOT NULL DEFAULT 1,
  views_count INTEGER NOT NULL DEFAULT 0,
  created_at TEXT NOT NULL DEFAULT (datetime('now')),
  updated_at TEXT NOT NULL DEFAULT (datetime('now')),
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT ON UPDATE CASCADE
);

CREATE TABLE IF NOT EXISTS product_images (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  product_id INTEGER NOT NULL,
  image_path TEXT NOT NULL,
  alt_text TEXT DEFAULT NULL,
  is_primary INTEGER NOT NULL DEFAULT 0,
  sort_order INTEGER NOT NULL DEFAULT 0,
  created_at TEXT NOT NULL DEFAULT (datetime('now')),
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE ON UPDATE CASCADE
);

CREATE TABLE IF NOT EXISTS cart (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id INTEGER DEFAULT NULL,
  session_id TEXT DEFAULT NULL,
  created_at TEXT NOT NULL DEFAULT (datetime('now')),
  updated_at TEXT NOT NULL DEFAULT (datetime('now')),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE
);

CREATE TABLE IF NOT EXISTS cart_items (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  cart_id INTEGER NOT NULL,
  product_id INTEGER NOT NULL,
  quantity INTEGER NOT NULL DEFAULT 1,
  gift_wrap TEXT NOT NULL DEFAULT 'None',
  gift_wrap_fee REAL NOT NULL DEFAULT 0.00,
  greeting_card TEXT NOT NULL DEFAULT 'None',
  greeting_card_fee REAL NOT NULL DEFAULT 0.00,
  gift_message TEXT DEFAULT NULL,
  recipient_name TEXT DEFAULT NULL,
  delivery_date TEXT DEFAULT NULL,
  created_at TEXT NOT NULL DEFAULT (datetime('now')),
  FOREIGN KEY (cart_id) REFERENCES cart(id) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE ON UPDATE CASCADE
);

CREATE TABLE IF NOT EXISTS wishlist (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id INTEGER NOT NULL,
  product_id INTEGER NOT NULL,
  created_at TEXT NOT NULL DEFAULT (datetime('now')),
  UNIQUE (user_id, product_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE ON UPDATE CASCADE
);

CREATE TABLE IF NOT EXISTS addresses (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id INTEGER NOT NULL,
  label TEXT NOT NULL DEFAULT 'Home',
  recipient_name TEXT NOT NULL,
  phone TEXT NOT NULL,
  address_line1 TEXT NOT NULL,
  address_line2 TEXT DEFAULT NULL,
  city TEXT NOT NULL,
  state TEXT NOT NULL,
  postal_code TEXT NOT NULL,
  country TEXT NOT NULL DEFAULT 'India',
  is_default INTEGER NOT NULL DEFAULT 0,
  created_at TEXT NOT NULL DEFAULT (datetime('now')),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE
);

CREATE TABLE IF NOT EXISTS coupons (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  code TEXT NOT NULL UNIQUE,
  description TEXT DEFAULT NULL,
  discount_type TEXT NOT NULL DEFAULT 'percentage',
  discount_value REAL NOT NULL,
  min_order_amount REAL NOT NULL DEFAULT 0.00,
  max_discount REAL DEFAULT NULL,
  usage_limit INTEGER DEFAULT NULL,
  used_count INTEGER NOT NULL DEFAULT 0,
  expires_at TEXT DEFAULT NULL,
  is_active INTEGER NOT NULL DEFAULT 1,
  created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS orders (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  order_number TEXT NOT NULL UNIQUE,
  user_id INTEGER NOT NULL,
  address_id INTEGER DEFAULT NULL,
  shipping_name TEXT NOT NULL,
  shipping_phone TEXT NOT NULL,
  shipping_address TEXT NOT NULL,
  shipping_city TEXT NOT NULL,
  shipping_state TEXT NOT NULL,
  shipping_postal TEXT NOT NULL,
  subtotal REAL NOT NULL,
  discount_amount REAL NOT NULL DEFAULT 0.00,
  gift_wrap_total REAL NOT NULL DEFAULT 0.00,
  greeting_card_total REAL NOT NULL DEFAULT 0.00,
  shipping_fee REAL NOT NULL DEFAULT 0.00,
  total_amount REAL NOT NULL,
  coupon_code TEXT DEFAULT NULL,
  status TEXT NOT NULL DEFAULT 'Pending',
  delivery_date TEXT DEFAULT NULL,
  notes TEXT DEFAULT NULL,
  created_at TEXT NOT NULL DEFAULT (datetime('now')),
  updated_at TEXT NOT NULL DEFAULT (datetime('now')),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE,
  FOREIGN KEY (address_id) REFERENCES addresses(id) ON DELETE SET NULL ON UPDATE CASCADE
);

CREATE TABLE IF NOT EXISTS order_items (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  order_id INTEGER NOT NULL,
  product_id INTEGER NOT NULL,
  product_name TEXT NOT NULL,
  unit_price REAL NOT NULL,
  quantity INTEGER NOT NULL,
  line_total REAL NOT NULL,
  created_at TEXT NOT NULL DEFAULT (datetime('now')),
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT ON UPDATE CASCADE
);

CREATE TABLE IF NOT EXISTS payments (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  order_id INTEGER NOT NULL,
  payment_method TEXT NOT NULL DEFAULT 'COD',
  payment_status TEXT NOT NULL DEFAULT 'Pending',
  transaction_ref TEXT DEFAULT NULL,
  amount REAL NOT NULL,
  paid_at TEXT DEFAULT NULL,
  created_at TEXT NOT NULL DEFAULT (datetime('now')),
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE ON UPDATE CASCADE
);

CREATE TABLE IF NOT EXISTS reviews (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  product_id INTEGER NOT NULL,
  user_id INTEGER NOT NULL,
  rating INTEGER NOT NULL,
  title TEXT DEFAULT NULL,
  comment TEXT NOT NULL,
  is_approved INTEGER NOT NULL DEFAULT 1,
  created_at TEXT NOT NULL DEFAULT (datetime('now')),
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE
);

CREATE TABLE IF NOT EXISTS gift_customization (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  order_id INTEGER NOT NULL,
  order_item_id INTEGER DEFAULT NULL,
  recipient_name TEXT DEFAULT NULL,
  gift_message TEXT DEFAULT NULL,
  gift_wrap_style TEXT NOT NULL DEFAULT 'None',
  gift_wrap_fee REAL NOT NULL DEFAULT 0.00,
  greeting_card_type TEXT NOT NULL DEFAULT 'None',
  greeting_card_fee REAL NOT NULL DEFAULT 0.00,
  delivery_date TEXT DEFAULT NULL,
  created_at TEXT NOT NULL DEFAULT (datetime('now')),
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (order_item_id) REFERENCES order_items(id) ON DELETE CASCADE ON UPDATE CASCADE
);

CREATE TABLE IF NOT EXISTS banners (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  title TEXT NOT NULL,
  subtitle TEXT DEFAULT NULL,
  badge_text TEXT DEFAULT NULL,
  cta_text TEXT NOT NULL DEFAULT 'Explore Collection',
  cta_link TEXT NOT NULL DEFAULT 'shop.php',
  theme_gradient TEXT NOT NULL DEFAULT 'linear-gradient(135deg, #2D2235 0%, #5B3E69 55%, #B87B8C 100%)',
  is_active INTEGER NOT NULL DEFAULT 1,
  sort_order INTEGER NOT NULL DEFAULT 0,
  created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

-- Seed Data (demo password = password)
INSERT INTO admin (username, full_name, email, password_hash, role) VALUES
('admin', 'Ananya Mehta', 'admin@giftora.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'super_admin');

INSERT INTO users (full_name, email, phone, password_hash) VALUES
('Priya Sharma', 'priya@example.com', '+91 98765 43210', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('Rohan Kapoor', 'rohan@example.com', '+91 98201 11223', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('Meera Nair', 'meera@example.com', '+91 97400 55667', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

INSERT INTO addresses (user_id, label, recipient_name, phone, address_line1, address_line2, city, state, postal_code, is_default) VALUES
(1, 'Home', 'Priya Sharma', '+91 98765 43210', '42 Lavender Lane, Indiranagar', 'Near 100ft Road', 'Bengaluru', 'Karnataka', '560038', 1),
(1, 'Office', 'Priya Sharma', '+91 98765 43210', 'Tower B, Prestige Tech Park', 'Outer Ring Road', 'Bengaluru', 'Karnataka', '560103', 0),
(2, 'Home', 'Rohan Kapoor', '+91 98201 11223', '18 Rose Villa, Bandra West', 'Pali Hill', 'Mumbai', 'Maharashtra', '400050', 1);

INSERT INTO categories (name, slug, description, icon) VALUES
('Birthday Gifts', 'birthday-gifts', 'Joyful curated surprises to make every birthday unforgettable.', 'fa-cake-candles'),
('Anniversary Gifts', 'anniversary-gifts', 'Romantic keepsakes and timeless treasures for milestones together.', 'fa-heart'),
('Wedding Gifts', 'wedding-gifts', 'Elegant heirloom pieces and luxury hampers for newlyweds.', 'fa-champagne-glasses'),
('Personalized Gifts', 'personalized-gifts', 'Custom engraved frames, star maps, and monogrammed mementos.', 'fa-wand-magic-sparkles'),
('Flowers and Bouquets', 'flowers-and-bouquets', 'Fresh hand-tied blooms and preserved everlasting bouquets.', 'fa-fan'),
('Chocolates and Hampers', 'chocolates-and-hampers', 'Artisan Belgian truffles, gourmet teas, and celebratory baskets.', 'fa-box-open'),
('Soft Toys', 'soft-toys', 'Cloud-soft plush companions wrapped with warmth and charm.', 'fa-paw'),
('Corporate Gifts', 'corporate-gifts', 'Refined desk accessories and executive hampers for clients & teams.', 'fa-briefcase'),
('Festival Gifts', 'festival-gifts', 'Radiant diyas, festive sweets, and seasonal celebration boxes.', 'fa-sparkles');

INSERT INTO products (category_id, name, slug, sku, short_description, description, price, discount_price, stock_quantity, low_stock_threshold, occasion_tag, is_featured, is_trending, is_new_arrival, is_bestseller) VALUES
(1, 'Lavender & Vanilla Celebration Candle Trio', 'lavender-vanilla-candle-trio', 'GFT-1001', 'Three hand-poured botanical soy candles in frosted blush & lavender glass jars.', 'Crafted in small batches with pure soy wax and French lavender, warm vanilla bean, and white rose oils. Each 180g jar burns cleanly for 35 hours and arrives in a ribbon-tied cream gift box.', 1899.00, 1499.00, 28, 5, 'Birthday', 1, 1, 0, 1),
(2, 'Forever Star Map Framed Keepsake', 'forever-star-map-keepsake', 'GFT-1002', 'Custom constellation print capturing the night sky of your special date.', 'Immortalize the exact alignment of stars from your wedding, first date, or anniversary. Printed with archival gold-foil ink on cotton rag paper and framed in solid oak.', 2499.00, 1999.00, 18, 5, 'Anniversary', 1, 1, 0, 1),
(3, 'Royal Ivory Ceramic Tea & Coffee Set', 'royal-ivory-ceramic-set', 'GFT-1003', 'Hand-glazed stoneware teapot with four matching cups and gold-rimmed tray.', 'Wheel-thrown by studio ceramicists, this serene cream and champagne-gold tea service makes an unforgettable wedding or housewarming heirloom.', 4499.00, 3899.00, 12, 4, 'Wedding', 1, 0, 1, 0),
(4, 'Monogrammed Leather Travel Journal Set', 'monogrammed-leather-journal', 'GFT-1004', 'Supple vegan leather notebook paired with a brushed rose-gold fountain pen.', 'Includes 200 ivory fountain-pen-friendly pages, satin bookmark ribbon, brass pen clip, and complimentary initials embossing on the front cover.', 1799.00, 1399.00, 34, 6, 'Birthday', 0, 1, 1, 1),
(5, 'Blush Peony & Lavender Preserved Bouquet', 'blush-peony-lavender-bouquet', 'GFT-1005', 'Real preserved blooms that stay fresh and fragrant for over a year.', 'Arranged by master florists with blush peonies, dried French lavender stems, and ruscus foliage wrapped in textured cream linen paper with silk ribbon.', 2699.00, 2299.00, 16, 5, 'Anniversary', 1, 1, 1, 1),
(6, 'Belgian Truffle & Artisan Espresso Hamper', 'belgian-truffle-espresso-hamper', 'GFT-1006', '24 handcrafted Belgian pralines paired with single-origin Chikmagalur roast.', 'An opulent gourmet experience featuring dark ganache truffles, roasted hazelnut gianduja, almond Florentines, and a 250g tin of medium-roast Arabica coffee.', 2899.00, 2399.00, 22, 5, 'Birthday', 1, 1, 0, 1),
(7, 'Cloud Ivory Plush Teddy & Blanket Set', 'cloud-ivory-plush-teddy', 'GFT-1007', 'Ultra-soft hypoallergenic plush bear paired with a pastel fleece throw.', 'Designed for warm hugs and sweet keepsakes. Features embroidered eyes, lavender satin bow, and a matching travel-size cloud fleece blanket.', 1599.00, 1249.00, 4, 5, 'Birthday', 0, 1, 1, 0),
(8, 'Walnut & Brass Wireless Desk Valet', 'walnut-brass-desk-valet', 'GFT-1008', 'Executive 15W wireless charging dock with watch tray and brass pen rest.', 'Carved from sustainably sourced walnut wood with brushed brass accents. Keeps smartphones, watches, and pens effortlessly organized on any executive desk.', 3999.00, 3499.00, 15, 5, 'Corporate', 1, 0, 0, 1),
(9, 'Festive Radiance Brass Diya & Mithai Box', 'festive-radiance-diya-box', 'GFT-1009', 'Hand-beaten brass lotus diyas, saffron dry-fruit laddoos & rose potpourri.', 'Celebrate Diwali, Eid, or Christmas with an heirloom-grade festive hamper featuring artisanal brass tea-light holders, roasted spiced almonds, and gourmet mithai.', 2599.00, 2099.00, 3, 5, 'Festival', 1, 1, 1, 1),
(1, 'Botanical Rose & Silk Spa Ritual Basket', 'botanical-rose-spa-basket', 'GFT-1010', 'Himalayan bath salts, rosewater mist, body oil & pure mulberry silk mask.', 'Turn any evening into a tranquil sanctuary. Packed in a hand-woven seagrass basket with cruelty-free botanicals and a 22-momme lavender silk eye mask.', 3199.00, 2699.00, 20, 5, 'Birthday', 1, 1, 0, 1),
(4, 'Custom Illuminated Acrylic Song Plaque', 'custom-acrylic-song-plaque', 'GFT-1011', 'Warm LED wooden base displaying your favorite song, photo & dedication.', 'Precision UV-printed on crystal-clear cast acrylic with a solid beechwood warm-glow LED stand. USB powered with touch dimmer.', 1499.00, 1199.00, 42, 8, 'Anniversary', 0, 1, 1, 0),
(6, 'Royal Kashmiri Saffron & Herbal Tea Chest', 'kashmiri-saffron-tea-chest', 'GFT-1012', 'Four loose-leaf botanical blends with brass infuser and raw forest honey.', 'Includes Kashmiri Kahwa, Chamomile Lavender, Rose Oolong, and Spiced Chai housed in airtight gold tins inside a keepsake wooden chest.', 2299.00, 1899.00, 19, 5, 'Festival', 0, 0, 1, 1);

INSERT INTO product_images (product_id, image_path, alt_text, is_primary, sort_order) VALUES
(1, 'assets/images/products/candles.svg', 'Lavender & Vanilla Celebration Candle Trio', 1, 1),
(2, 'assets/images/products/starmap.svg', 'Forever Star Map Framed Keepsake', 1, 1),
(3, 'assets/images/products/teaset.svg', 'Royal Ivory Ceramic Tea & Coffee Set', 1, 1),
(4, 'assets/images/products/journal.svg', 'Monogrammed Leather Travel Journal Set', 1, 1),
(5, 'assets/images/products/bouquet.svg', 'Blush Peony & Lavender Preserved Bouquet', 1, 1),
(6, 'assets/images/products/chocolate.svg', 'Belgian Truffle & Artisan Espresso Hamper', 1, 1),
(7, 'assets/images/products/teddy.svg', 'Cloud Ivory Plush Teddy & Blanket Set', 1, 1),
(8, 'assets/images/products/desk.svg', 'Walnut & Brass Wireless Desk Valet', 1, 1),
(9, 'assets/images/products/festive.svg', 'Festive Radiance Brass Diya & Mithai Box', 1, 1),
(10, 'assets/images/products/spa.svg', 'Botanical Rose & Silk Spa Ritual Basket', 1, 1),
(11, 'assets/images/products/plaque.svg', 'Custom Illuminated Acrylic Song Plaque', 1, 1),
(12, 'assets/images/products/tea.svg', 'Royal Kashmiri Saffron & Herbal Tea Chest', 1, 1);

INSERT INTO coupons (code, description, discount_type, discount_value, min_order_amount, max_discount, usage_limit, used_count, expires_at, is_active) VALUES
('GIFTORA10', '10% off on orders above ₹999', 'percentage', 10.00, 999.00, 750.00, 500, 18, '2027-12-31', 1),
('FESTIVE20', '20% festive savings on orders above ₹2,499', 'percentage', 20.00, 2499.00, 1200.00, 300, 9, '2027-12-31', 1),
('WELCOME250', 'Flat ₹250 off your first gift order', 'fixed', 250.00, 1200.00, 250.00, 1000, 42, '2027-12-31', 1);

INSERT INTO banners (title, subtitle, badge_text, cta_text, cta_link, theme_gradient, is_active, sort_order) VALUES
('Thoughtful Gifts, Wrapped in Elegance', 'Curated hampers, preserved blooms, and personalized keepsakes delivered with a handwritten card on your chosen date.', 'Signature Gifting Boutique', 'Explore Collection', 'shop.php', 'linear-gradient(135deg, #2D2235 0%, #5B3E69 55%, #A66E83 100%)', 1, 1),
('Celebrate Anniversaries & Milestones', 'Save up to 20% with code FESTIVE20 on romantic star maps, luxury spa rituals, and preserved peony bouquets.', 'Limited-Time Offer', 'Shop Anniversaries', 'shop.php?category=anniversary-gifts', 'linear-gradient(135deg, #3C2834 0%, #7C4D62 60%, #C79A7B 100%)', 1, 2);

INSERT INTO orders (order_number, user_id, address_id, shipping_name, shipping_phone, shipping_address, shipping_city, shipping_state, shipping_postal, subtotal, discount_amount, gift_wrap_total, greeting_card_total, shipping_fee, total_amount, coupon_code, status, delivery_date, created_at) VALUES
('GFT-2026-1041', 1, 1, 'Priya Sharma', '+91 98765 43210', '42 Lavender Lane, Indiranagar', 'Bengaluru', 'Karnataka', '560038', 3898.00, 389.80, 149.00, 79.00, 0.00, 3736.20, 'GIFTORA10', 'Delivered', '2026-12-08', '2026-12-04 11:20:00'),
('GFT-2026-1042', 2, 3, 'Rohan Kapoor', '+91 98201 11223', '18 Rose Villa, Bandra West', 'Mumbai', 'Maharashtra', '400050', 2299.00, 0.00, 99.00, 0.00, 0.00, 2398.00, NULL, 'Shipped', '2026-12-16', '2026-12-11 16:45:00'),
('GFT-2026-1043', 1, 1, 'Priya Sharma', '+91 98765 43210', '42 Lavender Lane, Indiranagar', 'Bengaluru', 'Karnataka', '560038', 2699.00, 250.00, 199.00, 79.00, 0.00, 2727.00, 'WELCOME250', 'Confirmed', '2026-12-19', '2026-12-13 09:15:00'),
('GFT-2026-1044', 3, NULL, 'Meera Nair', '+91 97400 55667', '7 Orchid Enclave, Panampilly Nagar', 'Kochi', 'Kerala', '682036', 2099.00, 0.00, 99.00, 0.00, 99.00, 2297.00, NULL, 'Pending', '2026-12-21', '2026-12-15 10:05:00');

INSERT INTO order_items (order_id, product_id, product_name, unit_price, quantity, line_total) VALUES
(1, 1, 'Lavender & Vanilla Celebration Candle Trio', 1499.00, 1, 1499.00),
(1, 6, 'Belgian Truffle & Artisan Espresso Hamper', 2399.00, 1, 2399.00),
(2, 5, 'Blush Peony & Lavender Preserved Bouquet', 2299.00, 1, 2299.00),
(3, 10, 'Botanical Rose & Silk Spa Ritual Basket', 2699.00, 1, 2699.00),
(4, 9, 'Festive Radiance Brass Diya & Mithai Box', 2099.00, 1, 2099.00);

INSERT INTO payments (order_id, payment_method, payment_status, transaction_ref, amount, paid_at) VALUES
(1, 'Online Demo', 'Paid', 'PAY-GFT-984120', 3736.20, '2026-12-04 11:20:30'),
(2, 'Online Demo', 'Paid', 'PAY-GFT-984512', 2398.00, '2026-12-11 16:45:22'),
(3, 'Online Demo', 'Paid', 'PAY-GFT-984901', 2727.00, '2026-12-13 09:15:40'),
(4, 'COD', 'Pending', 'COD-GFT-1044', 2297.00, NULL);

INSERT INTO gift_customization (order_id, order_item_id, recipient_name, gift_message, gift_wrap_style, gift_wrap_fee, greeting_card_type, greeting_card_fee, delivery_date) VALUES
(1, 1, 'Aarav Sharma', 'Happy Birthday! May your year be filled with warmth and light.', 'Lavender Satin Box', 149.00, 'Pressed Floral Card', 79.00, '2026-12-08'),
(2, 3, 'Neha Kapoor', 'Happy Anniversary, my love!', 'Cream Linen Ribbon', 99.00, 'None', 0.00, '2026-12-16'),
(3, 4, 'Kavya Menon', 'Wishing you a relaxing weekend!', 'Luxury Gold Keepsake Box', 199.00, 'Gold Foil Card', 79.00, '2026-12-19'),
(4, 5, 'Nair Family', 'Warmest festive wishes to everyone at home!', 'Cream Linen Ribbon', 99.00, 'None', 0.00, '2026-12-21');

INSERT INTO reviews (product_id, user_id, rating, title, comment, is_approved) VALUES
(1, 1, 5, 'Smells heavenly & gorgeous packaging', 'The lavender satin gift wrap and handwritten card made my sister tear up. The candles smell like a luxury spa!', 1),
(2, 2, 5, 'Best anniversary gift I have ever given', 'The gold star map print looks like gallery art. Arrived right on our anniversary morning.', 1),
(5, 3, 5, 'Stunning preserved peonies', 'Looks freshly picked even weeks later. Truly feels like a high-end boutique brand.', 1),
(6, 1, 5, 'Truffles melted in the mouth', 'Freshly packed with insulated wrap and the Chikmagalur coffee aroma is incredible.', 1),
(10, 2, 4, 'Thoughtful self-care basket', 'Loved the mulberry silk mask and rose mist. Great value for a luxury gift.', 1);
