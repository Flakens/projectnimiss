<?php

require_once __DIR__ . '/../db/connection.php';

class Order
{
    /** Every status a seller or admin can set, with its display label. */
    public const STATUS_LABELS = [
        'confirmed' => 'Confirmed',
        'preparing' => 'Preparing',
        'shipping' => 'Shipping',
        'parcel_on_transit' => 'Parcel on transit',
        'out_for_delivery' => 'Out for delivery',
        'delivered' => 'Delivered',
        'cancelled' => 'Cancelled',
    ];

    /** The normal delivery flow, in order (shown as the progress timeline). */
    public const STATUS_FLOW = [
        'confirmed',
        'preparing',
        'shipping',
        'parcel_on_transit',
        'out_for_delivery',
        'delivered',
    ];

    /** Statuses that end an order; nothing can change after them. */
    public const FINAL_STATUSES = ['delivered', 'cancelled'];

    public const PAYMENT_METHOD_LABELS = [
        'cod' => 'Cash on delivery',
        'gcash' => 'GCash',
        'card' => 'Card',
    ];

    public const PAYMENT_STATUSES = ['pending', 'paid', 'preview', 'refunded', 'cancelled'];

    private mysqli $connection;

    public static function statusLabel(string $status): string
    {
        return self::STATUS_LABELS[$status] ?? ucfirst(str_replace('_', ' ', $status));
    }

    /**
     * Whether an order may move from $current to $next. Orders only move
     * forward along STATUS_FLOW, may be cancelled until they are final,
     * and never change once delivered or cancelled.
     */
    public static function canChangeStatus(string $current, string $next): bool
    {
        if (!isset(self::STATUS_LABELS[$next]) || in_array($current, self::FINAL_STATUSES, true)) {
            return false;
        }
        if ($next === 'cancelled') {
            return true;
        }

        $currentIndex = $current === 'pending' ? -1 : array_search($current, self::STATUS_FLOW, true);
        $nextIndex = array_search($next, self::STATUS_FLOW, true);

        return $currentIndex !== false && $nextIndex > $currentIndex;
    }

    public function __construct()
    {
        $this->connection = getDatabaseConnection();
    }

