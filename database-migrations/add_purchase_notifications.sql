ALTER TABLE seller_notifications
    ADD COLUMN notification_type ENUM('purchase', 'sold_out') NOT NULL DEFAULT 'purchase' AFTER product_name,
    ADD COLUMN order_id BIGINT UNSIGNED NULL AFTER notification_type,
    ADD COLUMN quantity INT UNSIGNED NULL AFTER order_id,
    ADD CONSTRAINT fk_seller_notifications_order
        FOREIGN KEY (order_id) REFERENCES orders (id)
        ON DELETE CASCADE;
