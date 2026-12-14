INSERT INTO products (seller_id, product, category, price, quantity, image_path)
SELECT NULL, 'Fresh Beef Steak', 'Meat', 420.00, 20, '../assets/img/product-gallery/beef-steak.jpg'
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM products WHERE seller_id IS NULL AND product = 'Fresh Beef Steak' AND category = 'Meat'
);

INSERT INTO products (seller_id, product, category, price, quantity, image_path)
SELECT NULL, 'Mixed Meat Cuts', 'Meat', 260.00, 24, '../assets/img/product-gallery/chicken.jpg'
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM products WHERE seller_id IS NULL AND product = 'Mixed Meat Cuts' AND category = 'Meat'
);

INSERT INTO products (seller_id, product, category, price, quantity, image_path)
SELECT NULL, 'Fresh Fish Fillet', 'Seafood', 240.00, 18, '../assets/img/product-gallery/fish.jpg'
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM products WHERE seller_id IS NULL AND product = 'Fresh Fish Fillet' AND category = 'Seafood'
);

INSERT INTO products (seller_id, product, category, price, quantity, image_path)
SELECT NULL, 'Ripe Tomatoes', 'Vegetables', 85.00, 30, '../assets/img/product-gallery/tomatoes.jpg'
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM products WHERE seller_id IS NULL AND product = 'Ripe Tomatoes' AND category = 'Vegetables'
);

INSERT INTO products (seller_id, product, category, price, quantity, image_path)
SELECT NULL, 'Fresh Mixed Vegetables', 'Vegetables', 55.00, 35, '../assets/img/product-gallery/leafy-greens.jpg'
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM products WHERE seller_id IS NULL AND product = 'Fresh Mixed Vegetables' AND category = 'Vegetables'
);

INSERT INTO products (seller_id, product, category, price, quantity, image_path)
SELECT NULL, 'Carrots', 'Vegetables', 90.00, 28, '../assets/img/product-gallery/carrots.jpg'
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM products WHERE seller_id IS NULL AND product = 'Carrots' AND category = 'Vegetables'
);

INSERT INTO products (seller_id, product, category, price, quantity, image_path)
SELECT NULL, 'Red Apples', 'Fruits', 180.00, 20, '../assets/img/product-gallery/apples.jpg'
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM products WHERE seller_id IS NULL AND product = 'Red Apples' AND category = 'Fruits'
);

INSERT INTO products (seller_id, product, category, price, quantity, image_path)
SELECT NULL, 'Steamed White Rice', 'Prepared Food', 58.00, 50, '../assets/img/product-gallery/rice.jpg'
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM products WHERE seller_id IS NULL AND product = 'Steamed White Rice' AND category = 'Prepared Food'
);

INSERT INTO products (seller_id, product, category, price, quantity, image_path)
SELECT NULL, 'Farm Eggs', 'Dairy & Eggs', 9.00, 60, '../assets/img/product-gallery/eggs.jpg'
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM products WHERE seller_id IS NULL AND product = 'Farm Eggs' AND category = 'Dairy & Eggs'
);

INSERT INTO products (seller_id, product, category, price, quantity, image_path)
SELECT NULL, 'Fresh Bread', 'Bakery', 45.00, 25, '../assets/img/product-gallery/bread.jpg'
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM products WHERE seller_id IS NULL AND product = 'Fresh Bread' AND category = 'Bakery'
);

INSERT INTO products (seller_id, product, category, price, quantity, image_path)
SELECT NULL, 'Chicken Breast', 'Meat', 320.00, 18, '../assets/img/product-gallery/chicken-breast.jpg'
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM products WHERE seller_id IS NULL AND product = 'Chicken Breast' AND category = 'Meat'
);

INSERT INTO products (seller_id, product, category, price, quantity, image_path)
SELECT NULL, 'Pork Chops', 'Meat', 290.00, 22, '../assets/img/product-gallery/pork-chop.jpg'
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM products WHERE seller_id IS NULL AND product = 'Pork Chops' AND category = 'Meat'
);

INSERT INTO products (seller_id, product, category, price, quantity, image_path)
SELECT NULL, 'Fresh Shrimp', 'Seafood', 380.00, 15, '../assets/img/product-gallery/shrimp.jpg'
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM products WHERE seller_id IS NULL AND product = 'Fresh Shrimp' AND category = 'Seafood'
);

INSERT INTO products (seller_id, product, category, price, quantity, image_path)
SELECT NULL, 'Potatoes', 'Vegetables', 70.00, 40, '../assets/img/product-gallery/potatoes.jpg'
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM products WHERE seller_id IS NULL AND product = 'Potatoes' AND category = 'Vegetables'
);

INSERT INTO products (seller_id, product, category, price, quantity, image_path)
SELECT NULL, 'Broccoli', 'Vegetables', 120.00, 25, '../assets/img/product-gallery/broccoli.jpg'
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM products WHERE seller_id IS NULL AND product = 'Broccoli' AND category = 'Vegetables'
);

