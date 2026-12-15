-- Removes the cooked food (Prepared Food) category and its products.
-- Cooked food can spoil during delivery, so the shop only sells fresh and shelf-stable goods.
-- Past orders keep their item names; order_items.product_id is set to NULL automatically.
-- Safe to run more than once.

START TRANSACTION;

DELETE FROM products
WHERE category = 'Prepared Food';

DELETE FROM product_categories
WHERE name = 'Prepared Food';

COMMIT;
