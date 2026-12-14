<?php

require_once __DIR__ . '/../db/connection.php';

class ProductReview
{
    private mysqli $connection;

    public function __construct()
    {
        $this->connection = getDatabaseConnection();
    }

    public function hasPurchased(int $userId, int $productId): bool
    {
        $stmt = $this->connection->prepare(
            'SELECT 1
             FROM orders o
             INNER JOIN order_items oi ON oi.order_id = o.id
             WHERE o.user_id = ? AND oi.product_id = ? AND o.order_status = \'delivered\'
             LIMIT 1'
        );
        $stmt->bind_param('ii', $userId, $productId);
        $stmt->execute();
        $purchased = $stmt->get_result()->num_rows > 0;
        $stmt->close();

        return $purchased;
    }

    public function hasReviewed(int $userId, int $productId): bool
    {
        $stmt = $this->connection->prepare(
            'SELECT 1 FROM product_reviews WHERE user_id = ? AND product_id = ? LIMIT 1'
        );
        $stmt->bind_param('ii', $userId, $productId);
        $stmt->execute();
        $reviewed = $stmt->get_result()->num_rows > 0;
        $stmt->close();

        return $reviewed;
    }

    public function fetchForProduct(int $productId): array
    {
        $stmt = $this->connection->prepare(
            'SELECT r.comment, r.created_at, u.username
             FROM product_reviews r
             INNER JOIN users u ON u.id = r.user_id
             WHERE r.product_id = ?
             ORDER BY r.created_at DESC, r.id DESC'
        );
        $stmt->bind_param('i', $productId);
        $stmt->execute();
        $reviews = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $reviews;
    }

    public function addVerifiedBuyerComment(int $userId, int $productId, string $comment): ?string
    {
        $comment = trim($comment);
        if ($comment === '' || mb_strlen($comment, 'UTF-8') > 2000) {
            return 'Write a comment of 1 to 2,000 characters.';
        }

        if (!$this->hasPurchased($userId, $productId)) {
            return 'Only verified buyers can comment on this product.';
        }

        try {
            $stmt = $this->connection->prepare(
                'INSERT INTO product_reviews (product_id, user_id, comment) VALUES (?, ?, ?)'
            );
            $stmt->bind_param('iis', $productId, $userId, $comment);
            $stmt->execute();
            $stmt->close();
        } catch (mysqli_sql_exception $exception) {
            if ((int) $exception->getCode() === 1062) {
                return 'You have already commented on this product.';
            }

            throw $exception;
        }

        return null;
    }
}
