<?php

require_once __DIR__ . '/../db/connection.php';
require_once __DIR__ . '/auth.php';

class User
{
    private mysqli $connection;

    public function __construct()
    {
        $this->connection = getDatabaseConnection();
    }

    public function register(string $username, string $email, string $password): ?string
    {
        $username = trim($username);
        $email = trim($email);

        if ($username === '' || strlen($username) > 50) {
            return 'Username must be between 1 and 50 characters.';
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
            return 'Please enter a valid email address.';
        }

        if (strlen($password) < 8) {
            return 'Password must be at least 8 characters.';
        }

        $passwordHash = password_hash($password, PASSWORD_ARGON2ID);

        try {
            $stmt = $this->connection->prepare(
                'INSERT INTO users (username, email, password) VALUES (?, ?, ?)'
            );
            $stmt->bind_param('sss', $username, $email, $passwordHash);
            $stmt->execute();
            $stmt->close();
        } catch (mysqli_sql_exception $exception) {
            if ((int) $exception->getCode() === 1062) {
                return 'That username or email is already registered.';
            }

            throw $exception;
        }

        return null;
    }

    public function login(string $usernameOrEmail, string $password): ?string
    {
        $stmt = $this->connection->prepare(
            'SELECT id, username, password, is_active FROM users WHERE username = ? OR email = ? LIMIT 1'
        );
        $stmt->bind_param('ss', $usernameOrEmail, $usernameOrEmail);
        $stmt->execute();
        $stmt->bind_result($userId, $username, $passwordHash, $isActive);
        $accountFound = $stmt->fetch();
        $stmt->close();

        if (!$accountFound || !password_verify($password, $passwordHash)) {
            return 'Invalid username/email or password.';
        }
        if ((int) $isActive !== 1) {
            return 'Your account has been blocked.';
        }

        if (password_needs_rehash($passwordHash, PASSWORD_ARGON2ID)) {
            $newPasswordHash = password_hash($password, PASSWORD_ARGON2ID);
            $stmt = $this->connection->prepare(
                'UPDATE users SET password = ? WHERE id = ?'
            );
            $stmt->bind_param('si', $newPasswordHash, $userId);
            $stmt->execute();
            $stmt->close();
        }

        startAppSession();
        session_regenerate_id(true);
        $_SESSION['user_id'] = $userId;
        $_SESSION['username'] = $username;

        return null;
    }

