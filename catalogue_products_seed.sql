-- Add 20 footwear products with style-matched photos to the Campus Kicks catalogue.
-- Run this after campus_kicks_migration.sql. Safe to run again: product names
-- and product/size/colour variants are checked before insertion.
USE kyalo_shop;
-- Keep the active shop catalogue within the three supported categories.
UPDATE products SET is_active=0 WHERE category='Accessories' AND is_active=1;
UPDATE products SET category=CASE category
  WHEN 'Sports Shoes' THEN 'Sneakers'
  WHEN 'Unisex' THEN 'Sneakers'
  WHEN 'Sandals' THEN 'Casual Shoes'
  WHEN 'Boots' THEN 'Casual Shoes'
  WHEN 'Accessories' THEN 'Casual Shoes'
  ELSE category END
WHERE category IN ('Sports Shoes','Unisex','Sandals','Boots','Accessories');

-- Correct two product labels that previously described a different shoe style.
UPDATE products SET name='Black Canvas Low Tops', description='Black canvas low-top sneakers with white toe caps and contrast laces.'
WHERE name='Black Canvas High Tops';
UPDATE products SET name='Black White Panel Court Sneakers', description='Black and white low-top court sneakers with contrast side panels and a clean sole.', image='assets/images/sneaker-14.jpg'
WHERE name='Navy Performance Trainers';
UPDATE product_variants v JOIN products p ON p.id=v.product_id
SET v.colour='Black/White'
WHERE p.name='Black White Panel Court Sneakers' AND v.colour='Navy/White';

-- Replace old mismatched starter images with matching Pexels photos or local shoe photos.
-- Pexels sources: 1461048 (white sneakers), 15557044 (black dress shoes), 27035622 (brown loafers), 18186215 (black slides).
-- Other matched Pexels photos: 87835 (black canvas low tops), 18188494 (green stripe),
-- 1750045 (grey/pink), 32535805 (white/black stripe), 33975477 (black canvas high tops).
UPDATE products SET image='https://images.pexels.com/photos/1461048/pexels-photo-1461048.jpeg?auto=compress&cs=tinysrgb&w=900' WHERE name='Classic White Sneakers';
UPDATE products SET image='assets/images/sneaker-04.jpg' WHERE name='Street Runner Sneakers';
UPDATE products SET image='https://images.pexels.com/photos/15557044/pexels-photo-15557044.jpeg?auto=compress&cs=tinysrgb&w=900' WHERE name='Black Official Shoes';
UPDATE products SET image='https://images.pexels.com/photos/27035622/pexels-photo-27035622.jpeg?auto=compress&cs=tinysrgb&w=900' WHERE name='Everyday Casual Loafers';
UPDATE products SET image='https://images.pexels.com/photos/18186215/pexels-photo-18186215.jpeg?auto=compress&cs=tinysrgb&w=900' WHERE name='Comfort Slides';
UPDATE products SET image='assets/images/sneaker-05.jpg' WHERE name='Sport Training Shoes';
UPDATE products SET image='https://images.pexels.com/photos/87835/pexels-photo-87835.jpeg?auto=compress&cs=tinysrgb&w=900' WHERE name='Black Canvas Low Tops';
UPDATE products SET image='https://images.pexels.com/photos/18188494/pexels-photo-18188494.jpeg?auto=compress&cs=tinysrgb&w=900' WHERE name='Green Stripe Court Sneakers';
UPDATE products SET image='https://images.pexels.com/photos/1750045/pexels-photo-1750045.jpeg?auto=compress&cs=tinysrgb&w=900' WHERE name='Pink Grey Retro Sneakers';
UPDATE products SET image='https://images.pexels.com/photos/32535805/pexels-photo-32535805.jpeg?auto=compress&cs=tinysrgb&w=900' WHERE name='White Black-Stripe Sneakers';
UPDATE products SET image='https://images.pexels.com/photos/33975477/pexels-photo-33975477.jpeg?auto=compress&cs=tinysrgb&w=900' WHERE name='Black Canvas High-Top Shoes';

CREATE TEMPORARY TABLE campus_kicks_catalogue_seed (
  name VARCHAR(120) NOT NULL,
  category VARCHAR(60) NOT NULL,
  description TEXT NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  image VARCHAR(255) NOT NULL,
  colour VARCHAR(50) NOT NULL,
  PRIMARY KEY (name)
);

