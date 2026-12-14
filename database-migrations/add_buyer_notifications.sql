CREATE TABLE IF NOT EXISTS purchase_notifications (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    buyer_id INT UNSIGNED NOT NULL,
    order_id BIGINT UNSIGNED NOT NULL,
    order_status ENUM('confirmed','preparing','out_for_delivery','delivered','cancelled') NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    read_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY index_purchase_notifications_unread (buyer_id, read_at, created_at),
    CONSTRAINT fk_purchase_notifications_buyer
        FOREIGN KEY (buyer_id) REFERENCES users (id)
        ON DELETE CASCADE,
    CONSTRAINT fk_purchase_notifications_order
        FOREIGN KEY (order_id) REFERENCES orders (id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
