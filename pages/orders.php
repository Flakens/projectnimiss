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
            $error = $orders->updateStatus((int) $orderId, $orderStatus, $userId);
        }
    }

    if ($error === null) {
        $panel = $isSeller ? '&panel=sales' : '';
        header('Location: orders.php?status=updated' . $panel);
        exit();
    }
}

$search = isset($_GET['search']) && is_string($_GET['search']) ? trim($_GET['search']) : '';
$statusFilter = isset($_GET['status_filter']) && is_string($_GET['status_filter'])
    && isset(Order::STATUS_LABELS[$_GET['status_filter']]) ? $_GET['status_filter'] : '';
$paymentFilter = isset($_GET['payment_filter']) && is_string($_GET['payment_filter'])
    && isset(Order::PAYMENT_METHOD_LABELS[$_GET['payment_filter']]) ? $_GET['payment_filter'] : '';
$filters = ['search' => $search, 'status' => $statusFilter, 'payment_method' => $paymentFilter];

if ($isAdmin) {
    $orderRows = $orders->fetchAll($filters);
    $pageHeading = 'All order history';
    $pageDescription = 'Review every order placed across the marketplace.';
} elseif ($role === 'seller') {
    $activePanel = ($_GET['panel'] ?? '') === 'purchases' ? 'purchases' : 'sales';
    $salesCount = $orders->countForSeller($userId);
    $purchaseCount = $orders->countForBuyer($userId);
    $orderRows = $activePanel === 'purchases'
        ? $orders->fetchForBuyer($userId, $filters)
        : $orders->fetchForSeller($userId, $filters);
    $pageHeading = $activePanel === 'purchases' ? 'My purchases' : 'Sales history';
    $pageDescription = $activePanel === 'purchases'
        ? 'View products you bought from the marketplace.'
        : 'Orders containing products from your store.';
} else {
    $orderRows = $orders->fetchForBuyer($userId, $filters);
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

// One query for the items of every order on the page.
$itemsByOrder = $orders->fetchItemsForOrders(array_column($orderRows, 'id'));
$statusTimes = $orders->fetchStatusTimes(array_column($orderRows, 'id'));
// Times come from MySQL as wall-clock strings; only reformat them, never convert.
$formatStepTime = static fn (string $time): string => date('M j, g:i A', strtotime($time));
$hasFilters = $search !== '' || $statusFilter !== '' || $paymentFilter !== '';

$pageTitle = 'Order history | The Local Foods';
include __DIR__ . '/../layout/header.php';
include __DIR__ . '/../layout/topbar.php';

$statusLabels = Order::STATUS_LABELS;
$paymentLabels = Order::PAYMENT_METHOD_LABELS;
?>

<main class="page-container orders-page">
    <a class="button button-outline mb-3" href="home.php"><span class="button-arrow button-arrow-back" aria-hidden="true">&larr;</span> Back to home</a>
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
                <span><?php echo $salesCount; ?></span>
            </a>
            <a
                class="order-history-tab <?php echo $activePanel === 'purchases' ? 'is-active' : ''; ?>"
                href="orders.php?panel=purchases"
                role="tab"
                aria-selected="<?php echo $activePanel === 'purchases' ? 'true' : 'false'; ?>">
                My purchases
                <span><?php echo $purchaseCount; ?></span>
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
        <div class="order-filter-select">
            <span class="order-filter-label">Status</span>
            <details class="order-filter-menu">
                <summary class="order-filter-trigger">
                    <span><?php echo escapeHtml($statusFilter === '' ? 'All statuses' : ($statusLabels[$statusFilter] ?? 'All statuses')); ?></span>
                    <span class="order-filter-chevron" aria-hidden="true"></span>
                </summary>
                <div class="order-filter-options">
                    <?php if ($paymentFilter !== '') { ?>
                        <input type="hidden" name="payment_filter" value="<?php echo escapeHtml($paymentFilter); ?>">
                    <?php } ?>
                    <button class="order-filter-option<?php echo $statusFilter === '' ? ' active' : ''; ?>"
                        type="submit" name="status_filter" value=""
                        <?php echo $statusFilter === '' ? 'aria-current="true"' : ''; ?>>All statuses</button>
                    <?php foreach ($statusLabels as $statusValue => $statusLabel) { ?>
                        <button class="order-filter-option<?php echo $statusFilter === $statusValue ? ' active' : ''; ?>"
                            type="submit" name="status_filter" value="<?php echo escapeHtml($statusValue); ?>"
                            <?php echo $statusFilter === $statusValue ? 'aria-current="true"' : ''; ?>>
                            <?php echo escapeHtml($statusLabel); ?>
                        </button>
                    <?php } ?>
                </div>
            </details>
        </div>
        <div class="order-filter-select">
            <span class="order-filter-label">Payment</span>
            <details class="order-filter-menu">
                <summary class="order-filter-trigger">
                    <span><?php echo escapeHtml($paymentFilter === '' ? 'All payments' : ($paymentLabels[$paymentFilter] ?? 'All payments')); ?></span>
                    <span class="order-filter-chevron" aria-hidden="true"></span>
                </summary>
                <div class="order-filter-options">
                    <?php if ($statusFilter !== '') { ?>
                        <input type="hidden" name="status_filter" value="<?php echo escapeHtml($statusFilter); ?>">
                    <?php } ?>
                    <button class="order-filter-option<?php echo $paymentFilter === '' ? ' active' : ''; ?>"
                        type="submit" name="payment_filter" value=""
                        <?php echo $paymentFilter === '' ? 'aria-current="true"' : ''; ?>>All payments</button>
                    <?php foreach ($paymentLabels as $paymentValue => $paymentLabel) { ?>
                        <button class="order-filter-option<?php echo $paymentFilter === $paymentValue ? ' active' : ''; ?>"
                            type="submit" name="payment_filter" value="<?php echo escapeHtml($paymentValue); ?>"
                            <?php echo $paymentFilter === $paymentValue ? 'aria-current="true"' : ''; ?>>
                            <?php echo escapeHtml($paymentLabel); ?>
                        </button>
                    <?php } ?>
                </div>
            </details>
        </div>
        <button class="button button-success" type="submit">Filter</button>
        <?php if ($hasFilters) { ?>
            <a class="button button-outline" href="orders.php<?php echo $isSeller ? '?panel=' . escapeHtml($activePanel) : ''; ?>">Clear</a>
        <?php } ?>
    </form>

    <div class="order-history-panel" data-order-history-panel>
    <?php if ($orderRows === [] && $hasFilters) { ?>
        <div class="card empty-shop">
            <h2>No matching orders</h2>
            <p class="text-muted">No orders match your search or filters. Try different terms or clear the filters.</p>
            <a class="button button-outline" href="orders.php<?php echo $isSeller ? '?panel=' . escapeHtml($activePanel) : ''; ?>">Clear filters</a>
        </div>
    <?php } elseif ($orderRows === []) { ?>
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
                $items = $itemsByOrder[(int) $order['id']] ?? [];
                $orderTimes = $statusTimes[(int) $order['id']] ?? [];
                $orderTimes['confirmed'] ??= $order['created_at'];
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
                            $timelineStatuses = Order::STATUS_FLOW;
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
                                    <?php if ($timelineIndex !== false && $index <= $timelineIndex && isset($orderTimes[$timelineStatus])) { ?>
                                        <time class="order-status-step-time" datetime="<?php echo escapeHtml($orderTimes[$timelineStatus]); ?>">
                                            <?php echo escapeHtml($formatStepTime($orderTimes[$timelineStatus])); ?>
                                        </time>
                                    <?php } ?>
                                </li>
                            <?php } ?>
                        </ol>
                    <?php } else { ?>
                        <p class="order-cancelled-note">
                            Cancelled<?php echo isset($orderTimes['cancelled'])
                                ? ' on ' . escapeHtml($formatStepTime($orderTimes['cancelled']))
                                : ''; ?>.
                            Any reserved stock was returned to the store.
                        </p>
                    <?php } ?>

                    <div class="order-history-body">
                        <div class="order-history-items">
                            <?php foreach ($items as $item) { ?>
                                <div class="order-history-item">
                                    <img
                                        src="<?php echo escapeHtml(productImageUrl($item['image_path'])); ?>"
                                        alt="<?php echo escapeHtml($item['product_name']); ?>">
                                    <div>
                                        <strong><?php echo escapeHtml($item['product_name']); ?></strong>
                                        <span>
                                            <?php echo escapeHtml(formatSaleQuantity((float) $item['quantity'], (string) $item['category'])); ?>
                                            × ₱<?php echo number_format((float) $item['unit_price'], 2); ?><?php echo productSaleUnit((string) $item['category']) === 'kg' ? '/kg' : ''; ?>
                                        </span>
                                    </div>
                                    <strong>₱<?php echo number_format((float) $item['unit_price'] * (float) $item['quantity'], 2); ?></strong>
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
                            <div class="order-history-total">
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
                                    <div class="payment-status-select-wrap">
                                        <select class="payment-status-select" id="paymentStatus-<?php echo (int) $order['id']; ?>" name="payment_status">
                                            <?php foreach (Order::PAYMENT_STATUSES as $paymentStatusValue) { ?>
                                                <option value="<?php echo escapeHtml($paymentStatusValue); ?>" <?php echo $paymentStatusValue === $order['payment_status'] ? 'selected' : ''; ?>>
                                                    <?php echo escapeHtml(ucfirst($paymentStatusValue)); ?>
                                                </option>
                                            <?php } ?>
                                        </select>
                                    </div>
                                    <button class="button button-outline button-small" type="submit" aria-label="Update payment status">Update</button>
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
                                            foreach ($statusLabels as $statusValue => $statusLabel) {
                                                $isDisabled = !Order::canChangeStatus($orderStatus, $statusValue);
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
                                    <button class="button button-outline button-small" type="submit" aria-label="Update order status">Update</button>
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