    public function fetchUsers(string $search = ''): array
    {
        $search = trim($search);
        $sql =
            'SELECT u.id, u.username, u.email, u.role, u.is_active,
                    COUNT(o.id) AS order_count
             FROM users u
             LEFT JOIN orders o ON o.user_id = u.id';

        if ($search !== '') {
            $sql .= ' WHERE u.username LIKE ? OR u.email LIKE ?';
        }

        $sql .= ' GROUP BY u.id, u.username, u.email, u.role, u.is_active
                  ORDER BY u.id ASC';

        $stmt = $this->connection->prepare($sql);
        if ($search !== '') {
            $likeSearch = '%' . $search . '%';
            $stmt->bind_param('ss', $likeSearch, $likeSearch);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        $users = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $users;
    }

    public function setRole(int $userId, string $role, int $currentUserId): ?string
    {
        if ($userId === $currentUserId) {
            return 'You cannot change your own role.';
        }
        if (!in_array($role, ['customer', 'seller', 'admin'], true)) {
            return 'Invalid account role.';
        }

        $stmt = $this->connection->prepare(
            'SELECT username FROM users WHERE id = ?'
        );
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $stmt->bind_result($username);
        $userFound = $stmt->fetch();
        $stmt->close();

        if (!$userFound) {
            return 'That account could not be found.';
        }
        if (strcasecmp($username, 'flakens') === 0) {
            return 'The site owner role cannot be changed.';
        }

        $stmt = $this->connection->prepare(
            'UPDATE users SET role = ? WHERE id = ?'
        );
        $stmt->bind_param('si', $role, $userId);
        $stmt->execute();
        $changed = $stmt->affected_rows > 0;
        $stmt->close();

        return $changed ? null : 'The account role was not changed.';
    }

    public function setActive(int $userId, bool $isActive, int $currentUserId): ?string
    {
        if ($userId === $currentUserId) {
            return 'You cannot block or unblock your own account.';
        }

        $stmt = $this->connection->prepare(
            'SELECT username FROM users WHERE id = ?'
        );
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $stmt->bind_result($username);
        $userFound = $stmt->fetch();
        $stmt->close();

        if (!$userFound) {
            return 'That account could not be found.';
        }
        if (strcasecmp($username, 'flakens') === 0) {
            return 'The site owner account is protected.';
        }

        $activeValue = $isActive ? 1 : 0;
        $stmt = $this->connection->prepare(
            'UPDATE users SET is_active = ? WHERE id = ?'
        );
        $stmt->bind_param('ii', $activeValue, $userId);
        $stmt->execute();
        $stmt->close();

        return null;
    }

    public function deleteAccount(int $userId, int $currentUserId): ?string
    {
        if ($userId === $currentUserId) {
            return 'You cannot delete your own account.';
        }

        $stmt = $this->connection->prepare(
            'SELECT username FROM users WHERE id = ?'
        );
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $stmt->bind_result($username);
        $userFound = $stmt->fetch();
        $stmt->close();

        if (!$userFound) {
            return 'That account could not be found.';
        }
        if (strcasecmp($username, 'flakens') === 0) {
            return 'The site owner account is protected.';
        }

        $stmt = $this->connection->prepare('DELETE FROM users WHERE id = ?');
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $deleted = $stmt->affected_rows > 0;
        $stmt->close();

        return $deleted ? null : 'That account could not be deleted.';
    }

    public function fetchProfile(int $userId): ?array
    {
        $stmt = $this->connection->prepare(
            'SELECT id, username, full_name, email, phone, delivery_address, role FROM users WHERE id = ?'
        );
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $profile = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $profile ?: null;
    }

    public function updateProfile(
        int $userId,
        string $username,
        string $email,
        string $fullName = '',
        string $phone = '',
        string $deliveryAddress = ''
    ): ?string
    {
        $username = trim($username);
        $email = trim($email);
        $fullName = trim($fullName);
        $phone = trim($phone);
        $deliveryAddress = trim($deliveryAddress);
        if ($username === '' || strlen($username) > 50) {
            return 'Username must be between 1 and 50 characters.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
            return 'Please enter a valid email address.';
        }
        if (strlen($fullName) > 150) {
            return 'Full name must be no longer than 150 characters.';
        }
        if (strlen($phone) > 30) {
            return 'Phone number must be no longer than 30 characters.';
        }
        if (strlen($deliveryAddress) > 2000) {
            return 'Delivery address must be no longer than 2,000 characters.';
        }

        try {
            $stmt = $this->connection->prepare(
                'UPDATE users
                 SET username = ?, email = ?, full_name = ?, phone = ?, delivery_address = ?
                 WHERE id = ?'
            );
            $stmt->bind_param(
                'sssssi',
                $username,
                $email,
                $fullName,
                $phone,
                $deliveryAddress,
                $userId
            );
            $stmt->execute();
            $stmt->close();
        } catch (mysqli_sql_exception $exception) {
            if ((int) $exception->getCode() === 1062) {
                return 'That username or email is already in use.';
            }
            throw $exception;
        }

        $_SESSION['username'] = $username;
        return null;
    }

    public function changePassword(int $userId, string $currentPassword, string $newPassword): ?string
    {
        if ($newPassword === '') {
            return 'Enter a new password.';
        }
        if (strlen($newPassword) < 8) {
            return 'New password must be at least 8 characters.';
        }

        $stmt = $this->connection->prepare(
            'SELECT password FROM users WHERE id = ?'
        );
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $stmt->bind_result($passwordHash);
        $found = $stmt->fetch();
        $stmt->close();

        if (!$found || !password_verify($currentPassword, $passwordHash)) {
            return 'The current password is incorrect.';
        }

        $newHash = password_hash($newPassword, PASSWORD_ARGON2ID);
        $stmt = $this->connection->prepare(
            'UPDATE users SET password = ? WHERE id = ?'
        );
        $stmt->bind_param('si', $newHash, $userId);
        $stmt->execute();
        $stmt->close();

        return null;
    }

    public function logout(): void
    {
        startAppSession();
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $cookie = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $cookie['path'],
                $cookie['domain'],
                $cookie['secure'],
                $cookie['httponly']
            );
        }

        session_destroy();
    }
}
