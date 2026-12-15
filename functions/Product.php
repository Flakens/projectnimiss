<?php

require_once __DIR__ . '/../db/connection.php';

class Product
{
    private mysqli $connection;

    public function __construct()
    {
        $this->connection = getDatabaseConnection();
    }

    public function fetchAll(): array
    {
        $result = $this->connection->query(
            'SELECT id, product, category, price, quantity, image_path
             FROM products
             ORDER BY category, product'
        );

        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function fetchCategories(bool $inStockOnly = false): array
    {
        $query = 'SELECT name AS category FROM product_categories';
        if ($inStockOnly) {
            $query .= ' WHERE EXISTS (
                SELECT 1 FROM products
                WHERE products.category = product_categories.name AND products.quantity > 0
            )';
        }
        $result = $this->connection->query($query . ' ORDER BY category');

        return array_column($result->fetch_all(MYSQLI_ASSOC), 'category');
    }

    public function addCategory(string $category): ?string
    {
        $category = trim($category);
        if ($category === '' || strlen($category) > 100) {
            return 'Category must be between 1 and 100 characters.';
        }

        try {
            $stmt = $this->connection->prepare('INSERT INTO product_categories (name) VALUES (?)');
            $stmt->bind_param('s', $category);
            $stmt->execute();
            $stmt->close();
        } catch (mysqli_sql_exception $exception) {
            if ((int) $exception->getCode() === 1062) {
                return 'That category already exists.';
            }

            throw $exception;
        }

        return null;
    }

    public function countForShop(string $search, string $category): int
    {
        $search = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim($search));
        $searchPattern = '%' . $search . '%';
        $stmt = $this->connection->prepare(
            "SELECT COUNT(*) AS total
             FROM products p
             WHERE p.quantity > 0
                 AND (? = '' OR p.category = ?)
                 AND (? = '' OR p.product LIKE ? OR p.category LIKE ?)"
        );
        $stmt->bind_param('sssss', $category, $category, $search, $searchPattern, $searchPattern);

        $stmt->execute();
        $total = (int) $stmt->get_result()->fetch_assoc()['total'];
        $stmt->close();

