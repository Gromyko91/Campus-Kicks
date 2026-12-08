-- Campus Kicks migration for the existing kyalo_shop database.
-- Back up the database before running this script.
USE kyalo_shop;

ALTER TABLE users
  ADD COLUMN IF NOT EXISTS phone VARCHAR(20) NULL AFTER email,
  ADD COLUMN IF NOT EXISTS role ENUM('customer','admin') NOT NULL DEFAULT 'customer' AFTER password_hash;

ALTER TABLE products
  MODIFY category VARCHAR(60) NOT NULL,
  ADD COLUMN IF NOT EXISTS is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER stock,
  ADD COLUMN IF NOT EXISTS featured TINYINT(1) NOT NULL DEFAULT 0 AFTER is_active;

ALTER TABLE orders
  ADD COLUMN IF NOT EXISTS delivery_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER delivery_address;

ALTER TABLE order_items
  ADD COLUMN IF NOT EXISTS variant_id INT UNSIGNED NULL AFTER product_id,
  ADD COLUMN IF NOT EXISTS size_label VARCHAR(30) NULL AFTER product_name,
  ADD COLUMN IF NOT EXISTS colour VARCHAR(50) NULL AFTER size_label;

CREATE TABLE IF NOT EXISTS product_variants (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  product_id INT UNSIGNED NOT NULL,
  size_label VARCHAR(30) NOT NULL DEFAULT 'One size',
  colour VARCHAR(50) NOT NULL DEFAULT 'Standard',
  stock INT UNSIGNED NOT NULL DEFAULT 0,
  sku VARCHAR(80) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_product_variant (product_id, size_label, colour),
  KEY idx_variant_product (product_id),
  CONSTRAINT fk_variant_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contact_messages (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL,
  phone VARCHAR(20) NULL,
  subject VARCHAR(150) NOT NULL,
  message TEXT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Hide the old electronics catalogue without deleting historic order records.
UPDATE products SET is_active = 0 WHERE category IN ('Phone','Laptop','Desktop');

-- Keep footwear within the three storefront categories. Hide non-footwear accessories.
UPDATE products SET is_active = 0 WHERE category = 'Accessories' AND is_active = 1;
UPDATE products SET category = CASE category
  WHEN 'Sports Shoes' THEN 'Sneakers'
  WHEN 'Unisex' THEN 'Sneakers'
  WHEN 'Sandals' THEN 'Casual Shoes'
  WHEN 'Boots' THEN 'Casual Shoes'
  WHEN 'Accessories' THEN 'Casual Shoes'
  ELSE category END
WHERE category IN ('Sports Shoes','Unisex','Sandals','Boots','Accessories');

-- Add starter footwear products only when they are not already present.
INSERT INTO products (name, category, description, price, image, stock, is_active, featured)
SELECT 'Classic White Sneakers','Sneakers','Clean everyday sneakers suitable for lectures, outings and casual campus wear.',3200,'https://images.pexels.com/photos/1461048/pexels-photo-1461048.jpeg?auto=compress&cs=tinysrgb&w=900',0,1,1
WHERE NOT EXISTS (SELECT 1 FROM products WHERE name='Classic White Sneakers');
INSERT INTO products (name, category, description, price, image, stock, is_active, featured)
SELECT 'Street Runner Sneakers','Sneakers','Comfortable sporty sneakers for walking around campus and everyday use.',3800,'assets/images/sneaker-04.jpg',0,1,1
WHERE NOT EXISTS (SELECT 1 FROM products WHERE name='Street Runner Sneakers');
INSERT INTO products (name, category, description, price, image, stock, is_active, featured)
SELECT 'Black Official Shoes','Official Shoes','Smart formal shoes for presentations, office wear and special occasions.',4500,'https://images.pexels.com/photos/15557044/pexels-photo-15557044.jpeg?auto=compress&cs=tinysrgb&w=900',0,1,1
WHERE NOT EXISTS (SELECT 1 FROM products WHERE name='Black Official Shoes');
INSERT INTO products (name, category, description, price, image, stock, is_active, featured)
SELECT 'Everyday Casual Loafers','Casual Shoes','Versatile casual loafers designed for a neat and relaxed look.',2900,'https://images.pexels.com/photos/27035622/pexels-photo-27035622.jpeg?auto=compress&cs=tinysrgb&w=900',0,1,0
WHERE NOT EXISTS (SELECT 1 FROM products WHERE name='Everyday Casual Loafers');
INSERT INTO products (name, category, description, price, image, stock, is_active, featured)
SELECT 'Comfort Slides','Casual Shoes','Easy slip-on slides for hostels, home and relaxed days.',1200,'https://images.pexels.com/photos/18186215/pexels-photo-18186215.jpeg?auto=compress&cs=tinysrgb&w=900',0,1,1
WHERE NOT EXISTS (SELECT 1 FROM products WHERE name='Comfort Slides');
INSERT INTO products (name, category, description, price, image, stock, is_active, featured)
SELECT 'Sport Training Shoes','Sneakers','Lightweight training shoes for workouts, running and active days.',4200,'assets/images/sneaker-05.jpg',0,1,0
WHERE NOT EXISTS (SELECT 1 FROM products WHERE name='Sport Training Shoes');

-- Correct images on starter items from earlier runs of this migration.
-- Pexels sources: 1461048 (white sneakers), 15557044 (black dress shoes),
-- 27035622 (brown loafers), 18186215 (black slides).
UPDATE products SET image='https://images.pexels.com/photos/1461048/pexels-photo-1461048.jpeg?auto=compress&cs=tinysrgb&w=900' WHERE name='Classic White Sneakers';
UPDATE products SET image='assets/images/sneaker-04.jpg' WHERE name='Street Runner Sneakers';
UPDATE products SET image='https://images.pexels.com/photos/15557044/pexels-photo-15557044.jpeg?auto=compress&cs=tinysrgb&w=900' WHERE name='Black Official Shoes';
UPDATE products SET image='https://images.pexels.com/photos/27035622/pexels-photo-27035622.jpeg?auto=compress&cs=tinysrgb&w=900' WHERE name='Everyday Casual Loafers';
UPDATE products SET image='https://images.pexels.com/photos/18186215/pexels-photo-18186215.jpeg?auto=compress&cs=tinysrgb&w=900' WHERE name='Comfort Slides';
UPDATE products SET image='assets/images/sneaker-05.jpg' WHERE name='Sport Training Shoes';

-- Add example sizes/colours to the starter products. Adjust inventory from the admin dashboard.
INSERT IGNORE INTO product_variants (product_id,size_label,colour,stock)
SELECT p.id, s.size_label, c.colour, 5
FROM products p
JOIN (SELECT '39' size_label UNION ALL SELECT '40' UNION ALL SELECT '41' UNION ALL SELECT '42' UNION ALL SELECT '43' UNION ALL SELECT '44' UNION ALL SELECT '45') s
JOIN (SELECT 'White' colour) c
WHERE p.name='Classic White Sneakers';

INSERT IGNORE INTO product_variants (product_id,size_label,colour,stock)
SELECT p.id, s.size_label, 'Black/White', 5
FROM products p
JOIN (SELECT '39' size_label UNION ALL SELECT '40' UNION ALL SELECT '41' UNION ALL SELECT '42' UNION ALL SELECT '43' UNION ALL SELECT '44' UNION ALL SELECT '45') s
WHERE p.name='Street Runner Sneakers';

INSERT IGNORE INTO product_variants (product_id,size_label,colour,stock)
SELECT p.id, s.size_label, 'Black', 5
FROM products p
JOIN (SELECT '39' size_label UNION ALL SELECT '40' UNION ALL SELECT '41' UNION ALL SELECT '42' UNION ALL SELECT '43' UNION ALL SELECT '44' UNION ALL SELECT '45') s
WHERE p.name='Black Official Shoes';

INSERT IGNORE INTO product_variants (product_id,size_label,colour,stock)
SELECT p.id, s.size_label, 'Brown', 5
FROM products p
JOIN (SELECT '39' size_label UNION ALL SELECT '40' UNION ALL SELECT '41' UNION ALL SELECT '42' UNION ALL SELECT '43' UNION ALL SELECT '44' UNION ALL SELECT '45') s
WHERE p.name='Everyday Casual Loafers';

INSERT IGNORE INTO product_variants (product_id,size_label,colour,stock)
SELECT p.id, s.size_label, 'Black', 5
FROM products p
JOIN (SELECT '40' size_label UNION ALL SELECT '41' UNION ALL SELECT '42' UNION ALL SELECT '43' UNION ALL SELECT '44' UNION ALL SELECT '45') s
WHERE p.name='Comfort Slides';

INSERT IGNORE INTO product_variants (product_id,size_label,colour,stock)
SELECT p.id, s.size_label, 'Grey/Blue', 5
FROM products p
JOIN (SELECT '39' size_label UNION ALL SELECT '40' UNION ALL SELECT '41' UNION ALL SELECT '42' UNION ALL SELECT '43' UNION ALL SELECT '44' UNION ALL SELECT '45') s
WHERE p.name='Sport Training Shoes';

-- Keep products.stock as an aggregate for catalogue display/legacy compatibility.
UPDATE products p SET stock=(SELECT COALESCE(SUM(v.stock),0) FROM product_variants v WHERE v.product_id=p.id)
WHERE p.is_active=1;

-- Promote an existing account to administrator after confirming its user id.
-- Example: UPDATE users SET role='admin' WHERE email='your-admin-email@example.com';
