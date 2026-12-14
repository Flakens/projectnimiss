<?php

require_once __DIR__ . '/../db/connection.php';

class PurchaseNotification
{
    private mysqli $connection;

    public function __construct()
    {
        $this->connection = getDatabaseConnection();
    }

    public function unreadCount(int $buyerId): int
    {
        try {
            $stmt = $this->connection->prepare(
                'SELECT COUNT(*) FROM purchase_notifications
                 WHERE buyer_id = ? AND read_at IS NULL'
            );
            $stmt->bind_param('i', $buyerId);
            $stmt->execute();
            $stmt->bind_result($count);
            $stmt->fetch();
            $stmt->close();

            return (int) $count;
        } catch (mysqli_sql_exception $exception) {
            if ((int) $exception->getCode() === 1146) {
                return 0;
            }
            throw $exception;
        }
    }

    public function fetchUnread(int $buyerId): array
    {
        try {
            $stmt = $this->connection->prepare(
                'SELECT id, order_id, order_status, created_at
                 FROM purchase_notifications
                 WHERE buyer_id = ? AND read_at IS NULL
                 ORDER BY created_at DESC, id DESC
                 LIMIT 20'
            );
            $stmt->bind_param('i', $buyerId);
            $stmt->execute();
            $notifications = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();

            return $notifications;
        } catch (mysqli_sql_exception $exception) {
            if ((int) $exception->getCode() === 1146) {
                return [];
            }
            throw $exception;
        }
    }

    public function dismiss(int $notificationId, int $buyerId): bool
    {
        try {
            $stmt = $this->connection->prepare(
                'UPDATE purchase_notifications
                 SET read_at = CURRENT_TIMESTAMP
                 WHERE id = ? AND buyer_id = ? AND read_at IS NULL'
            );
            $stmt->bind_param('ii', $notificationId, $buyerId);
            $stmt->execute();
            $dismissed = $stmt->affected_rows === 1;
            $stmt->close();

            return $dismissed;
        } catch (mysqli_sql_exception $exception) {
            if ((int) $exception->getCode() === 1146) {
                return false;
            }
            throw $exception;
        }
    }

    public function dismissAll(int $buyerId): void
    {
        try {
            $stmt = $this->connection->prepare(
                'UPDATE purchase_notifications
                 SET read_at = CURRENT_TIMESTAMP
                 WHERE buyer_id = ? AND read_at IS NULL'
            );
            $stmt->bind_param('i', $buyerId);
            $stmt->execute();
            $stmt->close();
        } catch (mysqli_sql_exception $exception) {
            if ((int) $exception->getCode() !== 1146) {
                throw $exception;
            }
        }
    }
}
