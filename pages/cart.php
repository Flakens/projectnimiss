<?php

require_once __DIR__ . '/../functions/helpers.php';
require_once __DIR__ . '/../functions/auth.php';
require_once __DIR__ . '/../functions/Product.php';
require_once __DIR__ . '/../functions/Order.php';
require_once __DIR__ . '/../functions/cart.php';

if (!isLoggedIn()) {
    header('Location: login.php?' . http_build_query(['return_to' => 'cart.php']));
    exit();
}

$products = new Product();
$orders = new Order();
$error = null;
$checkoutMode = ($_GET['checkout'] ?? '') === '1';
$checkoutName = '';
$checkoutEmail = '';
$checkoutAddress = '';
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
        $quantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT);
        $product = $products->fetchById((int) $id);
        if ($quantity === false || $quantity < 1 || $product === null || (int) $product['quantity'] < 1) {
            $error = 'This product is no longer available. Remove it from your cart.';
        } elseif ($quantity > (int) $product['quantity']) {
            $error = 'Only ' . (int) $product['quantity'] . ' left in stock. Reduce the quantity and try again.';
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
        foreach ($cart as $cartId => $cartQuantity) {
            $product = $products->fetchById((int) $cartId);
            if ($product === null || (int) $product['quantity'] < $cartQuantity) {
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
    } elseif ($action === 'place_order') {
        $checkoutName = is_string($_POST['name'] ?? null) ? $_POST['name'] : '';
        $checkoutEmail = is_string($_POST['email'] ?? null) ? $_POST['email'] : '';
        $checkoutAddress = is_string($_POST['address'] ?? null) ? $_POST['address'] : '';
        $paymentMethod = is_string($_POST['payment_method'] ?? null) ? $_POST['payment_method'] : 'cod';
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
        $total += (float) $product['price'] * (int) $quantity;
    }

    $product['cart_quantity'] = (int) $quantity;
    $product['stock_issue'] = $product['missing']
        || (int) $product['quantity'] < (int) $quantity;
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
    <a class="button button-outline mb-3" href="shop.php">&larr; Continue shopping</a>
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
                        <h2>Delivery details</h2>
                        <form method="post" action="cart.php?checkout=1">
                            <input type="hidden" name="csrf_token" value="<?php echo escapeHtml(csrfToken()); ?>">
                            <input type="hidden" name="action" value="place_order">
                            <div class="form-group">
                                <label for="checkoutName">Full name</label>
                                <input class="form-input" id="checkoutName" name="name" maxlength="150"
                                    autocomplete="name" value="<?php echo escapeHtml($checkoutName); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="checkoutEmail">Email</label>
                                <input class="form-input" type="email" id="checkoutEmail" name="email" maxlength="254"
                                    autocomplete="email" value="<?php echo escapeHtml($checkoutEmail); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="checkoutAddress">Delivery address</label>
                                <textarea class="form-input" id="checkoutAddress" name="address" rows="3"
                                    maxlength="2000" autocomplete="street-address" required><?php echo escapeHtml($checkoutAddress); ?></textarea>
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
                                        <small>Digital wallet preview</small>
                                    </span>
                                </label>
                                <label class="payment-method-option">
                                    <input type="radio" name="payment_method" value="card">
                                    <span class="payment-method-icon payment-card">Card</span>
                                    <span>
                                        <strong>Debit or credit card</strong>
                                        <small>Card payment preview</small>
                                    </span>
                                </label>
                            </fieldset>
                            <button class="button button-success" type="submit">Place order</button>
                            <p class="form-text" id="paymentPreviewText">Cash on delivery is available for this checkout. GCash and card are saved as payment selections but are not yet processed.</p>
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
                                    src="<?php echo escapeHtml($item['image_path'] ?: '../assets/img/produce-background.jpg'); ?>"
                                    alt="<?php echo escapeHtml($item['product']); ?>">
                                <div class="summary-product-info">
                                    <strong><?php echo escapeHtml($item['product']); ?></strong>
                                    <span>
                                        ₱<?php echo number_format((float) $item['price'], 2); ?>
                                        × <?php echo (int) $item['cart_quantity']; ?>
                                    </span>
                                </div>
                            </div>
                            <span class="summary-line-total">
                                <?php if ($item['stock_issue']) { ?>
                                    <small class="stock-sold-out"><?php echo $item['quantity'] > 0 ? 'Only ' . (int) $item['quantity'] . ' left' : 'Sold out'; ?></small>
                                <?php } ?>
                                <?php echo $item['stock_issue']
                                    ? ($item['quantity'] > 0 ? 'Update quantity' : 'Unavailable')
                                    : '₱' . number_format((float) $item['price'] * (int) $item['cart_quantity'], 2); ?>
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
                    <img
                        class="cart-product-image"
                        src="<?php echo escapeHtml($item['image_path'] ?: '../assets/img/produce-background.jpg'); ?>"
                        alt="">
                    <div class="cart-product-info">
                        <?php if ($item['category'] !== '') { ?>
                            <p class="shop-category"><?php echo escapeHtml($item['category']); ?></p>
                        <?php } ?>
                        <h2><?php echo escapeHtml($item['product']); ?></h2>
                        <?php if (!$item['missing']) { ?>
                            <p class="shop-price">₱<?php echo number_format((float) $item['price'], 2); ?></p>
                        <?php } ?>
                        <?php if ($item['missing'] || (int) $item['quantity'] < 1) { ?>
                            <p class="stock-sold-out">Sold out — remove this item to continue.</p>
                        <?php } elseif ($item['stock_issue']) { ?>
                            <p class="stock-sold-out">Only <?php echo (int) $item['quantity']; ?> left. Reduce your cart quantity.</p>
                        <?php } else { ?>
                            <p class="stock-available"><?php echo (int) $item['quantity']; ?> left in stock</p>
                        <?php } ?>
                    </div>
                    <form class="cart-item-actions" method="post" action="cart.php">
                        <input type="hidden" name="csrf_token" value="<?php echo escapeHtml(csrfToken()); ?>">
                        <input type="hidden" name="id" value="<?php echo (int) $item['id']; ?>">
                        <?php if (!$item['missing'] && (int) $item['quantity'] > 0) { ?>
                            <label for="quantity-<?php echo (int) $item['id']; ?>">Qty</label>
                            <input class="form-input quantity-input" type="number" id="quantity-<?php echo (int) $item['id']; ?>"
                                name="quantity" min="1" max="<?php echo (int) $item['quantity']; ?>"
                                value="<?php echo min((int) $item['cart_quantity'], (int) $item['quantity']); ?>">
                            <button class="button button-outline" type="submit" name="action" value="update">Update</button>
                        <?php } ?>
                        <button class="button button-danger" type="submit" name="action" value="remove">Remove</button>
                    </form>
                    <strong class="cart-line-total">
                        <?php echo $item['stock_issue']
                            ? ($item['quantity'] > 0 ? 'Update quantity' : 'Unavailable')
                            : '₱' . number_format((float) $item['price'] * (int) $item['cart_quantity'], 2); ?>
                    </strong>
                </article>
            <?php } ?>
        </div>
        <div class="cart-footer">
            <form method="post" action="cart.php">
                <input type="hidden" name="csrf_token" value="<?php echo escapeHtml(csrfToken()); ?>">
                <button class="button button-outline" type="submit" name="action" value="clear">Clear cart</button>
            </form>
            <div class="cart-checkout">
                <?php if ($hasStockIssues) { ?>
                    <p class="stock-sold-out">Fix stock issues before checking out.</p>
                <?php } else { ?>
                    <p>Total <strong>₱<?php echo number_format($total, 2); ?></strong></p>
                    <form method="post" action="cart.php">
                        <input type="hidden" name="csrf_token" value="<?php echo escapeHtml(csrfToken()); ?>">
                        <button class="button button-success" type="submit" name="action" value="checkout">Proceed to checkout</button>
                    </form>
                <?php } ?>
            </div>
        </div>
    <?php } ?>
</main>

<?php include __DIR__ . '/../layout/footer.php'; ?>
