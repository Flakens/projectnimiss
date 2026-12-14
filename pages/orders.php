<?php

require_once __DIR__ . '/../functions/auth.php';
require_once __DIR__ . '/../functions/helpers.php';
require_once __DIR__ . '/../functions/Order.php';
require_once __DIR__ . '/../functions/PurchaseNotification.php';
requireLogin();

$orders = new Order();
$error = null;
$role = currentUserRole();
$isAdmin = $role === 'admin';
$isSeller = $role === 'seller';
$canUpdateStatus = $isAdmin || $isSeller;
$userId = (int) $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrfToken();
    $orderId = filter_var($_POST['order_id'] ?? null, FILTER_VALIDATE_INT);
    $orderStatus = is_string($_POST['order_status'] ?? null) ? $_POST['order_status'] : '';
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
    $paymentStatus = is_string($_POST['payment_status'] ?? null) ? $_POST['payment_status'] : '';

    if ($action === 'cancel') {
        if ($isAdmin) {
            $error = 'Administrators cannot cancel orders through buyer cancellation.';
        } elseif ($orderId === false || $orderId < 1) {
            $error = 'Invalid order.';
        } else {
            $error = $orders->cancelForBuyer($userId, (int) $orderId);
        }
    } elseif ($action === 'payment') {
        if (!$isAdmin) {
            $error = 'Only administrators can update payment status.';
        } elseif ($orderId === false || $orderId < 1) {
            $error = 'Invalid order.';
        } else {
            $error = $orders->updatePaymentStatus((int) $orderId, $paymentStatus);
        }
    } else {
        if (!$canUpdateStatus) {
            $error = 'Only sellers and administrators can update order status.';
        } elseif ($orderId === false || $orderId < 1) {
            $error = 'Invalid order.';
        } elseif ($isSeller) {
            $error = $orders->updateStatusForSeller($userId, (int) $orderId, $orderStatus);
        } else {
            $error = $orders->updateStatus((int) $orderId, $orderStatus);
        }
    }

    if ($error === null) {
        $panel = $isSeller ? '&panel=sales' : '';
        header('Location: orders.php?status=updated' . $panel);
        exit();
    }
}

if ($isAdmin) {
    $orderRows = $orders->fetchAll();
    $pageHeading = 'All order history';
    $pageDescription = 'Review every order placed across the marketplace.';
} elseif ($role === 'seller') {
    $salesRows = $orders->fetchForSeller($userId);
    $purchaseRows = $orders->fetchForBuyer($userId);
    $activePanel = ($_GET['panel'] ?? '') === 'purchases' ? 'purchases' : 'sales';
    $orderRows = $activePanel === 'purchases' ? $purchaseRows : $salesRows;
    $pageHeading = $activePanel === 'purchases' ? 'My purchases' : 'Sales history';
    $pageDescription = $activePanel === 'purchases'
        ? 'View products you bought from the marketplace.'
        : 'Orders containing products from your store.';
} else {
    $orderRows = $orders->fetchForBuyer($userId);
    $pageHeading = 'My orders';
    $pageDescription = 'View your purchase and delivery history.';
}

if ($activePanel ?? null) {
    if ($activePanel === 'purchases') {
        $purchaseNotifications = new PurchaseNotification();
        $purchaseNotifications->dismissAll($userId);
    }
} elseif (!$isSeller) {
    $purchaseNotifications = new PurchaseNotification();
    $purchaseNotifications->dismissAll($userId);
}

$search = isset($_GET['search']) && is_string($_GET['search']) ? trim($_GET['search']) : '';
$statusFilter = isset($_GET['status_filter']) && is_string($_GET['status_filter']) ? $_GET['status_filter'] : '';
$paymentFilter = isset($_GET['payment_filter']) && is_string($_GET['payment_filter']) ? $_GET['payment_filter'] : '';

if ($search !== '' || $statusFilter !== '' || $paymentFilter !== '') {
    $orderRows = array_values(array_filter($orderRows, function (array $order) use ($search, $statusFilter, $paymentFilter): bool {
        if ($statusFilter !== '' && $order['order_status'] !== $statusFilter) {
            return false;
        }
        if ($paymentFilter !== '' && $order['payment_method'] !== $paymentFilter) {
            return false;
        }
        if ($search !== '') {
            $haystack = strtolower(
                (string) $order['id'] . ' ' .
                (string) $order['full_name'] . ' ' .
                (string) $order['email'] . ' ' .
                (string) $order['delivery_address']
            );
            if (strpos($haystack, strtolower($search)) === false) {
                return false;
            }
        }
        return true;
    }));
}

