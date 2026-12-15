<?php

require_once __DIR__ . '/../functions/helpers.php';
require_once __DIR__ . '/../functions/auth.php';
require_once __DIR__ . '/../functions/Product.php';
require_once __DIR__ . '/../functions/Order.php';
require_once __DIR__ . '/../functions/cart.php';
require_once __DIR__ . '/../functions/User.php';

if (!isLoggedIn()) {
    header('Location: login.php?' . http_build_query(['return_to' => 'cart.php']));
    exit();
}

$products = new Product();
$orders = new Order();
$users = new User();
$profile = $users->fetchProfile((int) $_SESSION['user_id']);
$profileComplete = $profile !== null
    && trim((string) ($profile['full_name'] ?? '')) !== ''
    && trim((string) ($profile['email'] ?? '')) !== ''
    && trim((string) ($profile['phone'] ?? '')) !== ''
    && trim((string) ($profile['delivery_address'] ?? '')) !== '';
$error = null;
$checkoutMode = ($_GET['checkout'] ?? '') === '1';
$checkoutName = '';
$checkoutEmail = '';
$checkoutAddress = '';
$ifProfileRequired = $checkoutMode && !$profileComplete;
if ($ifProfileRequired) {
    header('Location: cart.php?profile_required=1');
    exit();
}
if ($profileComplete) {
    $checkoutName = (string) ($profile['full_name'] ?? '');
    $checkoutEmail = (string) ($profile['email'] ?? '');
    $checkoutAddress = (string) ($profile['delivery_address'] ?? '');
}
$orderNumber = filter_var($_GET['order'] ?? null, FILTER_VALIDATE_INT);
$orderConfirmed = $orderNumber !== false
    && $orderNumber !== null
    && $orderNumber > 0
    && (int) ($_SESSION['last_order_id'] ?? 0) === $orderNumber;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrfToken();
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    $cart = getCart();

    if ($action === 'update' && $id !== false && $id > 0) {
        $quantity = is_string($_POST['quantity'] ?? null) && is_numeric($_POST['quantity'])
            ? (float) $_POST['quantity']
            : 0.0;
        $product = $products->fetchById((int) $id);
        $minimumQuantity = productSaleUnit((string) ($product['category'] ?? '')) === 'kg' ? 0.25 : 1.0;
        if ($quantity < $minimumQuantity || $product === null || (float) $product['quantity'] < $minimumQuantity) {
            $error = 'This product is no longer available. Remove it from your cart.';
        } elseif ($minimumQuantity === 0.25 && abs(($quantity * 4) - round($quantity * 4)) > 0.0001) {
            $error = 'Weight must be in 0.25 kg increments.';
        } elseif ($quantity > (float) $product['quantity']) {
            $error = 'Only ' . rtrim(rtrim(number_format((float) $product['quantity'], 3, '.', ''), '0'), '.') . ($minimumQuantity === 0.25 ? ' kg' : '') . ' left in stock.';
        } else {
            $cart[(int) $id] = $quantity;
            $_SESSION['cart'] = $cart;
        }
    } elseif ($action === 'remove' && $id !== false && $id > 0) {
        unset($cart[(int) $id]);
        $_SESSION['cart'] = $cart;
    } elseif ($action === 'clear') {
        $_SESSION['cart'] = [];
    } elseif ($action === 'checkout' && $cart !== []) {
        if (!$profileComplete) {
            header('Location: cart.php?profile_required=1');
            exit();
        }

        $selectedIds = array_key_exists('selected_items', $_POST)
            ? ($_POST['selected_items'] ?? [])
            : array_keys($cart);
        $checkoutItems = [];
        if (is_array($selectedIds)) {
            foreach ($selectedIds as $selectedId) {
                $selectedId = filter_var($selectedId, FILTER_VALIDATE_INT);
                if ($selectedId !== false && isset($cart[(int) $selectedId])) {
                    $checkoutItems[(int) $selectedId] = $cart[(int) $selectedId];
                }
            }
        }
        if ($checkoutItems === []) {
            $error = 'Select at least one product before checking out.';
        } else {
            $cart = $checkoutItems;
            foreach ($cart as $cartId => $cartQuantity) {
                $product = $products->fetchById((int) $cartId);
                if ($product === null || (float) $product['quantity'] < (float) $cartQuantity) {
                    $error = 'Stock changed for one or more items. Review your cart before checking out.';
                    break;
                }
            }
            if ($error === null) {
                $_SESSION['checkout_items'] = $cart;
                $_SESSION['checkout_source'] = 'cart';
                header('Location: cart.php?checkout=1');
                exit();
            }
        }
    } elseif ($action === 'place_order') {
        $checkoutName = is_string($_POST['name'] ?? null) ? $_POST['name'] : '';
        $checkoutEmail = is_string($_POST['email'] ?? null) ? $_POST['email'] : '';
        $checkoutAddress = is_string($_POST['address'] ?? null) ? $_POST['address'] : '';
        $paymentMethod = is_string($_POST['payment_method'] ?? null) ? $_POST['payment_method'] : 'cod';
        if (!$profileComplete) {
            header('Location: cart.php?profile_required=1');
            exit();
        }
        $checkoutItems = $_SESSION['checkout_items'] ?? [];
        if (!is_array($checkoutItems)) {
            $checkoutItems = [];
        }

        $result = $orders->place(
            (int) $_SESSION['user_id'],
            $checkoutName,
            $checkoutEmail,
            $checkoutAddress,
            $checkoutItems,
            $paymentMethod
        );
        if (is_string($result)) {
            $error = $result;
        } else {
            if (($_SESSION['checkout_source'] ?? '') === 'cart') {
                $_SESSION['cart'] = [];
            }
            unset($_SESSION['checkout_items'], $_SESSION['checkout_source']);
            $_SESSION['last_order_id'] = $result['order_id'];
            header('Location: cart.php?order=' . $result['order_id']);
            exit();
        }
    } else {
        $error = 'Your cart action could not be completed.';
    }

    if ($error === null) {
        header('Location: cart.php');
        exit();
    }
}