INSERT INTO campus_kicks_catalogue_seed (name, category, description, price, image, colour) VALUES
('Black Apron Slip-On','Official Shoes','Dark espresso official slip-on with apron stitching and a low wedge sole.','2899','https://cdn.ecadcollections.com/products/black-apron-slip-on/3867a5ff-9abf-436e-9b5f-c0b506aea5b8.jpg','Dark Espresso'),
('Black Double Monk','Official Shoes','Jet black double-monk official shoe with woven-texture upper and twin buckle straps.','3000','https://www.ecadcollections.com/products/black-double-monk/01.jpg','Black'),
('Black Formal Slip-On','Official Shoes','Polished black formal slip-on with elastic gore panels.','2600','https://cdn.ecadcollections.com/products/black-formal-slip-on/9c2618fc-4a6b-40e8-b30d-44ae7fe5dc4e.jpg','Black'),
('Black Wingtip Oxford','Official Shoes','Polished black Oxford with full wingtip broguing and closed lacing.','2950','https://cdn.ecadcollections.com/products/black-wingtip-oxford/2bc27598-8ba0-4813-a481-58fd08d3b218.jpg','Black'),
('Coffee Cap-Toe Oxford','Official Shoes','Coffee brown cap-toe Oxford with punched detailing and a tread sole.','2900','https://cdn.ecadcollections.com/products/coffee-cap-toe-oxford/cbf248b2-cd2e-416a-9f8b-eff32a11611a.jpg','Coffee Brown'),
('Nike Airmax SNDR','Sneakers','Nike Airmax SNDR sneakers. Listed in black and white by KK Kicks.','2700','https://kkickskamukunji.co.ke/wp-content/uploads/2026/01/WhatsApp-Image-2026-01-20-at-10.47.19-AM-100x100.webp','Black/White'),
('New Balance 530 Pink','Sneakers','Pink New Balance 530 sneakers with a retro running style.','2500','https://kkickskamukunji.co.ke/wp-content/uploads/2025/08/WhatsApp-Image-2025-08-05-at-3.13.12-PM-100x100.jpeg','Pink'),
('Milano Santoni Casual','Casual Shoes','White and brown Milano Santoni casual loafers.','2200','https://kkickskamukunji.co.ke/wp-content/uploads/2026/01/WhatsApp-Image-2026-01-20-at-12.55.28-PM-100x100.webp','White/Brown'),
('Polo Loafers','Casual Shoes','Black Polo casual loafers.','1800','https://kkickskamukunji.co.ke/wp-content/uploads/2026/01/WhatsApp-Image-2026-01-02-at-12.56.29-PM-100x100.webp','Black'),
('White Court Low Sneakers','Sneakers','Clean white low-top sneakers with a simple court profile for everyday campus outfits.',2800,'assets/images/sneaker-01.jpg','White'),
('Black Canvas Low Tops','Sneakers','Black canvas low-top sneakers with white toe caps and contrast laces.',3200,'https://images.pexels.com/photos/87835/pexels-photo-87835.jpeg?auto=compress&cs=tinysrgb&w=900','Black/White'),
('Sand Suede Low Sneakers','Sneakers','Soft sand-colour low-top sneakers with a suede-look finish and white soles.',3000,'assets/images/sneaker-03.jpg','Sand'),
('Green Stripe Court Sneakers','Sneakers','White court sneakers with green side stripes and matching heel accents.',3100,'https://images.pexels.com/photos/18188494/pexels-photo-18188494.jpeg?auto=compress&cs=tinysrgb&w=900','White/Green'),
('Black Gum-Sole Sneakers','Sneakers','All-black low-top sneakers finished with a warm gum-colour sole.',3000,'assets/images/sneaker-08.jpg','Black/Gum'),
('Cream Tan-Accent Sneakers','Sneakers','Cream low-top sneakers with tan heel accents for a subtle two-tone look.',3100,'assets/images/sneaker-11.jpg','Cream/Tan'),
('Pink Grey Retro Sneakers','Sneakers','Retro-inspired grey sneakers with soft pink panels and a white sole.',3300,'https://images.pexels.com/photos/1750045/pexels-photo-1750045.jpeg?auto=compress&cs=tinysrgb&w=900','Grey/Pink'),
('White Black-Stripe Sneakers','Sneakers','White low-top sneakers with bold black side stripes and a clean court sole.',3100,'https://images.pexels.com/photos/32535805/pexels-photo-32535805.jpeg?auto=compress&cs=tinysrgb&w=900','White/Black'),
('Navy Knit Running Shoes','Sneakers','Lightweight navy knit running shoes with a cushioned white outsole.',3900,'assets/images/sneaker-04.jpg','Navy'),
('Grey Mesh Running Shoes','Sneakers','Breathable grey mesh running shoes with a cushioned white sole.',3900,'assets/images/sneaker-05.jpg','Grey'),
('Black Mesh Trainers','Sneakers','Black mesh trainers with a flexible, cushioned outsole for active days.',4000,'assets/images/sneaker-10.jpg','Black'),
('Blue Panel Training Shoes','Sneakers','Blue and white training shoes with supportive panels and a cushioned sole.',4200,'assets/images/sneaker-16.jpg','Blue/White'),
('All-Black Knit Trainers','Sneakers','All-black knit trainers with a lightweight profile and textured outsole.',4000,'assets/images/sneaker-17.jpg','Black'),
('Grey Cushion Runner','Sneakers','Dark grey mesh running shoes with supportive overlays and a white midsole.',4100,'assets/images/sneaker-19.jpg','Dark Grey'),
('Tan Everyday Casual Sneakers','Casual Shoes','Warm tan low-top casual sneakers with a clean white sole.',2900,'assets/images/sneaker-15.jpg','Tan'),
('White Textured Chunky Sneakers','Casual Shoes','Cream and light-grey chunky sneakers with a textured, supportive sole.',3700,'assets/images/sneaker-09.jpg','Cream/Grey'),
('Red White High-Top Sneakers','Casual Shoes','Red, white and black high-top sneakers with a bold colour-blocked design.',3500,'assets/images/sneaker-06.jpg','Red/White/Black'),
('Beige Black High-Top Sneakers','Casual Shoes','Beige and black high-top sneakers with contrast laces and a white sole.',3600,'assets/images/sneaker-20.jpg','Beige/Black'),
('Black Canvas High-Top Shoes','Casual Shoes','Classic black canvas high-top shoes with white laces and a white toe cap.',3200,'https://images.pexels.com/photos/33975477/pexels-photo-33975477.jpeg?auto=compress&cs=tinysrgb&w=900','Black/White'),
('Black White Panel Court Sneakers','Sneakers','Black and white low-top court sneakers with contrast side panels and a clean sole.',3200,'assets/images/sneaker-14.jpg','Black/White');

