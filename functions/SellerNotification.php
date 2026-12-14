<?php

require_once __DIR__ . '/../db/connection.php';

class SellerNotification
{
    private mysqli $connection;

    public function __construct()
    {
        $this->connection = getDatabaseConnection();
    }

    public function fetchUnreadForSeller(int $sellerId): array
    {
        $stmt = $this->connection->prepare(
            'SELECT id, product_id, product_name, notification_type, order_id, quantity, created_at
             FROM seller_notifications
             WHERE seller_id = ? AND read_at IS NULL
             ORDER BY created_at DESC, id DESC
             LIMIT 20'
        );
        $stmt->bind_param('i', $sellerId);
        $stmt->execute();
        $notifications = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $notifications;
    }

    public function dismiss(int $notificationId, int $sellerId): bool
    {
        $stmt = $this->connection->prepare(
            'UPDATE seller_notifications
             SET read_at = CURRENT_TIMESTAMP
             WHERE id = ? AND seller_id = ? AND read_at IS NULL'
        );
        $stmt->bind_param('ii', $notificationId, $sellerId);
        $stmt->execute();
        $dismissed = $stmt->affected_rows === 1;
        $stmt->close();

        return $dismissed;
    }

    public function unreadCount(int $sellerId): int
    {
        $stmt = $this->connection->prepare(
            'SELECT COUNT(*)
             FROM seller_notifications
             WHERE seller_id = ? AND read_at IS NULL'
        );
        $stmt->bind_param('i', $sellerId);
        $stmt->execute();
        $stmt->bind_result($count);
        $stmt->fetch();
        $stmt->close();

        return (int) $count;
    }
}
