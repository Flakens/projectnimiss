ALTER TABLE orders
    ADD COLUMN payment_method ENUM('gcash', 'cod', 'card') NOT NULL DEFAULT 'cod' AFTER total_amount,
    ADD COLUMN payment_status ENUM('pending', 'preview') NOT NULL DEFAULT 'pending' AFTER payment_method,
    ADD COLUMN order_status ENUM('pending', 'confirmed', 'preparing', 'out_for_delivery', 'delivered', 'cancelled') NOT NULL DEFAULT 'confirmed' AFTER payment_status;
