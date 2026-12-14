<?php

require_once __DIR__ . '/../db/connection.php';

class SellerApplication
{
    private mysqli $connection;

    public function __construct()
    {
        $this->connection = getDatabaseConnection();
    }

    public function latestForUser(int $userId): ?array
    {
        $stmt = $this->connection->prepare(
            'SELECT id, store_name, description, status, created_at
             FROM seller_applications
             WHERE user_id = ?
             ORDER BY id DESC
             LIMIT 1'
        );
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $application = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $application ?: null;
    }

    public function submit(int $userId, string $storeName, string $description): ?string
    {
        $storeName = trim($storeName);
        $description = trim($description);

        if ($storeName === '' || strlen($storeName) > 100) {
            return 'Store name must be between 1 and 100 characters.';
        }

        if ($description === '' || strlen($description) > 2000) {
            return 'Tell us about your store in 1 to 2000 characters.';
        }

        $this->connection->begin_transaction();
        try {
            $stmt = $this->connection->prepare(
                'SELECT role FROM users WHERE id = ? FOR UPDATE'
            );
            $stmt->bind_param('i', $userId);
            $stmt->execute();
            $stmt->bind_result($role);
            $userFound = $stmt->fetch();
            $stmt->close();

            if (!$userFound || $role !== 'customer') {
                $this->connection->rollback();
                return 'Only customer accounts can apply to become a seller.';
            }

            $stmt = $this->connection->prepare(
                "SELECT id FROM seller_applications
                 WHERE user_id = ? AND status = 'pending'
                 LIMIT 1"
            );
            $stmt->bind_param('i', $userId);
            $stmt->execute();
            $stmt->store_result();
            $hasPendingApplication = $stmt->num_rows > 0;
            $stmt->close();

            if ($hasPendingApplication) {
                $this->connection->rollback();
                return 'You already have a pending seller application.';
            }

            $stmt = $this->connection->prepare(
                "INSERT INTO seller_applications (user_id, store_name, description, status)
                 VALUES (?, ?, ?, 'pending')"
            );
            $stmt->bind_param('iss', $userId, $storeName, $description);
            $stmt->execute();
            $stmt->close();
            $this->connection->commit();
        } catch (mysqli_sql_exception $exception) {
            $this->connection->rollback();
            throw $exception;
        }

        return null;
    }

    public function fetchPending(): array
    {
        $result = $this->connection->query(
            "SELECT applications.id, applications.user_id, applications.store_name,
                    applications.description, applications.created_at,
                    users.username, users.email
             FROM seller_applications AS applications
             INNER JOIN users ON users.id = applications.user_id
             WHERE applications.status = 'pending'
             ORDER BY applications.created_at, applications.id"
        );

        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function review(int $applicationId, int $adminId, bool $approve): ?string
    {
        $this->connection->begin_transaction();
        try {
            $stmt = $this->connection->prepare(
                'SELECT user_id, status FROM seller_applications WHERE id = ? FOR UPDATE'
            );
            $stmt->bind_param('i', $applicationId);
            $stmt->execute();
            $stmt->bind_result($userId, $status);
            $applicationFound = $stmt->fetch();
            $stmt->close();

            if (!$applicationFound || $status !== 'pending') {
                $this->connection->rollback();
                return 'This seller application is no longer pending.';
            }

            if ($approve) {
                $stmt = $this->connection->prepare(
                    "UPDATE users SET role = 'seller' WHERE id = ? AND role = 'customer'"
                );
                $stmt->bind_param('i', $userId);
                $stmt->execute();
                $approvedUser = $stmt->affected_rows === 1;
                $stmt->close();

                if (!$approvedUser) {
                    $this->connection->rollback();
                    return 'The applicant account is no longer eligible for seller approval.';
                }
            }

            $newStatus = $approve ? 'approved' : 'rejected';
            $stmt = $this->connection->prepare(
                'UPDATE seller_applications
                 SET status = ?, reviewed_by = ?, reviewed_at = CURRENT_TIMESTAMP
                 WHERE id = ? AND status = \'pending\''
            );
            $stmt->bind_param('sii', $newStatus, $adminId, $applicationId);
            $stmt->execute();
            $reviewed = $stmt->affected_rows === 1;
            $stmt->close();

            if (!$reviewed) {
                $this->connection->rollback();
                return 'This seller application could not be updated.';
            }

            $this->connection->commit();
        } catch (mysqli_sql_exception $exception) {
            $this->connection->rollback();
            throw $exception;
        }

        return null;
    }
}
