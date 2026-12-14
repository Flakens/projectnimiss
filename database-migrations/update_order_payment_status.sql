ALTER TABLE orders
    MODIFY COLUMN payment_status ENUM('pending','paid','preview','refunded','cancelled')
    NOT NULL DEFAULT 'pending';
