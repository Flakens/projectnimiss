-- Adds the "Shipping" and "Parcel on transit" order statuses between
-- Preparing and Out for delivery.
-- Safe to run more than once (MODIFY just re-applies the same list).

ALTER TABLE orders
    MODIFY COLUMN order_status ENUM('pending', 'confirmed', 'preparing', 'shipping', 'parcel_on_transit', 'out_for_delivery', 'delivered', 'cancelled') NOT NULL DEFAULT 'confirmed';

ALTER TABLE order_status_history
    MODIFY COLUMN order_status ENUM('confirmed', 'preparing', 'shipping', 'parcel_on_transit', 'out_for_delivery', 'delivered', 'cancelled') NOT NULL;

ALTER TABLE purchase_notifications
    MODIFY COLUMN order_status ENUM('confirmed', 'preparing', 'shipping', 'parcel_on_transit', 'out_for_delivery', 'delivered', 'cancelled') NOT NULL;
