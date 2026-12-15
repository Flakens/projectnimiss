<?php

require_once __DIR__ . '/../functions/auth.php';
require_once __DIR__ . '/../functions/helpers.php';
require_once __DIR__ . '/../functions/User.php';
requireAdmin();

$usersService = new User();
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrfToken();
    $userId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
    $role = is_string($_POST['role'] ?? null) ? $_POST['role'] : '';
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : 'role';

    if ($userId === false || $userId < 1) {
        $error = 'Invalid account.';
    } elseif ($action === 'block') {
        $error = $usersService->setActive((int) $userId, false, (int) $_SESSION['user_id']);
    } elseif ($action === 'unblock') {
        $error = $usersService->setActive((int) $userId, true, (int) $_SESSION['user_id']);
    } elseif ($action === 'delete') {
        $error = $usersService->deleteAccount((int) $userId, (int) $_SESSION['user_id']);
    } elseif ($action === 'role') {
        $error = $usersService->setRole(
            (int) $userId,
            $role,
            (int) $_SESSION['user_id']
        );
    } else {
        $error = 'Invalid account action.';
    }

    if ($error === null) {
        $status = $action === 'delete'
            ? 'account-deleted'
            : ($action === 'block'
                ? 'account-blocked'
                : ($action === 'unblock'
                    ? 'account-unblocked'
                    : 'role-updated'));
        header('Location: admin-users.php?status=' . $status);
        exit();
    }
}

$search = isset($_GET['search']) && is_string($_GET['search'])
    ? trim($_GET['search'])
    : '';
$registeredUsers = $usersService->fetchUsers($search);
$adminStats = [
    'users' => count($registeredUsers),
    'buyers' => 0,
    'sellers' => 0,
    'admins' => 0,
    'orders' => 0,
];
foreach ($registeredUsers as $adminUser) {
    $adminStats[$adminUser['role'] === 'customer' ? 'buyers' : ($adminUser['role'] === 'seller' ? 'sellers' : 'admins')]++;
    $adminStats['orders'] += (int) $adminUser['order_count'];
}
$pageTitle = 'Registered users | The Local Foods';
include __DIR__ . '/../layout/header.php';
include __DIR__ . '/../layout/topbar.php';
?>