$pageTitle = 'Order history | The Local Foods';
include __DIR__ . '/../layout/header.php';
include __DIR__ . '/../layout/topbar.php';

$statusLabels = [
    'confirmed' => 'Confirmed',
    'preparing' => 'Preparing',
    'out_for_delivery' => 'Out for delivery',
    'delivered' => 'Delivered',
    'cancelled' => 'Cancelled',
];
$paymentLabels = [
    'cod' => 'Cash on delivery',
    'gcash' => 'GCash',
    'card' => 'Card',
];
?>

<main class="page-container orders-page">
    <a class="button button-outline mb-3" href="home.php">&larr; Back to home</a>
    <div class="page-heading">
        <div>
            <h1><?php echo escapeHtml($pageHeading); ?></h1>
            <p class="text-muted"><?php echo escapeHtml($pageDescription); ?></p>
        </div>
        <strong class="admin-user-count"><?php echo count($orderRows); ?> order<?php echo count($orderRows) === 1 ? '' : 's'; ?></strong>
    </div>

    <?php if ($error !== null) { ?>
        <div class="notice notice-danger" role="alert"><?php echo escapeHtml($error); ?></div>
    <?php } elseif (($_GET['status'] ?? '') === 'updated') { ?>
        <div class="notice notice-success" role="status">Order status updated.</div>
    <?php } ?>

    <?php if ($isSeller) { ?>
        <div class="order-history-tabs" data-active="<?php echo $activePanel; ?>" role="tablist" aria-label="Seller order history">
            <span class="order-history-tab-indicator" aria-hidden="true"></span>
            <a
                class="order-history-tab <?php echo $activePanel === 'sales' ? 'is-active' : ''; ?>"
                href="orders.php?panel=sales"
                role="tab"
                aria-selected="<?php echo $activePanel === 'sales' ? 'true' : 'false'; ?>">
                Sales
                <span><?php echo count($salesRows); ?></span>
            </a>
            <a
                class="order-history-tab <?php echo $activePanel === 'purchases' ? 'is-active' : ''; ?>"
                href="orders.php?panel=purchases"
                role="tab"
                aria-selected="<?php echo $activePanel === 'purchases' ? 'true' : 'false'; ?>">
                My purchases
                <span><?php echo count($purchaseRows); ?></span>
            </a>
        </div>
    <?php } ?>

    <form class="order-history-filter" method="get" action="orders.php">
        <?php if ($isSeller) { ?>
            <input type="hidden" name="panel" value="<?php echo escapeHtml($activePanel); ?>">
        <?php } ?>
        <input
            class="form-input"
            type="search"
            name="search"
            value="<?php echo escapeHtml($search); ?>"
            placeholder="Search order, name, email, or address"
            aria-label="Search orders">
        <select class="form-input" name="status_filter" aria-label="Filter by order status">
            <option value="">All statuses</option>
            <?php foreach ($statusLabels as $statusValue => $statusLabel) { ?>
                <option value="<?php echo escapeHtml($statusValue); ?>" <?php echo $statusFilter === $statusValue ? 'selected' : ''; ?>>
                    <?php echo escapeHtml($statusLabel); ?>
                </option>
            <?php } ?>
        </select>
        <select class="form-input" name="payment_filter" aria-label="Filter by payment method">
            <option value="">All payments</option>
            <?php foreach ($paymentLabels as $paymentValue => $paymentLabel) { ?>
                <option value="<?php echo escapeHtml($paymentValue); ?>" <?php echo $paymentFilter === $paymentValue ? 'selected' : ''; ?>>
                    <?php echo escapeHtml($paymentLabel); ?>
                </option>
            <?php } ?>
        </select>
        <button class="button button-success" type="submit">Filter</button>
        <?php if ($search !== '' || $statusFilter !== '' || $paymentFilter !== '') { ?>
            <a class="button button-outline" href="orders.php<?php echo $isSeller ? '?panel=' . escapeHtml($activePanel) : ''; ?>">Clear</a>
        <?php } ?>
    </form>

    <div class="order-history-panel" data-order-history-panel>
    <?php if ($orderRows === []) { ?>
        <div class="card empty-shop">
            <h2>No orders yet</h2>
            <p class="text-muted">
                <?php echo $isSeller && $activePanel === 'purchases'
                    ? 'Products you purchase will appear here.'
                    : ($role === 'customer'
                    ? 'Your completed purchases will appear here.'
                    : 'Marketplace orders containing your products will appear here.'); ?>
            </p>
            <a class="button button-success" href="shop.php">Browse shop</a>
        </div>
    <?php } else { ?>
        <div class="order-history-list">
            <?php foreach ($orderRows as $order) { ?>
                <?php
                $orderStatus = $order['order_status'];
                $items = $orders->fetchItems((int) $order['id']);
                ?>
                <article class="card order-history-card">
                    <div class="order-history-header">
                        <div>
                            <span class="order-history-number">Order #<?php echo (int) $order['id']; ?></span>
                            <time datetime="<?php echo escapeHtml($order['created_at']); ?>">
                                <?php echo escapeHtml(date('M j, Y · g:i A', strtotime($order['created_at']))); ?>
                            </time>
                        </div>
                        <span class="order-status-badge order-status-<?php echo escapeHtml(str_replace('_', '-', $orderStatus)); ?>">
                            <?php echo escapeHtml($statusLabels[$orderStatus] ?? ucfirst($orderStatus)); ?>
                        </span>
                    </div>
                    <?php if ($orderStatus !== 'cancelled') { ?>
                        <ol class="order-status-timeline" aria-label="Order progress">
                            <?php
                            $timelineStatuses = ['confirmed', 'preparing', 'out_for_delivery', 'delivered'];
                            $timelineIndex = array_search($orderStatus, $timelineStatuses, true);
                            foreach ($timelineStatuses as $index => $timelineStatus) {
                                $timelineClass = 'order-status-step';
                                if ($timelineIndex !== false && $index < $timelineIndex) {
                                    $timelineClass .= ' is-complete';
                                } elseif ($index === $timelineIndex) {
                                    $timelineClass .= ' is-current';
                                }
                                ?>
                                <li class="<?php echo $timelineClass; ?>">
                                    <span aria-hidden="true"></span>
                                    <?php echo escapeHtml($statusLabels[$timelineStatus]); ?>
                                </li>
                            <?php } ?>
                        </ol>
                    <?php } ?>

                    <div class="order-history-body">
                        <div class="order-history-items">
                            <?php foreach ($items as $item) { ?>
                                <div class="order-history-item">
                                    <img
                                        src="<?php echo escapeHtml($item['image_path'] ?: '../assets/img/produce-background.jpg'); ?>"
                                        alt="<?php echo escapeHtml($item['product_name']); ?>">
                                    <div>
                                        <strong><?php echo escapeHtml($item['product_name']); ?></strong>
                                        <span><?php echo (int) $item['quantity']; ?> × ₱<?php echo number_format((float) $item['unit_price'], 2); ?></span>
                                    </div>
                                    <strong>₱<?php echo number_format((float) $item['unit_price'] * (int) $item['quantity'], 2); ?></strong>
                                </div>
                            <?php } ?>
                        </div>

                        <aside class="order-history-details">
                            <div>
                                <span>Payment</span>
                                <strong><?php echo escapeHtml($paymentLabels[$order['payment_method']] ?? ucfirst($order['payment_method'])); ?></strong>
                            </div>
                            <div>
                                <span>Payment status</span>
                                <strong><?php echo escapeHtml(ucfirst($order['payment_status'])); ?></strong>
                            </div>
                            <div>
                                <span>Total</span>
                                <strong>₱<?php echo number_format((float) $order['total_amount'], 2); ?></strong>
                            </div>
                            <?php if (!$isAdmin && in_array($orderStatus, ['confirmed', 'pending'], true) && (!$isSeller || ($isSeller && ($activePanel ?? '') === 'purchases'))) { ?>
                                <form method="post" action="orders.php" data-confirm-cancel-order>
                                    <input type="hidden" name="csrf_token" value="<?php echo escapeHtml(csrfToken()); ?>">
                                    <input type="hidden" name="action" value="cancel">
                                    <input type="hidden" name="order_id" value="<?php echo (int) $order['id']; ?>">
                                    <button class="button button-danger button-small" type="submit">Cancel order</button>
                                </form>
                            <?php } ?>
                            <?php if ($isAdmin) { ?>
                                <form class="payment-status-form" method="post" action="orders.php">
                                    <input type="hidden" name="csrf_token" value="<?php echo escapeHtml(csrfToken()); ?>">
                                    <input type="hidden" name="action" value="payment">
                                    <input type="hidden" name="order_id" value="<?php echo (int) $order['id']; ?>">
                                    <label for="paymentStatus-<?php echo (int) $order['id']; ?>">Payment status</label>
                                    <select class="form-input" id="paymentStatus-<?php echo (int) $order['id']; ?>" name="payment_status">
                                        <?php foreach (['pending', 'paid', 'preview', 'refunded', 'cancelled'] as $paymentStatusValue) { ?>
                                            <option value="<?php echo escapeHtml($paymentStatusValue); ?>" <?php echo $paymentStatusValue === $order['payment_status'] ? 'selected' : ''; ?>>
                                                <?php echo escapeHtml(ucfirst($paymentStatusValue)); ?>
                                            </option>
                                        <?php } ?>
                                    </select>
                                    <button class="button button-outline button-small" type="submit">Update payment</button>
                                </form>
                            <?php } ?>
                            <?php if ($canUpdateStatus && !($isSeller && $activePanel === 'purchases')) { ?>
                                <form class="order-status-form" method="post" action="orders.php?panel=sales">
                                    <input type="hidden" name="csrf_token" value="<?php echo escapeHtml(csrfToken()); ?>">
                                    <input type="hidden" name="order_id" value="<?php echo (int) $order['id']; ?>">
                                    <label for="orderStatus-<?php echo (int) $order['id']; ?>">Order status</label>
                                    <div class="order-status-picker" data-order-status-picker>
                                        <input type="hidden" name="order_status" value="<?php echo escapeHtml($orderStatus); ?>">
                                        <button
                                            class="order-status-trigger"
                                            id="orderStatus-<?php echo (int) $order['id']; ?>"
                                            type="button"
                                            aria-haspopup="listbox"
                                            aria-expanded="false">
                                            <span class="order-status-trigger-dot order-status-<?php echo escapeHtml(str_replace('_', '-', $orderStatus)); ?>"></span>
                                            <span data-status-label><?php echo escapeHtml($statusLabels[$orderStatus] ?? ucfirst($orderStatus)); ?></span>
                                            <span class="order-status-chevron" aria-hidden="true"></span>
                                        </button>
                                        <div class="order-status-menu" role="listbox" hidden>
                                            <?php
                                            $progressIndex = [
                                                'confirmed' => 1,
                                                'preparing' => 2,
                                                'out_for_delivery' => 3,
                                                'delivered' => 4,
                                                'cancelled' => 5,
                                            ];
                                            $currentIndex = $progressIndex[$orderStatus] ?? 0;
                                            foreach ($statusLabels as $statusValue => $statusLabel) {
                                                $statusIndex = $progressIndex[$statusValue];
                                                $isDisabled = in_array($orderStatus, ['delivered', 'cancelled'], true)
                                                    || ($statusValue !== 'cancelled' && $statusIndex <= $currentIndex);
                                                ?>
                                                <button
                                                    class="order-status-option order-status-option-<?php echo escapeHtml(str_replace('_', '-', $statusValue)); ?><?php echo $statusValue === $orderStatus ? ' is-selected' : ''; ?>"
                                                    type="button"
                                                    role="option"
                                                    aria-selected="<?php echo $statusValue === $orderStatus ? 'true' : 'false'; ?>"
                                                    data-status-value="<?php echo escapeHtml($statusValue); ?>"
                                                    data-status-label="<?php echo escapeHtml($statusLabel); ?>"
                                                    <?php echo $isDisabled ? 'disabled' : ''; ?>>
                                                    <span class="order-status-trigger-dot order-status-<?php echo escapeHtml(str_replace('_', '-', $statusValue)); ?>"></span>
                                                    <span><?php echo escapeHtml($statusLabel); ?></span>
                                                    <span class="order-status-check" aria-hidden="true"></span>
                                                </button>
                                            <?php } ?>
                                        </div>
                                    </div>
                                    <button class="button button-outline button-small" type="submit">Update status</button>
                                </form>
                            <?php } ?>
                        </aside>
                    </div>
                </article>
            <?php } ?>
        </div>
    <?php } ?>
</div>
</main>

<?php include __DIR__ . '/../layout/footer.php'; ?>
