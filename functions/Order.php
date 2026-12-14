<?php

require_once __DIR__ . '/../db/connection.php';

class Order
{
    private mysqli $connection;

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
        if (!in_array($paymentMethod, ['gcash', 'cod', 'card'], true)) {
            return 'Choose a valid payment method.';
        }

        $normalizedItems = [];
        foreach ($items as $id => $quantity) {
            $productId = filter_var((string) $id, FILTER_VALIDATE_INT);
            $itemQuantity = filter_var($quantity, FILTER_VALIDATE_INT);
            if ($productId === false || $productId < 1 || $itemQuantity === false || $itemQuantity < 1) {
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

                if ($product === null || (int) $product['quantity'] < $quantity) {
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
                    'iissis',
                    $orderId,
                    $productId,
                    $productName,
                    $category,
                    $quantity,
                    $unitPrice
                );
                $insertItem->execute();

                $updateStock->bind_param('iii', $quantity, $productId, $quantity);
                $updateStock->execute();
                if ($updateStock->affected_rows !== 1) {
                    throw new RuntimeException('Inventory changed before the order could be confirmed.');
                }

                if ($product['seller_id'] !== null) {
                    $sellerId = (int) $product['seller_id'];
                    $notificationType = 'purchase';
                    $insertNotification->bind_param(
                        'iissii',
                        $sellerId,
                        $productId,
                        $productName,
                        $notificationType,
                        $orderId,
                        $quantity
                    );
                    $insertNotification->execute();

                    if ((int) $product['quantity'] === $quantity) {
                        $notificationType = 'sold_out';
                        $insertNotification->bind_param(
                            'iissii',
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
            $this->connection->commit();

            return ['order_id' => $orderId, 'total' => $totalAmount];
        } catch (Throwable $exception) {
            $this->connection->rollback();
            throw $exception;
        }
    }

    public function fetchForBuyer(int $userId): array
    {
        $stmt = $this->connection->prepare(
            'SELECT id, full_name, email, delivery_address, total_amount,
                    payment_method, payment_status, order_status, created_at
             FROM orders
             WHERE user_id = ?
             ORDER BY created_at DESC, id DESC'
        );
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $orders;
    }

    public function fetchForSeller(int $sellerId): array
    {
        $stmt = $this->connection->prepare(
            'SELECT DISTINCT o.id, o.full_name, o.email, o.delivery_address,
                    o.total_amount, o.payment_method, o.payment_status,
                    o.order_status, o.created_at
             FROM orders o
             JOIN order_items oi ON oi.order_id = o.id
             JOIN products p ON p.id = oi.product_id
             WHERE p.seller_id = ?
             ORDER BY o.created_at DESC, o.id DESC'
        );
        $stmt->bind_param('i', $sellerId);
        $stmt->execute();
        $orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $orders;
    }

    public function fetchAll(): array
    {
        $stmt = $this->connection->prepare(
            'SELECT o.id, o.full_name, o.email, o.delivery_address,
                    o.total_amount, o.payment_method, o.payment_status,
                    o.order_status, o.created_at
             FROM orders o
             ORDER BY o.created_at DESC, o.id DESC'
        );
        $stmt->execute();
        $orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $orders;
    }

    public function fetchItems(int $orderId): array
    {
        $stmt = $this->connection->prepare(
            'SELECT oi.product_name, oi.category, oi.quantity, oi.unit_price,
                    oi.product_id, p.image_path
             FROM order_items oi
             LEFT JOIN products p ON p.id = oi.product_id
             WHERE oi.order_id = ?
             ORDER BY oi.id ASC'
        );
        $stmt->bind_param('i', $orderId);
        $stmt->execute();
        $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $items;
    }

    public function updateStatus(int $orderId, string $orderStatus): ?string
    {
        if (!in_array($orderStatus, [
            'confirmed', 'preparing', 'out_for_delivery', 'delivered', 'cancelled'
        ], true)) {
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
        $progress = [
            'pending' => 0,
            'confirmed' => 1,
            'preparing' => 2,
            'out_for_delivery' => 3,
            'delivered' => 4,
            'cancelled' => 5,
        ];

        if (!isset($progress[$currentStatus])) {
            return 'The current order status is invalid.';
        }

        if (in_array($currentStatus, ['delivered', 'cancelled'], true)) {
            return 'A delivered or cancelled order cannot be changed.';
        }

        if ($orderStatus !== 'cancelled'
            && $progress[$orderStatus] <= $progress[$currentStatus]) {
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
                $quantity = (int) $item['quantity'];
                $restockStmt->bind_param('ii', $quantity, $productId);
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

        return $this->updateStatus($orderId, 'cancelled');
    }

    public function updatePaymentStatus(int $orderId, string $paymentStatus): ?string
    {
        if (!in_array($paymentStatus, ['pending', 'paid', 'preview', 'refunded', 'cancelled'], true)) {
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
        if (!in_array($orderStatus, [
            'confirmed', 'preparing', 'out_for_delivery', 'delivered', 'cancelled'
        ], true)) {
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

        return $this->updateStatus($orderId, $orderStatus);
    }
}