<main class="page-container admin-users-page">
    <div class="page-heading">
        <div>
            <span class="admin-section-eyebrow">Administration</span>
            <h1>Registered users</h1>
            <p class="text-muted">Manage accounts, marketplace roles, and account access.</p>
        </div>
        <strong class="admin-user-count"><?php echo count($registeredUsers); ?> account<?php echo count($registeredUsers) === 1 ? '' : 's'; ?></strong>
    </div>

    <div class="dashboard-stat-grid admin-dashboard-stats">
        <article class="dashboard-stat card admin-stat-users"><div class="card-content"><span>Total users</span><strong><?php echo $adminStats['users']; ?></strong></div></article>
        <article class="dashboard-stat card admin-stat-buyers"><div class="card-content"><span>Buyers</span><strong><?php echo $adminStats['buyers']; ?></strong></div></article>
        <article class="dashboard-stat card admin-stat-sellers"><div class="card-content"><span>Sellers</span><strong><?php echo $adminStats['sellers']; ?></strong></div></article>
        <article class="dashboard-stat card admin-stat-admins"><div class="card-content"><span>Admins</span><strong><?php echo $adminStats['admins']; ?></strong></div></article>
        <article class="dashboard-stat card admin-stat-orders"><div class="card-content"><span>Orders</span><strong><?php echo $adminStats['orders']; ?></strong></div></article>
    </div>

    <?php if ($error !== null) { ?>
        <div class="notice notice-danger" role="alert"><?php echo escapeHtml($error); ?></div>
    <?php } elseif (($_GET['status'] ?? '') === 'role-updated') { ?>
        <div class="notice notice-success" role="status">Account role updated.</div>
    <?php } elseif (($_GET['status'] ?? '') === 'account-blocked') { ?>
        <div class="notice notice-success" role="status">Account blocked.</div>
    <?php } elseif (($_GET['status'] ?? '') === 'account-unblocked') { ?>
        <div class="notice notice-success" role="status">Account unblocked.</div>
    <?php } elseif (($_GET['status'] ?? '') === 'account-deleted') { ?>
        <div class="notice notice-success" role="status">Account deleted.</div>
    <?php } ?>

    <form class="admin-user-search" method="get" action="admin-users.php">
        <input
            class="form-input"
            type="search"
            name="search"
            autocomplete="off"
            spellcheck="false"
            value="<?php echo escapeHtml($search); ?>"
            placeholder="Search username or email"
            aria-label="Search registered users">
        <button class="button button-success" type="submit">Search</button>
        <?php if ($search !== '') { ?>
            <a class="button button-outline" href="admin-users.php">Clear</a>
        <?php } ?>
    </form>

    <?php if ($registeredUsers === []) { ?>
        <div class="card empty-shop">
            <h2>No registered users found</h2>
            <p class="text-muted">Try a different username or email address.</p>
        </div>
    <?php } else { ?>
        <div class="table-wrap card">
            <table class="product-table admin-user-table">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Email</th>
                        <th>Orders</th>
                        <th>Role</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($registeredUsers as $registeredUser) { ?>
                        <?php
                        $accountId = (int) $registeredUser['id'];
                        $isCurrentUser = $accountId === (int) $_SESSION['user_id'];
                        $isOwner = strcasecmp($registeredUser['username'], 'flakens') === 0;
                        $initial = strtoupper(substr((string) $registeredUser['username'], 0, 1));
                        ?>
                        <tr class="<?php echo (int) $registeredUser['is_active'] !== 1 ? 'admin-user-blocked-row' : ''; ?>">
                            <td>
                                <div class="admin-user-identity">
                                    <span class="admin-user-avatar" aria-hidden="true"><?php echo escapeHtml($initial); ?></span>
                                    <div>
                                        <strong><?php echo escapeHtml($registeredUser['username']); ?></strong>
                                        <?php if ((int) $registeredUser['is_active'] !== 1) { ?>
                                            <span class="account-blocked-label">Blocked</span>
                                        <?php } elseif ($isOwner) { ?>
                                            <span class="account-owner-label">Owner</span>
                                        <?php } elseif ($isCurrentUser) { ?>
                                            <span class="account-owner-label">You</span>
                                        <?php } ?>
                                    </div>
                                </div>
                            </td>
                            <td><?php echo escapeHtml($registeredUser['email']); ?></td>
                            <td><?php echo (int) $registeredUser['order_count']; ?></td>
                            <td>
                                <span class="user-role-badge user-role-<?php echo escapeHtml($registeredUser['role']); ?>">
                                    <?php echo escapeHtml($registeredUser['role'] === 'customer' ? 'Buyer' : ucfirst($registeredUser['role'])); ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($isCurrentUser || $isOwner) { ?>
                                    <span class="text-muted"><?php echo $isOwner ? 'Protected owner' : 'Current account'; ?></span>
                                <?php } else { ?>
                                    <div class="admin-account-actions">
                                        <form class="admin-role-form" method="post" action="admin-users.php">
                                            <input type="hidden" name="csrf_token" value="<?php echo escapeHtml(csrfToken()); ?>">
                                            <input type="hidden" name="user_id" value="<?php echo $accountId; ?>">
                                            <input type="hidden" name="action" value="role">
                                            <div class="payment-status-select-wrap role-select-wrap">
                                                <select
                                                    class="form-input payment-status-select role-select"
                                                    name="role"
                                                    data-role-original="<?php echo escapeHtml($registeredUser['role']); ?>"
                                                    aria-label="Role for <?php echo escapeHtml($registeredUser['username']); ?>">
                                                    <?php foreach (['customer', 'seller', 'admin'] as $role) { ?>
                                                        <option value="<?php echo $role; ?>" <?php echo $role === $registeredUser['role'] ? 'selected' : ''; ?>>
                                                            <?php echo $role === 'customer' ? 'Buyer' : ucfirst($role); ?>
                                                        </option>
                                                    <?php } ?>
                                                </select>
                                            </div>
                                            <button class="admin-role-submit" type="submit" data-role-submit disabled>
                                                <span>Apply</span>
                                                <span aria-hidden="true">&rarr;</span>
                                            </button>
                                        </form>
                                        <form method="post" action="admin-users.php">
                                            <input type="hidden" name="csrf_token" value="<?php echo escapeHtml(csrfToken()); ?>">
                                            <input type="hidden" name="user_id" value="<?php echo $accountId; ?>">
                                            <button
                                                class="admin-account-button <?php echo (int) $registeredUser['is_active'] === 1 ? 'admin-block-button' : 'admin-unblock-button'; ?>"
                                                type="submit"
                                                name="action"
                                                value="<?php echo (int) $registeredUser['is_active'] === 1 ? 'block' : 'unblock'; ?>">
                                                <?php echo (int) $registeredUser['is_active'] === 1 ? 'Block' : 'Unblock'; ?>
                                            </button>
                                        </form>
                                        <form method="post" action="admin-users.php" data-confirm-delete>
                                            <input type="hidden" name="csrf_token" value="<?php echo escapeHtml(csrfToken()); ?>">
                                            <input type="hidden" name="user_id" value="<?php echo $accountId; ?>">
                                            <button class="admin-account-button admin-delete-button" type="submit" name="action" value="delete">Delete</button>
                                        </form>
                                    </div>
                                <?php } ?>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    <?php } ?>
</main>

<?php include __DIR__ . '/../layout/footer.php'; ?>
