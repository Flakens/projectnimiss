USE food;

-- One row per status an order has reached, so the order page can show
-- when each step happened ("Preparing · Dec 15, 6:15 PM").
CREATE TABLE IF NOT EXISTS order_status_history (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id BIGINT UNSIGNED NOT NULL,
    order_status ENUM('confirmed', 'preparing', 'out_for_delivery', 'delivered', 'cancelled') NOT NULL,
    changed_by INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY index_order_status_history_order (order_id, created_at),
    CONSTRAINT fk_order_status_history_order
        FOREIGN KEY (order_id) REFERENCES orders (id)
        ON DELETE CASCADE,
    CONSTRAINT fk_order_status_history_user
        FOREIGN KEY (changed_by) REFERENCES users (id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Backfill existing orders. Safe to run more than once.
-- Every order was confirmed when it was placed.
INSERT INTO order_status_history (order_id, order_status, changed_by, created_at)
SELECT o.id, 'confirmed', o.user_id, o.created_at
FROM orders o
WHERE NOT EXISTS (
    SELECT 1 FROM order_status_history h
    WHERE h.order_id = o.id AND h.order_status = 'confirmed'
);

-- Later changes were already recorded as buyer notifications, with their time.
INSERT INTO order_status_history (order_id, order_status, created_at)
SELECT n.order_id, n.order_status, MIN(n.created_at)
FROM purchase_notifications n
WHERE n.order_status <> 'confirmed'
  AND NOT EXISTS (
    SELECT 1 FROM order_status_history h
    WHERE h.order_id = n.order_id AND h.order_status = n.order_status
  )
GROUP BY n.order_id, n.order_status;