$items = [];
$itemIds = $checkoutMode
    ? (is_array($_SESSION['checkout_items'] ?? null) ? $_SESSION['checkout_items'] : [])
    : getCart();
$total = 0.0;
$hasStockIssues = false;
foreach ($itemIds as $id => $quantity) {
    $product = $products->fetchById((int) $id);
    if ($product === null) {
        $product = [
            'id' => (int) $id,
            'product' => 'Product no longer available',
            'category' => '',
            'price' => 0,
            'quantity' => 0,
            'image_path' => null,
            'missing' => true,
        ];
    } else {
        $product['missing'] = false;
        $total += (float) $product['price'] * (float) $quantity;
    }

    $product['cart_quantity'] = (float) $quantity;
    $product['stock_issue'] = $product['missing']
        || (float) $product['quantity'] < (float) $quantity;
    if ($product['stock_issue']) {
        $hasStockIssues = true;
    }
    $items[] = $product;
}

$pageTitle = $checkoutMode ? 'Checkout | The Local Foods' : 'Your cart | The Local Foods';
include __DIR__ . '/../layout/header.php';
include __DIR__ . '/../layout/topbar.php';
?>

<main class="page-container cart-page">
    <a class="button button-outline mb-3" href="shop.php"><span class="button-arrow button-arrow-back" aria-hidden="true">&larr;</span> Continue shopping</a>
    <h1><?php echo $checkoutMode ? 'Checkout' : 'Your cart'; ?></h1>

    <?php if ($orderConfirmed) { ?>
        <div class="notice notice-success" role="status">
            Order #<?php echo (int) $orderNumber; ?> confirmed. No payment was taken.
        </div>
    <?php } ?>

    <?php if ($error !== null) { ?>
        <div class="notice notice-danger" role="alert"><?php echo escapeHtml($error); ?></div>
    <?php } ?>

    <?php if ($checkoutMode && $hasStockIssues) { ?>
        <div class="notice notice-danger" role="alert">
            Stock changed for one or more items. Return to your cart to remove sold-out items or adjust quantities.
        </div>
    <?php } ?>

    <?php if ($items === []) { ?>
        <div class="card empty-shop">
            <h2><?php echo $checkoutMode ? 'No items to order' : 'Your cart is empty'; ?></h2>
            <p class="text-muted">Find something fresh in the shop to get started.</p>
            <a class="button button-success" href="shop.php">Browse products</a>
        </div>
    <?php } elseif ($checkoutMode) { ?>
        <div class="checkout-layout">
            <?php if (!$hasStockIssues) { ?>
                <section class="checkout-form card">
                    <div class="card-content">
                        <div class="checkout-section-heading">
                            <h2>Delivery details</h2>
                            <a class="checkout-edit-profile" href="profile.php?return_to=cart.php">Edit profile</a>
                        </div>
                        <form method="post" action="cart.php?checkout=1">
                            <input type="hidden" name="csrf_token" value="<?php echo escapeHtml(csrfToken()); ?>">
                            <input type="hidden" name="action" value="place_order">
                            <input type="hidden" name="name" value="<?php echo escapeHtml($checkoutName); ?>">
                            <input type="hidden" name="email" value="<?php echo escapeHtml($checkoutEmail); ?>">
                            <input type="hidden" name="address" value="<?php echo escapeHtml($checkoutAddress); ?>">
                            <div class="checkout-delivery-summary">
                                <div>
                                    <span>Full name</span>
                                    <strong><?php echo escapeHtml($checkoutName); ?></strong>
                                </div>
                                <div>
                                    <span>Email</span>
                                    <strong><?php echo escapeHtml($checkoutEmail); ?></strong>
                                </div>
                                <div>
                                    <span>Delivery address</span>
                                    <strong><?php echo escapeHtml($checkoutAddress); ?></strong>
                                </div>
                            </div>
                            <fieldset class="payment-methods">
                                <legend>Payment method</legend>
                                <label class="payment-method-option">
                                    <input type="radio" name="payment_method" value="cod" checked>
                                    <span class="payment-method-icon">COD</span>
                                    <span>
                                        <strong>Cash on delivery</strong>
                                        <small>Pay when your order arrives</small>
                                    </span>
                                </label>
                                <label class="payment-method-option">
                                    <input type="radio" name="payment_method" value="gcash">
                                    <span class="payment-method-icon payment-gcash">G</span>
                                    <span>
                                        <strong>GCash</strong>
                                        <small>Payment preview - no live payment</small>
                                    </span>
                                </label>
                                <label class="payment-method-option">
                                    <input type="radio" name="payment_method" value="card">
                                    <span class="payment-method-icon payment-card">Card</span>
                                    <span>
                                        <strong>Debit or credit card</strong>
                                        <small>Payment preview - no live payment</small>
                                    </span>
                                </label>
                            </fieldset>
                            <button class="button button-success" type="submit">Place order</button>
                            <p class="form-text" id="paymentPreviewText">Cash on delivery is available for this checkout. GCash and card are payment-selection previews only and are not processed.</p>
                        </form>
                    </div>
                </section>
            <?php } else { ?>
                <section class="card checkout-stock-warning">
                    <div class="card-content">
                        <h2>Update your cart</h2>
                        <p class="text-muted">Remove sold-out items or lower quantities before placing the order.</p>
                        <a class="button button-outline" href="cart.php">Return to cart</a>
                    </div>
                </section>
            <?php } ?>
            <section class="card order-summary">
                <div class="card-content">
                    <h2>Order summary</h2>
                    <?php foreach ($items as $item) { ?>
                        <div class="summary-row">
                            <div class="summary-product">
                                <img
                                    class="summary-product-image"
                                    src="<?php echo escapeHtml(productImageUrl($item['image_path'])); ?>"
                                    alt="<?php echo escapeHtml($item['product']); ?>">
                                <div class="summary-product-info">
                                    <strong><?php echo escapeHtml($item['product']); ?></strong>
                                    <span>
                                        ₱<?php echo number_format((float) $item['price'], 2); ?>
                                        × <?php echo escapeHtml(formatSaleQuantity((float) $item['cart_quantity'], (string) $item['category'])); ?>
                                    </span>
                                </div>
                            </div>
                            <span class="summary-line-total">
                                <?php if ($item['stock_issue']) { ?>
                                    <small class="stock-sold-out"><?php echo $item['quantity'] > 0 ? 'Only ' . (int) $item['quantity'] . ' left' : 'Sold out'; ?></small>
                                <?php } ?>
                                <?php echo $item['stock_issue']
                                    ? ($item['quantity'] > 0 ? 'Update quantity' : 'Unavailable')
                                    : '₱' . number_format((float) $item['price'] * (float) $item['cart_quantity'], 2); ?>
                            </span>
                        </div>
                    <?php } ?>
                    <?php if (!$hasStockIssues) { ?>
                        <div class="summary-total"><span>Total</span><strong>₱<?php echo number_format($total, 2); ?></strong></div>
                    <?php } else { ?>
                        <p class="stock-sold-out">Adjust stock issues to calculate the total.</p>
                    <?php } ?>
                </div>
            </section>
        </div>
    <?php } else { ?>
        <div class="cart-items">
            <?php foreach ($items as $item) { ?>
                <article class="cart-item card">
                    <?php if (!$item['missing']) { ?>
                        <label class="cart-check-toggle">
                            <input
                                class="cart-item-select"
                                type="checkbox"
                                value="<?php echo (int) $item['id']; ?>"
                                checked
                                aria-label="Select <?php echo escapeHtml($item['product']); ?> for checkout">
                            <span aria-hidden="true"></span>
                        </label>
                    <?php } ?>
                    <a class="cart-product-image-link" href="product.php?id=<?php echo (int) $item['id']; ?>">
                        <img
                            class="cart-product-image"
                            src="<?php echo escapeHtml(productImageUrl($item['image_path'])); ?>"
                            alt="<?php echo escapeHtml($item['product']); ?>">
                    </a>
                    <div class="cart-product-info">
                        <?php if ($item['category'] !== '') { ?>
                            <p class="shop-category"><?php echo escapeHtml($item['category']); ?></p>
                        <?php } ?>
                        <h2><a class="shop-product-link" href="product.php?id=<?php echo (int) $item['id']; ?>">
                            <?php echo escapeHtml($item['product']); ?>
                        </a></h2>
                        <?php if (!$item['missing']) { ?>
                            <p class="shop-price">
                                ₱<?php echo number_format((float) $item['price'], 2); ?>
                                <?php if (productSaleUnit((string) $item['category']) === 'kg') { ?> / kg<?php } ?>
                            </p>
                        <?php } ?>
                        <?php if ($item['missing'] || (int) $item['quantity'] < 1) { ?>
                            <p class="stock-sold-out">Sold out — remove this item to continue.</p>
                        <?php } elseif ($item['stock_issue']) { ?>
                            <p class="stock-sold-out">Only <?php echo escapeHtml(rtrim(rtrim(number_format((float) $item['quantity'], 3, '.', ''), '0'), '.')); ?><?php echo productSaleUnit((string) $item['category']) === 'kg' ? ' kg' : ''; ?> left. Reduce your cart quantity.</p>
                        <?php } else { ?>
                            <p class="stock-available">
                                <?php echo escapeHtml(rtrim(rtrim(number_format((float) $item['quantity'], 3, '.', ''), '0'), '.')); ?>
                                <?php echo productSaleUnit((string) $item['category']) === 'kg' ? 'kg left in stock' : 'left in stock'; ?>
                            </p>
                        <?php } ?>
                    </div>
                    <form class="cart-item-actions" method="post" action="cart.php">
                        <input type="hidden" name="csrf_token" value="<?php echo escapeHtml(csrfToken()); ?>">
                        <input type="hidden" name="id" value="<?php echo (int) $item['id']; ?>">
                        <?php if (!$item['missing'] && (int) $item['quantity'] > 0) { ?>
                            <label for="quantity-<?php echo (int) $item['id']; ?>">
                                <?php echo productSaleUnit((string) $item['category']) === 'kg' ? 'Weight (kg)' : 'Qty'; ?>
                            </label>
                            <input class="form-input quantity-input" type="number" id="quantity-<?php echo (int) $item['id']; ?>"
                                name="quantity"
                                min="<?php echo productSaleUnit((string) $item['category']) === 'kg' ? '0.25' : '1'; ?>"
                                max="<?php echo escapeHtml((string) $item['quantity']); ?>"
                                step="<?php echo productSaleUnit((string) $item['category']) === 'kg' ? '0.25' : '1'; ?>"
                                value="<?php echo escapeHtml((string) min((float) $item['cart_quantity'], (float) $item['quantity'])); ?>">
                            <button class="button button-outline" type="submit" name="action" value="update">Update</button>
                        <?php } ?>
                        <button class="button button-danger" type="submit" name="action" value="remove">Remove</button>
                    </form>
                    <strong class="cart-line-total">
                        <?php echo $item['stock_issue']
                            ? ($item['quantity'] > 0 ? 'Update quantity' : 'Unavailable')
                            : '₱' . number_format((float) $item['price'] * (float) $item['cart_quantity'], 2); ?>
                    </strong>
                </article>
            <?php } ?>
        </div>
        <div class="cart-footer">
            <div class="cart-footer-left">
                <label class="cart-select-all">
                    <input id="selectAllCartItems" type="checkbox" checked>
                    <span aria-hidden="true"></span>
                    Select all
                </label>
                <form method="post" action="cart.php">
                    <input type="hidden" name="csrf_token" value="<?php echo escapeHtml(csrfToken()); ?>">
                    <button class="button button-outline" type="submit" name="action" value="clear">Clear cart</button>
                </form>
            </div>
            <div class="cart-checkout">
                <?php if ($hasStockIssues) { ?>
                    <p class="stock-sold-out">Fix stock issues before checking out.</p>
                <?php } else { ?>
                    <p>Total <strong>₱<?php echo number_format($total, 2); ?></strong></p>
                    <form id="cartCheckoutForm" method="post" action="cart.php">
                        <input type="hidden" name="csrf_token" value="<?php echo escapeHtml(csrfToken()); ?>">
                        <button class="button button-success" type="submit" name="action" value="checkout">Proceed to checkout</button>
                    </form>
                <?php } ?>
            </div>
        </div>
    <?php } ?>
</main>

<?php include __DIR__ . '/../layout/footer.php'; ?>