INSERT INTO products (name, category, description, price, image, stock, is_active, featured)
SELECT s.name, s.category, s.description, s.price, s.image, 0, 1, 0
FROM campus_kicks_catalogue_seed s
WHERE NOT EXISTS (SELECT 1 FROM products p WHERE p.name=s.name);

INSERT IGNORE INTO product_variants (product_id, size_label, colour, stock)
SELECT p.id, sizes.size_label, s.colour, 3
FROM campus_kicks_catalogue_seed s
JOIN products p ON p.name=s.name AND p.is_active=1
CROSS JOIN (
  SELECT '39' AS size_label UNION ALL SELECT '40' UNION ALL SELECT '41'
  UNION ALL SELECT '42' UNION ALL SELECT '43' UNION ALL SELECT '44' UNION ALL SELECT '45'
) sizes;

-- Keep the imported KK Kicks size ranges aligned with the listed product options.
DELETE v FROM product_variants v JOIN products p ON p.id=v.product_id
WHERE p.name='Nike Airmax SNDR' AND v.size_label NOT IN ('40','41','42','43','44','45');
DELETE v FROM product_variants v JOIN products p ON p.id=v.product_id
WHERE p.name='New Balance 530 Pink' AND v.size_label NOT IN ('37','38','39','40');
DELETE v FROM product_variants v JOIN products p ON p.id=v.product_id
WHERE p.name='Milano Santoni Casual' AND v.size_label NOT IN ('40','41','42','43','44','45');

-- The official-shoe listings use EU sizes 40–45; import their displayed stock.
DELETE v FROM product_variants v JOIN products p ON p.id=v.product_id
WHERE p.name IN ('Black Apron Slip-On','Black Double Monk','Black Formal Slip-On','Black Wingtip Oxford','Coffee Cap-Toe Oxford')
  AND v.size_label NOT IN ('40','41','42','43','44','45');
UPDATE product_variants v JOIN products p ON p.id=v.product_id
SET v.stock=2
WHERE p.name IN ('Black Apron Slip-On','Black Formal Slip-On','Black Wingtip Oxford','Coffee Cap-Toe Oxford');
UPDATE product_variants v JOIN products p ON p.id=v.product_id
SET v.stock=IF(v.size_label IN ('40','45'), IF(v.size_label='40',2,1), 0)
WHERE p.name='Black Double Monk';

UPDATE products p
SET p.stock=(SELECT COALESCE(SUM(v.stock),0) FROM product_variants v WHERE v.product_id=p.id)
WHERE p.name IN (SELECT name FROM campus_kicks_catalogue_seed);

DROP TEMPORARY TABLE campus_kicks_catalogue_seed;