INSERT INTO products (seller_id, product, category, price, quantity, image_path)
SELECT NULL, 'Red Onions', 'Vegetables', 95.00, 35, '../assets/img/product-gallery/red-onions.jpg'
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM products WHERE seller_id IS NULL AND product = 'Red Onions' AND category = 'Vegetables'
);

INSERT INTO products (seller_id, product, category, price, quantity, image_path)
SELECT NULL, 'Bananas', 'Fruits', 75.00, 40, '../assets/img/product-gallery/bananas.jpg'
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM products WHERE seller_id IS NULL AND product = 'Bananas' AND category = 'Fruits'
);

INSERT INTO products (seller_id, product, category, price, quantity, image_path)
SELECT NULL, 'Mangoes', 'Fruits', 140.00, 28, '../assets/img/product-gallery/mangoes.jpg'
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM products WHERE seller_id IS NULL AND product = 'Mangoes' AND category = 'Fruits'
);

INSERT INTO products (seller_id, product, category, price, quantity, image_path)
SELECT NULL, 'Fresh Milk', 'Dairy & Eggs', 110.00, 30, '../assets/img/product-gallery/milk-bottle.jpg'
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM products WHERE seller_id IS NULL AND product = 'Fresh Milk' AND category = 'Dairy & Eggs'
);

INSERT INTO products (seller_id, product, category, price, quantity, image_path)
SELECT NULL, 'Cheddar Cheese', 'Dairy & Eggs', 185.00, 20, '../assets/img/product-gallery/cheddar-cheese.jpg'
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM products WHERE seller_id IS NULL AND product = 'Cheddar Cheese' AND category = 'Dairy & Eggs'
);

INSERT INTO products (seller_id, product, category, price, quantity, image_path)
SELECT NULL, 'Pandesal', 'Bakery', 8.00, 100, '../assets/img/product-gallery/pandesal.jpg'
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM products WHERE seller_id IS NULL AND product = 'Pandesal' AND category = 'Bakery'
);

INSERT IGNORE INTO product_categories (name)
SELECT DISTINCT TRIM(category)
FROM products
WHERE TRIM(category) <> '';

UPDATE products
SET image_path = CASE
    WHEN product = 'Chicken Breast' AND category = 'Meat' THEN '../assets/img/product-gallery/chicken-breast.jpg'
    WHEN product = 'Pork Chops' AND category = 'Meat' THEN '../assets/img/product-gallery/pork-chop.jpg'
    WHEN product = 'Fresh Shrimp' AND category = 'Seafood' THEN '../assets/img/product-gallery/shrimp.jpg'
    WHEN product = 'Potatoes' AND category = 'Vegetables' THEN '../assets/img/product-gallery/potatoes.jpg'
    WHEN product = 'Broccoli' AND category = 'Vegetables' THEN '../assets/img/product-gallery/broccoli.jpg'
    WHEN product = 'Red Onions' AND category = 'Vegetables' THEN '../assets/img/product-gallery/red-onions.jpg'
    WHEN product = 'Bananas' AND category = 'Fruits' THEN '../assets/img/product-gallery/bananas.jpg'
    WHEN product = 'Mangoes' AND category = 'Fruits' THEN '../assets/img/product-gallery/mangoes.jpg'
    WHEN product = 'Fresh Milk' AND category = 'Dairy & Eggs' THEN '../assets/img/product-gallery/milk-bottle.jpg'
    WHEN product = 'Cheddar Cheese' AND category = 'Dairy & Eggs' THEN '../assets/img/product-gallery/cheddar-cheese.jpg'
    WHEN product = 'Pandesal' AND category = 'Bakery' THEN '../assets/img/product-gallery/pandesal.jpg'
    ELSE image_path
END
WHERE seller_id IS NULL
  AND (
      (product = 'Chicken Breast' AND category = 'Meat')
      OR (product = 'Pork Chops' AND category = 'Meat')
      OR (product = 'Fresh Shrimp' AND category = 'Seafood')
      OR (product = 'Potatoes' AND category = 'Vegetables')
      OR (product = 'Broccoli' AND category = 'Vegetables')
      OR (product = 'Red Onions' AND category = 'Vegetables')
      OR (product = 'Bananas' AND category = 'Fruits')
      OR (product = 'Mangoes' AND category = 'Fruits')
      OR (product = 'Fresh Milk' AND category = 'Dairy & Eggs')
      OR (product = 'Cheddar Cheese' AND category = 'Dairy & Eggs')
      OR (product = 'Pandesal' AND category = 'Bakery')
  );

DELETE FROM products
WHERE seller_id IS NULL
  AND product = 'Pancit'
  AND category = 'Prepared Food';