    public function place(
        int $userId,
        string $fullName,
        string $email,
        string $address,
        array $items,
        string $paymentMethod = 'cod'
    ): array|string {
        $fullName = trim($fullName);
        $email = trim($email);
        $address = trim($address);

        if ($fullName === '' || strlen($fullName) > 150) {
            return 'Enter a name no longer than 150 characters.';
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
            return 'Enter a valid email address.';
        }

        if ($address === '' || strlen($address) > 2000) {
            return 'Enter a delivery address no longer than 2,000 characters.';
        }
        if (!isset(self::PAYMENT_METHOD_LABELS[$paymentMethod])) {
            return 'Choose a valid payment method.';
        }

        $normalizedItems = [];
        foreach ($items as $id => $quantity) {
            $productId = filter_var((string) $id, FILTER_VALIDATE_INT);
            $itemQuantity = is_numeric($quantity) ? (float) $quantity : 0.0;
            if ($productId === false || $productId < 1 || $itemQuantity <= 0) {
                return 'Your cart contains an invalid item. Review your cart and try again.';
            }

            $normalizedItems[$productId] = $itemQuantity;
        }

        if ($normalizedItems === []) {
            return 'Your cart is empty.';
        }
        if ($userId < 1) {
            return 'Sign in before placing an order.';
        }

        ksort($normalizedItems, SORT_NUMERIC);
        $this->connection->begin_transaction();

        try {
            $lockedProducts = [];
            $total = 0.0;
            $selectProduct = $this->connection->prepare(
                'SELECT id, seller_id, product, category, price, quantity
                 FROM products WHERE id = ? FOR UPDATE'
            );

            foreach ($normalizedItems as $productId => $quantity) {
                $selectProduct->bind_param('i', $productId);
                $selectProduct->execute();
                $product = $selectProduct->get_result()->fetch_assoc();

                if ($product === null || (float) $product['quantity'] < $quantity) {
                    $selectProduct->close();
                    $this->connection->rollback();
                    return 'An item sold out or no longer has enough stock. Review your cart and try again.';
                }

                $lockedProducts[$productId] = $product;
                $total += (float) $product['price'] * $quantity;
            }

            $selectProduct->close();
            $totalAmount = number_format($total, 2, '.', '');

            $paymentStatus = $paymentMethod === 'cod' ? 'pending' : 'preview';
            $insertOrder = $this->connection->prepare(
                'INSERT INTO orders
                    (user_id, full_name, email, delivery_address, total_amount, payment_method, payment_status, order_status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $orderStatus = 'confirmed';
            $insertOrder->bind_param(
                'isssssss',
                $userId,
                $fullName,
                $email,
                $address,
                $totalAmount,
                $paymentMethod,
                $paymentStatus,
                $orderStatus
            );
            $insertOrder->execute();
            $orderId = (int) $this->connection->insert_id;
            $insertOrder->close();

            $insertItem = $this->connection->prepare(
                'INSERT INTO order_items (order_id, product_id, product_name, category, quantity, unit_price)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $updateStock = $this->connection->prepare(
                'UPDATE products SET quantity = quantity - ? WHERE id = ? AND quantity >= ?'
            );
            $insertNotification = $this->connection->prepare(
                'INSERT INTO seller_notifications
                    (seller_id, product_id, product_name, notification_type, order_id, quantity)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );

            foreach ($normalizedItems as $productId => $quantity) {
                $product = $lockedProducts[$productId];
                $unitPrice = (string) $product['price'];
                $productName = (string) $product['product'];
                $category = (string) $product['category'];

                $insertItem->bind_param(
                    'iissds',
                    $orderId,
                    $productId,
                    $productName,
                    $category,
                    $quantity,
                    $unitPrice
                );
                $insertItem->execute();

                $updateStock->bind_param('did', $quantity, $productId, $quantity);
                $updateStock->execute();
                if ($updateStock->affected_rows !== 1) {
                    throw new RuntimeException('Inventory changed before the order could be confirmed.');
                }

                if ($product['seller_id'] !== null) {
                    $sellerId = (int) $product['seller_id'];
                    $notificationType = 'purchase';
                    $insertNotification->bind_param(
                        'iissid',
                        $sellerId,
                        $productId,
                        $productName,
                        $notificationType,
                        $orderId,
                        $quantity
                    );
                    $insertNotification->execute();

                    if (abs((float) $product['quantity'] - $quantity) < 0.0001) {
                        $notificationType = 'sold_out';
                        $insertNotification->bind_param(
                            'iissid',
                            $sellerId,
                            $productId,
                            $productName,
                            $notificationType,
                            $orderId,
                            $quantity
                        );
                        $insertNotification->execute();
                    }
                }
            }

            $insertItem->close();
            $updateStock->close();
            $insertNotification->close();
            $this->recordStatus($orderId, 'confirmed', $userId);
            $this->connection->commit();

            return ['order_id' => $orderId, 'total' => $totalAmount];
        } catch (Throwable $exception) {
            $this->connection->rollback();
            throw $exception;
        }
    }

    /**
     * Filters accepted by the fetch and count methods:
     *   search         matches order number, name, email or address
     *   status         one of STATUS_LABELS' keys
     *   payment_method one of PAYMENT_METHOD_LABELS' keys
     * Unknown or empty values are ignored.
     */
    public function fetchForBuyer(int $userId, array $filters = []): array
    {
        return $this->fetchOrders('o.user_id = ?', 'i', [$userId], $filters);
    }

    public function fetchForSeller(int $sellerId, array $filters = []): array
    {
        return $this->fetchOrders(self::SELLER_SCOPE, 'i', [$sellerId], $filters);
    }

    public function fetchAll(array $filters = []): array
    {
        return $this->fetchOrders('1 = 1', '', [], $filters);
    }

    public function countForBuyer(int $userId): int
    {
        return $this->countOrders('o.user_id = ?', 'i', [$userId]);
    }

    public function countForSeller(int $sellerId): int
    {
        return $this->countOrders(self::SELLER_SCOPE, 'i', [$sellerId]);
    }

    /** Orders containing at least one product sold by the seller. */
    private const SELLER_SCOPE = 'EXISTS (
        SELECT 1 FROM order_items soi
        JOIN products sp ON sp.id = soi.product_id
        WHERE soi.order_id = o.id AND sp.seller_id = ?
    )';

    private function fetchOrders(string $scope, string $types, array $params, array $filters): array
    {
        $where = [$scope];
        $search = trim((string) ($filters['search'] ?? ''));
        $status = (string) ($filters['status'] ?? '');
        $paymentMethod = (string) ($filters['payment_method'] ?? '');

        if (isset(self::STATUS_LABELS[$status])) {
            $where[] = 'o.order_status = ?';
            $types .= 's';
            $params[] = $status;
        }
        if (isset(self::PAYMENT_METHOD_LABELS[$paymentMethod])) {
            $where[] = 'o.payment_method = ?';
            $types .= 's';
            $params[] = $paymentMethod;
        }
        if ($search !== '') {
            // Search "#12" the same as "12", and treat % and _ literally.
            $like = '%' . addcslashes(ltrim($search, '#'), '%_\\') . '%';
            $where[] = '(CAST(o.id AS CHAR) LIKE ? OR o.full_name LIKE ?
                         OR o.email LIKE ? OR o.delivery_address LIKE ?)';
            $types .= 'ssss';
            array_push($params, $like, $like, $like, $like);
        }

        $stmt = $this->connection->prepare(
            'SELECT o.id, o.full_name, o.email, o.delivery_address,
                    o.total_amount, o.payment_method, o.payment_status,
                    o.order_status, o.created_at
             FROM orders o
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY o.created_at DESC, o.id DESC'
        );
        if ($types !== '') {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $orders;
    }

    private function countOrders(string $scope, string $types, array $params): int
    {
        $stmt = $this->connection->prepare('SELECT COUNT(*) FROM orders o WHERE ' . $scope);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $count = (int) $stmt->get_result()->fetch_row()[0];
        $stmt->close();

        return $count;
    }

    public function fetchItems(int $orderId): array
    {
        return $this->fetchItemsForOrders([$orderId])[$orderId] ?? [];
    }

    /**
     * Load the items of many orders in one query.
     * Returns [order_id => [item, ...]]; orders without items are absent.
     */
    public function fetchItemsForOrders(array $orderIds): array
    {
        $orderIds = array_values(array_unique(array_map('intval', $orderIds)));
        if ($orderIds === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
        $stmt = $this->connection->prepare(
            'SELECT oi.order_id, oi.product_name, oi.category, oi.quantity,
                    oi.unit_price, oi.product_id, p.image_path
             FROM order_items oi
             LEFT JOIN products p ON p.id = oi.product_id
             WHERE oi.order_id IN (' . $placeholders . ')
             ORDER BY oi.order_id, oi.id'
        );
        $stmt->bind_param(str_repeat('i', count($orderIds)), ...$orderIds);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        $itemsByOrder = [];
        foreach ($rows as $row) {
            $itemsByOrder[(int) $row['order_id']][] = $row;
        }

        return $itemsByOrder;
    }

    /**
     * When each order reached each status.
     * Returns [order_id => [status => 'Y-m-d H:i:s']]; if a status was
     * somehow reached twice, the first time wins.
     */
    public function fetchStatusTimes(array $orderIds): array
    {
        $orderIds = array_values(array_unique(array_map('intval', $orderIds)));
        if ($orderIds === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
        try {
            $stmt = $this->connection->prepare(
                'SELECT order_id, order_status, MIN(created_at) AS reached_at
                 FROM order_status_history
                 WHERE order_id IN (' . $placeholders . ')
                 GROUP BY order_id, order_status'
            );
        } catch (mysqli_sql_exception $exception) {
            // Table not created yet: run add_order_status_history.sql.
            if ((int) $exception->getCode() === 1146) {
                return [];
            }
            throw $exception;
        }
        $stmt->bind_param(str_repeat('i', count($orderIds)), ...$orderIds);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        $times = [];
        foreach ($rows as $row) {
            $times[(int) $row['order_id']][$row['order_status']] = $row['reached_at'];
        }

        return $times;
    }

    /** Log a status change. Skipped quietly if the history table does not exist yet. */
    private function recordStatus(int $orderId, string $orderStatus, ?int $changedBy): void
    {
        try {
            $stmt = $this->connection->prepare(
                'INSERT INTO order_status_history (order_id, order_status, changed_by)
                 VALUES (?, ?, ?)'
            );
            $stmt->bind_param('isi', $orderId, $orderStatus, $changedBy);
            $stmt->execute();
            $stmt->close();
        } catch (mysqli_sql_exception $exception) {
            if ((int) $exception->getCode() !== 1146) {
                throw $exception;
            }
        }
    }

    public function updateStatus(int $orderId, string $orderStatus, ?int $changedBy = null): ?string
    {
        if (!isset(self::STATUS_LABELS[$orderStatus])) {
            return 'Invalid order status.';
        }

        $stmt = $this->connection->prepare(
            'SELECT order_status FROM orders WHERE id = ?'
        );
        $stmt->bind_param('i', $orderId);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($result === null) {
            return 'Order not found.';
        }

        $currentStatus = (string) $result['order_status'];

        if ($currentStatus !== 'pending' && !isset(self::STATUS_LABELS[$currentStatus])) {
            return 'The current order status is invalid.';
        }

        if (in_array($currentStatus, self::FINAL_STATUSES, true)) {
            return 'A delivered or cancelled order cannot be changed.';
        }

        if (!self::canChangeStatus($currentStatus, $orderStatus)) {
            return 'Order status can only move forward.';
        }

        $this->connection->begin_transaction();

        if ($orderStatus === 'cancelled') {
            $itemStmt = $this->connection->prepare(
                'SELECT product_id, quantity FROM order_items WHERE order_id = ? AND product_id IS NOT NULL'
            );
            $itemStmt->bind_param('i', $orderId);
            $itemStmt->execute();
            $items = $itemStmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $itemStmt->close();

            $restockStmt = $this->connection->prepare(
                'UPDATE products SET quantity = quantity + ? WHERE id = ?'
            );
            foreach ($items as $item) {
                $productId = (int) $item['product_id'];
                $quantity = (float) $item['quantity'];
                $restockStmt->bind_param('di', $quantity, $productId);
                $restockStmt->execute();
            }
            $restockStmt->close();

            $paymentStmt = $this->connection->prepare(
                'UPDATE orders SET payment_status = CASE
                    WHEN payment_method = \'cod\' THEN \'cancelled\'
                    ELSE payment_status
                 END
                 WHERE id = ?'
            );
            $paymentStmt->bind_param('i', $orderId);
            $paymentStmt->execute();
            $paymentStmt->close();
        }

        $stmt = $this->connection->prepare(
            'UPDATE orders SET order_status = ? WHERE id = ?'
        );
        $stmt->bind_param('si', $orderStatus, $orderId);
        $stmt->execute();
        $changed = $stmt->affected_rows > 0;
        $stmt->close();

        if (!$changed) {
            $this->connection->rollback();
            return 'The order status was not changed.';
        }

        $this->recordStatus($orderId, $orderStatus, $changedBy);

        $buyerStmt = $this->connection->prepare(
            'SELECT user_id FROM orders WHERE id = ?'
        );
        $buyerStmt->bind_param('i', $orderId);
        $buyerStmt->execute();
        $buyerRow = $buyerStmt->get_result()->fetch_assoc();
        $buyerStmt->close();

        if ($buyerRow !== null && $buyerRow['user_id'] !== null) {
            $buyerId = (int) $buyerRow['user_id'];
            try {
                $notificationStmt = $this->connection->prepare(
                    'INSERT INTO purchase_notifications (buyer_id, order_id, order_status)
                     VALUES (?, ?, ?)'
                );
                $notificationStmt->bind_param('iis', $buyerId, $orderId, $orderStatus);
                $notificationStmt->execute();
                $notificationStmt->close();
            } catch (mysqli_sql_exception $exception) {
                if ((int) $exception->getCode() !== 1146) {
                    $this->connection->rollback();
                    throw $exception;
                }
            }
        }

        $this->connection->commit();
        return null;
    }

    public function cancelForBuyer(int $buyerId, int $orderId): ?string
    {
        $stmt = $this->connection->prepare(
            'SELECT order_status FROM orders WHERE id = ? AND user_id = ?'
        );
        $stmt->bind_param('ii', $orderId, $buyerId);
        $stmt->execute();
        $order = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($order === null) {
            return 'Order not found.';
        }
        if (!in_array($order['order_status'], ['confirmed', 'pending'], true)) {
            return 'This order can no longer be cancelled.';
        }

        return $this->updateStatus($orderId, 'cancelled', $buyerId);
    }

    public function updatePaymentStatus(int $orderId, string $paymentStatus): ?string
    {
        if (!in_array($paymentStatus, self::PAYMENT_STATUSES, true)) {
            return 'Invalid payment status.';
        }

        $stmt = $this->connection->prepare(
            'UPDATE orders SET payment_status = ? WHERE id = ?'
        );
        $stmt->bind_param('si', $paymentStatus, $orderId);
        $stmt->execute();
        $changed = $stmt->affected_rows > 0;
        $stmt->close();

        return $changed ? null : 'The payment status was not changed.';
    }

    public function updateStatusForSeller(int $sellerId, int $orderId, string $orderStatus): ?string
    {
        if (!isset(self::STATUS_LABELS[$orderStatus])) {
            return 'Invalid order status.';
        }

        $stmt = $this->connection->prepare(
            'SELECT 1
             FROM order_items oi
             JOIN products p ON p.id = oi.product_id
             WHERE oi.order_id = ? AND p.seller_id = ?
             LIMIT 1'
        );
        $stmt->bind_param('ii', $orderId, $sellerId);
        $stmt->execute();
        $ownsOrder = $stmt->get_result()->num_rows === 1;
        $stmt->close();

        if (!$ownsOrder) {
            return 'You can only update orders containing your products.';
        }

        return $this->updateStatus($orderId, $orderStatus, $sellerId);
    }
}
