ALTER TABLE users
    ADD COLUMN role ENUM('customer', 'seller', 'admin') NOT NULL DEFAULT 'customer',
    ALGORITHM=COPY;

ALTER TABLE products
    DROP INDEX unique_product_category,
    ADD COLUMN seller_id INT UNSIGNED NULL AFTER id,
    ADD KEY index_products_seller_id (seller_id),
    ADD UNIQUE KEY unique_seller_product_category (seller_id, product, category),
    ADD CONSTRAINT fk_products_seller
        FOREIGN KEY (seller_id) REFERENCES users (id)
        ON DELETE SET NULL,
    ALGORITHM=COPY;

CREATE TABLE seller_applications (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    store_name VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reviewed_by INT UNSIGNED NULL,
    reviewed_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY index_seller_applications_user_status (user_id, status),
    KEY index_seller_applications_status_created (status, created_at),
    CONSTRAINT fk_seller_applications_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE CASCADE,
    CONSTRAINT fk_seller_applications_reviewer
        FOREIGN KEY (reviewed_by) REFERENCES users (id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