        return $total;
    }

    public function fetchForShop(
        string $search,
        string $category,
        int $limit = 10,
        int $offset = 0,
        string $sort = 'popular'
    ): array {
        $search = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim($search));
        $searchPattern = '%' . $search . '%';
        $limit = max(1, min($limit, 50));
        $offset = max(0, $offset);
        $orderClause = 'COALESCE(product_sales.units_sold, 0) DESC, p.category, p.product, p.id';
        if ($sort === 'price-low') {
            $orderClause = 'p.price ASC, p.product, p.id';
        } elseif ($sort === 'price-high') {
            $orderClause = 'p.price DESC, p.product, p.id';
        } elseif ($sort === 'newest') {
            $orderClause = 'p.id DESC';
        } elseif ($sort === 'name') {
            $orderClause = 'p.product ASC';
        }

        $stmt = $this->connection->prepare(
            $this->shopSelectQuery(true) . "
             WHERE p.quantity > 0
                 AND (? = '' OR p.category = ?)
                 AND (? = '' OR p.product LIKE ? OR p.category LIKE ?)
             ORDER BY " . $orderClause . "
             LIMIT ? OFFSET ?"
        );
        $stmt->bind_param(
            'sssssii',
            $category,
            $category,
            $search,
            $searchPattern,
            $searchPattern,
            $limit,
            $offset
        );
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $rows;
    }

    public function fetchForManager(int $userId, bool $isAdmin): array
    {
        if ($isAdmin) {
            return $this->fetchAll();
        }

        $stmt = $this->connection->prepare(
            'SELECT id, product, category, price, quantity, image_path
             FROM products WHERE seller_id = ? ORDER BY category, product'
        );
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $rows;
    }

    public function fetchById(int $id): ?array
    {
        $stmt = $this->connection->prepare($this->shopSelectQuery() . ' WHERE p.id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $result ?: null;
    }

    public function fetchRelatedForShop(int $productId, string $category): array
    {
        $stmt = $this->connection->prepare(
            $this->shopSelectQuery() . '
             WHERE p.quantity > 0 AND p.category = ? AND p.id <> ?
             ORDER BY p.product'
        );
        $stmt->bind_param('si', $category, $productId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $rows;
    }

    public function fetchByIdForManager(int $id, int $userId, bool $isAdmin): ?array
    {
        $stmt = $this->connection->prepare(
            'SELECT id, seller_id, product, category, price, quantity, image_path
             FROM products
             WHERE id = ? AND (? = 1 OR seller_id = ?)'
        );
        $adminFlag = $isAdmin ? 1 : 0;
        $stmt->bind_param('iii', $id, $adminFlag, $userId);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $result ?: null;
    }

    public function add(
        string $product,
        string $category,
        string $price,
        string $quantity,
        ?string $imagePath = null,
        ?int $sellerId = null
    ): ?string {
        $values = $this->validateValues($product, $category, $price, $quantity);
        if (is_string($values)) {
            return $values;
        }

        [$product, $category, $price, $quantity] = $values;
        if ($this->hasDuplicate($product, $sellerId, null)) {
            return 'Your shop already has a product with the same name. Other sellers may list the same item.';
        }

        try {
            $stmt = $this->connection->prepare(
                'INSERT INTO products (product, category, price, quantity, image_path, seller_id)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmt->bind_param('sssssi', $product, $category, $price, $quantity, $imagePath, $sellerId);
            $stmt->execute();
            $stmt->close();
        } catch (mysqli_sql_exception $exception) {
            if ((int) $exception->getCode() === 1062) {
                return 'Your shop already has a product with the same name and category. Other sellers may list the same item.';
            }

            throw $exception;
        }

        return null;
    }

    public function update(
        int $id,
        string $product,
        string $category,
        string $price,
        string $quantity,
        ?string $imagePath = null,
        int $userId = 0,
        bool $isAdmin = false
    ): ?string {
        if ($id < 1) {
            return 'Invalid product.';
        }

        $existingProduct = $this->fetchByIdForManager($id, $userId, $isAdmin);
        if ($existingProduct === null) {
            return 'Invalid product.';
        }

        $values = $this->validateValues($product, $category, $price, $quantity);
        if (is_string($values)) {
            return $values;
        }

        [$product, $category, $price, $quantity] = $values;
        $productNameToCheck = $product !== $existingProduct['product'] ? $product : null;
        $sellerId = $existingProduct['seller_id'] === null
            ? null
            : (int) $existingProduct['seller_id'];
        if ($this->hasDuplicate($productNameToCheck, $sellerId, $id)) {
            return 'Your shop already has a product with the same name. Other sellers may list the same item.';
        }

        try {
            $stmt = $this->connection->prepare(
                'UPDATE products
                 SET product = ?, category = ?, price = ?, quantity = ?,
                     image_path = COALESCE(?, image_path)
                 WHERE id = ? AND (? = 1 OR seller_id = ?)'
            );
            $adminFlag = $isAdmin ? 1 : 0;
            $stmt->bind_param(
                'ssssiiii',
                $product,
                $category,
                $price,
                $quantity,
                $imagePath,
                $id,
                $adminFlag,
                $userId
            );
            $stmt->execute();
            $stmt->close();
        } catch (mysqli_sql_exception $exception) {
            if ((int) $exception->getCode() === 1062) {
                return 'Your shop already has a product with the same name and category. Other sellers may list the same item.';
            }

            throw $exception;
        }

        return null;
    }

    public function delete(int $id, int $userId, bool $isAdmin): bool
    {
        $stmt = $this->connection->prepare(
            'DELETE FROM products WHERE id = ? AND (? = 1 OR seller_id = ?)'
        );
        $adminFlag = $isAdmin ? 1 : 0;
        $stmt->bind_param('iii', $id, $adminFlag, $userId);
        $stmt->execute();
        $deleted = $stmt->affected_rows > 0;
        $stmt->close();

        return $deleted;
    }

    private function hasDuplicate(
        ?string $product,
        ?int $sellerId,
        ?int $excludeId
    ): bool {
        $stmt = $this->connection->prepare(
            'SELECT id
             FROM products
             WHERE seller_id <=> ?
                 AND (? IS NULL OR product = ?)
                 AND (? IS NULL OR id <> ?)
             LIMIT 1'
        );
        $stmt->bind_param(
            'issii',
            $sellerId,
            $product,
            $product,
            $excludeId,
            $excludeId
        );
        $stmt->execute();
        $exists = $stmt->get_result()->num_rows > 0;
        $stmt->close();

        return $exists;
    }

    private function shopSelectQuery(bool $includeSales = false): string
    {
        $query = "SELECT p.id, p.product, p.category, p.price, p.quantity, p.image_path,
                         COALESCE(
                             (SELECT application.store_name
                              FROM seller_applications application
                              WHERE application.user_id = p.seller_id
                                  AND application.status = 'approved'
                              ORDER BY application.reviewed_at DESC, application.id DESC
                              LIMIT 1),
                             u.username,
                             'The Local Foods'
                         ) AS shop_name";
        if ($includeSales) {
            $query .= ', COALESCE(product_sales.units_sold, 0) AS units_sold';
        }
        $query .= '
                  FROM products p
                  LEFT JOIN users u ON u.id = p.seller_id';
        if ($includeSales) {
            $query .= '
                  LEFT JOIN (
                      SELECT product_id, SUM(quantity) AS units_sold
                      FROM order_items
                      WHERE product_id IS NOT NULL
                      GROUP BY product_id
                  ) product_sales ON product_sales.product_id = p.id';
        }

        return $query;
    }

    private function validateValues(
        string $product,
        string $category,
        string $price,
        string $quantity
    ): array|string {
        $product = trim($product);
        $category = trim($category);
        $price = trim($price);

        if ($product === '' || strlen($product) > 150) {
            return 'Product name must be between 1 and 150 characters.';
        }

        if ($category === '' || strlen($category) > 100) {
            return 'Category must be between 1 and 100 characters.';
        }
        if (!$this->categoryExists($category)) {
            return 'Choose a category from the available list.';
        }

        if (!preg_match('/^(?:0|[1-9][0-9]{0,7})(?:\.[0-9]{1,2})?$/', $price)) {
            return 'Enter a price with up to 8 whole digits and 2 decimal places.';
        }

        $quantityValue = normalizeSaleQuantity($quantity, $category);
        if (is_string($quantityValue) && !preg_match('/^(?:0|[1-9][0-9]{0,7})(?:\.[0-9]{1,3})?$/', $quantityValue)) {
            return $quantityValue;
        }

        return [$product, $category, $price, $quantityValue];
    }

    private function categoryExists(string $category): bool
    {
        $stmt = $this->connection->prepare(
            'SELECT 1 FROM product_categories WHERE name = ? LIMIT 1'
        );
        $stmt->bind_param('s', $category);
        $stmt->execute();
        $exists = $stmt->get_result()->num_rows > 0;
        $stmt->close();

        return $exists;
    }
}
