<?php

require_once __DIR__ . '/../functions/auth.php';
require_once __DIR__ . '/../functions/cart.php';
require_once __DIR__ . '/../functions/SellerNotification.php';
require_once __DIR__ . '/../functions/PurchaseNotification.php';
require_once __DIR__ . '/../functions/Order.php';
$loggedIn = isLoggedIn();
$cartCount = cartItemCount();
$userRole = $loggedIn ? currentUserRole() : null;
$currentUsername = $loggedIn ? currentUsername() : null;
$canManageProducts = in_array($userRole, ['seller', 'admin'], true);
$isAdmin = $userRole === 'admin';
$isOwner = $currentUsername !== null && strcasecmp($currentUsername, 'flakens') === 0;
$sellerNotificationCount = 0;
$sellerNotifications = [];
$purchaseNotificationCount = 0;
$purchaseNotifications = [];
if ($canManageProducts) {
    $sellerNotificationService = new SellerNotification();
    $sellerNotificationCount = $sellerNotificationService->unreadCount((int) $_SESSION['user_id']);
    $sellerNotifications = $isAdmin ? [] : $sellerNotificationService->fetchUnreadForSeller((int) $_SESSION['user_id']);
}
if ($loggedIn) {
    $purchaseNotificationService = new PurchaseNotification();
    $purchaseNotificationCount = $purchaseNotificationService->unreadCount((int) $_SESSION['user_id']);
    $purchaseNotifications = $purchaseNotificationService->fetchUnread((int) $_SESSION['user_id']);
}
?>
<nav class="topbar">
    <div class="topbar-inner">
        <div class="topbar-start">
            <?php if ($loggedIn) { ?>
                <div class="app-nav">
                    <button
                        id="appNavigationToggle"
                        class="nav-toggle"
                        type="button"
                        aria-expanded="false"
                        aria-controls="appSidebar"
                        aria-label="Open navigation menu">
                        <span></span><span></span><span></span>
                    </button>
                    <?php include __DIR__ . '/sidebar.php'; ?>
                </div>
            <?php } ?>
            <a class="brand"
                href="<?php echo $loggedIn ? 'home.php' : 'index.php'; ?>" aria-label="The Local Foods home">
                    <img class="topbar-logo" src="../assets/img/Logo.jpg?v=3" alt="The Local Foods logo" width="44" height="44">
                    <span class="brand-name">The Local Foods</span>
            </a>
        </div>
        <div class="topbar-actions">
            <?php if ($loggedIn) { ?>
                <div class="topbar-identity">
                    <?php if ($currentUsername !== null) { ?>
                        <span class="topbar-username"><?php echo escapeHtml($currentUsername); ?></span>
                    <?php } ?>
                    <?php if ($isOwner) { ?>
                        <span class="account-role-badge account-role-owner" aria-label="Site owner and administrator">
                            <span>Owner</span><span class="account-role-admin-label"> &middot; Admin</span>
                        </span>
                    <?php } elseif ($isAdmin) { ?>
                        <span class="account-role-badge account-role-admin">Admin</span>
                    <?php } ?>
                </div>
                <?php if (!$isAdmin && $sellerNotifications !== []) { ?>
                    <div class="notification-menu">
                        <button class="notification-trigger" type="button" aria-expanded="false" aria-controls="sellerNotificationMenu">
                            <span aria-hidden="true">&#9825;</span>
                            <span class="notification-count"><?php echo $sellerNotificationCount > 99 ? '99+' : $sellerNotificationCount; ?></span>
                            <span class="sr-only">Seller notifications</span>
                        </button>
                        <div class="notification-dropdown" id="sellerNotificationMenu" hidden>
                            <div class="notification-dropdown-header">
                                <strong>Notifications</strong>
                                <a href="products.php">View all</a>
                            </div>
                            <div class="notification-dropdown-list">
                                <?php foreach (array_slice($sellerNotifications, 0, 5) as $sellerNotification) { ?>
                                    <a class="notification-dropdown-item" href="products.php">
                                        <strong>
                                            <?php echo $sellerNotification['notification_type'] === 'sold_out'
                                                ? 'Sold out: '
                                                : rtrim(rtrim(number_format((float) $sellerNotification['quantity'], 3, '.', ''), '0'), '.') . ' sold: '; ?>
                                            <?php echo escapeHtml($sellerNotification['product_name']); ?>
                                        </strong>
                                        <small><?php echo escapeHtml($sellerNotification['created_at']); ?></small>
                                    </a>
                                <?php } ?>
                            </div>
                        </div>
                    </div>
                <?php } ?>
                <?php if ($purchaseNotifications !== []) { ?>
                    <div class="notification-menu purchase-notification-menu">
                        <button class="notification-trigger" type="button" aria-expanded="false" aria-controls="purchaseNotificationMenu">
                            <span aria-hidden="true">&#9734;</span>
                            <span class="notification-count"><?php echo $purchaseNotificationCount > 99 ? '99+' : $purchaseNotificationCount; ?></span>
                            <span class="sr-only">Order notifications</span>
                        </button>
                        <div class="notification-dropdown" id="purchaseNotificationMenu" hidden>
                            <div class="notification-dropdown-header">
                                <strong>Order updates</strong>
                                <a href="orders.php?panel=purchases">View orders</a>
                            </div>
                            <div class="notification-dropdown-list">
                                <?php foreach (array_slice($purchaseNotifications, 0, 5) as $purchaseNotification) { ?>
                                    <a class="notification-dropdown-item" href="orders.php?panel=purchases">
                                        <strong>Order #<?php echo (int) $purchaseNotification['order_id']; ?>: <?php echo escapeHtml(Order::statusLabel((string) $purchaseNotification['order_status'])); ?></strong>
                                        <small><?php echo escapeHtml($purchaseNotification['created_at']); ?></small>
                                    </a>
                                <?php } ?>
                            </div>
                        </div>
                    </div>
                <?php } ?>
                <a class="button button-cart<?php echo $cartCount > 0 ? ' has-items' : ''; ?>" href="cart.php" aria-label="Shopping cart, <?php echo $cartCount; ?> items">
                    <svg class="button-cart-icon" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false">
                        <path d="M3 4h2.2l2.1 10.2a1.5 1.5 0 0 0 1.5 1.2h8.4a1.5 1.5 0 0 0 1.5-1.1L20.5 8H6.1" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>
                        <circle cx="9.5" cy="19.5" r="1.4" fill="currentColor"/>
                        <circle cx="17" cy="19.5" r="1.4" fill="currentColor"/>
                    </svg>
                    <span class="button-cart-label">Cart</span>
                    <span class="cart-count" aria-hidden="true"><?php echo $cartCount > 99 ? '99+' : $cartCount; ?></span>
                </a>
            <?php } ?>
            <?php if ($loggedIn) { ?>
                <form action="logout.php" method="post">
                    <input type="hidden" name="csrf_token" value="<?php echo escapeHtml(csrfToken()); ?>">
                    <button class="button button-logout" type="submit" aria-label="Log out">
                        <svg aria-hidden="true" focusable="false" width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9 3H4v10h5" />
                            <path d="M7 8h6m-3-3 3 3-3 3" />
                        </svg>
                        <span>Log out</span>
                    </button>
                </form>
            <?php } else { ?>
                <a class="button button-outline" href="login.php">Login</a>
                <a class="button button-success" href="register.php">Register</a>
            <?php } ?>
        </div>
    </div>
</nav>
