<?php

require_once __DIR__ . '/../functions/helpers.php';
require_once __DIR__ . '/../functions/auth.php';
require_once __DIR__ . '/../functions/Product.php';
require_once __DIR__ . '/../functions/ProductReview.php';
require_once __DIR__ . '/../functions/cart.php';

$products = new Product();
$reviews = new ProductReview();
$cart = getCart();
$notice = null;
$noticeType = 'success';
$loggedIn = isLoggedIn();
$productId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrfToken();
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
    $postedId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    $requestedQuantity = is_string($_POST['quantity'] ?? null) && is_numeric($_POST['quantity'])
        ? (float) $_POST['quantity']
        : 0.0;

    if ($action === 'review') {
        if (!$loggedIn) {
            $notice = 'Please log in to leave a review.';
            $noticeType = 'danger';
        } elseif (
            $productId === false
            || $productId < 1
            || $postedId === false
            || $postedId !== $productId
        ) {
            $notice = 'That product could not be found.';
            $noticeType = 'danger';
        } else {
            $comment = is_string($_POST['comment'] ?? null) ? $_POST['comment'] : '';
            $notice = $reviews->addVerifiedBuyerComment(
                (int) $_SESSION['user_id'],
                (int) $productId,
                $comment
            );
            if ($notice === null) {
                $notice = 'Your comment was posted.';
            } else {
                $noticeType = 'danger';
            }
        }
    } elseif (!$loggedIn) {
        $notice = 'Please log in to add products to your cart or place an order.';
        $noticeType = 'danger';
    } elseif (
        ($action !== 'add' && $action !== 'buy')
        || $productId === false
        || $productId < 1
        || $postedId !== $productId
    ) {
        $notice = 'That product could not be found.';
        $noticeType = 'danger';
    } elseif ($requestedQuantity <= 0) {
        $notice = 'Choose a valid quantity.';
        $noticeType = 'danger';
    } else {
        $product = $products->fetchById((int) $productId);
        $minimumQuantity = productSaleUnit((string) ($product['category'] ?? '')) === 'kg' ? 0.25 : 1.0;
        if ($product === null || (float) $product['quantity'] < $minimumQuantity) {
            $notice = 'This product is currently out of stock.';
            $noticeType = 'danger';
        } elseif ($minimumQuantity === 0.25 && abs(($requestedQuantity * 4) - round($requestedQuantity * 4)) > 0.0001) {
            $notice = 'Weight must be in 0.25 kg increments.';
            $noticeType = 'danger';
        } elseif ($requestedQuantity > (float) $product['quantity']) {
            $notice = 'Only ' . rtrim(rtrim(number_format((float) $product['quantity'], 3, '.', ''), '0'), '.') . ($minimumQuantity === 0.25 ? ' kg' : '') . ' left in stock.';
            $noticeType = 'danger';
        } elseif ($action === 'buy') {
            $_SESSION['checkout_items'] = [(int) $productId => $requestedQuantity];
            $_SESSION['checkout_source'] = 'buy';
            header('Location: cart.php?checkout=1');
            exit();
        } else {
            $currentQuantity = $cart[(int) $productId] ?? 0;
            $remainingStock = (float) $product['quantity'] - (float) $currentQuantity;
            if ($requestedQuantity > $remainingStock) {
                $notice = 'Your cart already has all available stock of this product.';
                if ($remainingStock > 0) {
                    $notice = 'You can add only ' . $remainingStock . ' more of this product.';
                }
                $noticeType = 'danger';
            } else {
                $cart[(int) $productId] = $currentQuantity + $requestedQuantity;
                $_SESSION['cart'] = $cart;
                $notice = $requestedQuantity . ' item' . ($requestedQuantity === 1 ? '' : 's') . ' added to your cart.';
            }
        }
    }
}

$product = $productId === false || $productId < 1
    ? null
    : $products->fetchById((int) $productId);
$reviewRows = $product === null
    ? []
    : $reviews->fetchForProduct((int) $product['id']);
$reviewEligible = $loggedIn
    && $product !== null
    && $reviews->hasPurchased((int) $_SESSION['user_id'], (int) $product['id']);
$hasReviewed = $reviewEligible
    && $reviews->hasReviewed((int) $_SESSION['user_id'], (int) $product['id']);
$relatedProducts = $product === null
    ? []
    : $products->fetchRelatedForShop((int) $product['id'], (string) $product['category']);
$pageTitle = $product === null
    ? 'Product not found | The Local Foods'
    : $product['product'] . ' | The Local Foods';
include __DIR__ . '/../layout/header.php';
include __DIR__ . '/../layout/topbar.php';
?>

<main class="page-container product-detail-page">
    <a class="button button-outline mb-3" href="shop.php"><span class="button-arrow button-arrow-back" aria-hidden="true">&larr;</span> Back to shop</a>

    <?php if ($notice !== null) { ?>
        <div class="notice notice-<?php echo escapeHtml($noticeType); ?>" role="status"><?php echo escapeHtml($notice); ?></div>
    <?php } ?>

    <?php if ($product === null) { ?>
        <section class="card empty-shop">
            <h1>Product not found</h1>
            <p class="text-muted">This product may have been removed.</p>
            <a class="button button-success" href="shop.php">Browse the shop</a>
        </section>
    <?php } else { ?>
        <?php $productUrl = 'product.php?id=' . (int) $product['id']; ?>
        <?php $reviewLoginUrl = 'login.php?' . http_build_query(['return_to' => $productUrl]); ?>
        <section class="card product-detail-grid">
            <img
                class="product-detail-image"
                src="<?php echo escapeHtml(productImageUrl($product['image_path'])); ?>"
                alt="<?php echo escapeHtml($product['product']); ?>">
            <div class="product-detail-content">
                <p class="shop-category"><?php echo escapeHtml($product['category']); ?></p>
                <h1><?php echo escapeHtml($product['product']); ?></h1>
                <p class="shop-seller-name">Sold by <?php echo escapeHtml($product['shop_name']); ?></p>
                <p class="shop-price">
                    ₱<?php echo number_format((float) $product['price'], 2); ?>
                    <?php if (productSaleUnit((string) $product['category']) === 'kg') { ?> / kg<?php } ?>
                </p>
                <?php if ((int) $product['quantity'] > 0) { ?>
                    <p class="stock-available">
                        <?php echo escapeHtml(formatSaleQuantity((float) $product['quantity'], (string) $product['category'])); ?>
                        <?php echo productSaleUnit((string) $product['category']) === 'kg' ? 'left' : 'left in stock'; ?>
                    </p>
                    <?php if ($loggedIn) { ?>
                        <div class="product-detail-actions">
                            <button
                                class="button button-outline"
                                type="button"
                                data-quantity-action="add"
                                data-product-id="<?php echo (int) $product['id']; ?>"
                                data-product-name="<?php echo escapeHtml($product['product']); ?>"
                                data-product-price="<?php echo (float) $product['price']; ?>"
                                data-product-image="<?php echo escapeHtml(productImageUrl($product['image_path'])); ?>"
                                data-sale-unit="<?php echo escapeHtml(productSaleUnit((string) $product['category'])); ?>"
                                data-maximum-quantity="<?php echo (int) $product['quantity']; ?>">Add to cart</button>
                            <button
                                class="button button-success"
                                type="button"
                                data-quantity-action="buy"
                                data-product-id="<?php echo (int) $product['id']; ?>"
                                data-product-name="<?php echo escapeHtml($product['product']); ?>"
                                data-product-price="<?php echo (float) $product['price']; ?>"
                                data-product-image="<?php echo escapeHtml(productImageUrl($product['image_path'])); ?>"
                                data-sale-unit="<?php echo escapeHtml(productSaleUnit((string) $product['category'])); ?>"
                                data-maximum-quantity="<?php echo (int) $product['quantity']; ?>">Buy now</button>
                        </div>
                    <?php } else { ?>
                        <?php $loginUrl = 'login.php?' . http_build_query(['return_to' => $productUrl]); ?>
                        <a class="button button-success" href="<?php echo escapeHtml($loginUrl); ?>">Log in to buy</a>
                    <?php } ?>
                <?php } else { ?>
                    <p class="stock-sold-out">Sold out</p>
                    <p class="text-muted">This product is currently unavailable. Explore other products in this category below.</p>
                <?php } ?>
            </div>
        </section>

        <section class="card product-reviews" aria-labelledby="productReviewsTitle">
            <h2 id="productReviewsTitle">Customer reviews (<?php echo count($reviewRows); ?>)</h2>
            <?php if (!$loggedIn) { ?>
                <p class="text-muted">
                    <a href="<?php echo escapeHtml($reviewLoginUrl); ?>">Log in</a> after purchasing to leave a review.
                </p>
            <?php } elseif (!$reviewEligible) { ?>
                <p class="text-muted">Only buyers with a delivered order can leave a verified review.</p>
            <?php } elseif ($hasReviewed) { ?>
                <p class="text-muted">You have already reviewed this product.</p>
            <?php } else { ?>
                <form class="product-review-form" method="post" action="<?php echo escapeHtml($productUrl); ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo escapeHtml(csrfToken()); ?>">
                    <input type="hidden" name="action" value="review">
                    <input type="hidden" name="id" value="<?php echo (int) $product['id']; ?>">
                    <label for="productReviewComment">Share your experience</label>
                    <textarea
                        class="form-input"
                        id="productReviewComment"
                        name="comment"
                        maxlength="2000"
                        rows="4"
                        required></textarea>
                    <button class="button button-success" type="submit">Post review</button>
                </form>
            <?php } ?>

            <?php if ($reviewRows === []) { ?>
                <p class="text-muted product-reviews-empty">No reviews yet.</p>
            <?php } else { ?>
                <div class="product-review-list">
                    <?php foreach ($reviewRows as $review) { ?>
                        <article class="product-review">
                            <div class="product-review-meta">
                                <strong><?php echo escapeHtml($review['username']); ?></strong>
                                <span class="product-review-verified">Verified buyer</span>
                                <time datetime="<?php echo escapeHtml($review['created_at']); ?>">
                                    <?php echo date('M j, Y', strtotime($review['created_at'])); ?>
                                </time>
                            </div>
                            <p><?php echo nl2br(escapeHtml($review['comment'])); ?></p>
                        </article>
                    <?php } ?>
                </div>
            <?php } ?>
        </section>

        <?php if ($relatedProducts !== []) { ?>
            <section class="related-products" aria-labelledby="relatedProductsTitle">
                <h2 id="relatedProductsTitle">More in <?php echo escapeHtml($product['category']); ?></h2>
                <div class="shop-grid">
                    <?php foreach ($relatedProducts as $relatedProduct) {
                        $relatedProductUrl = 'product.php?id=' . (int) $relatedProduct['id'];
                        ?>
                        <article class="shop-card">
                            <a class="shop-card-image-link" href="<?php echo escapeHtml($relatedProductUrl); ?>"
                                aria-label="View <?php echo escapeHtml($relatedProduct['product']); ?>">
                                <img
                                    class="shop-product-image"
                                    src="<?php echo escapeHtml(productImageUrl($relatedProduct['image_path'])); ?>"
                                    alt="<?php echo escapeHtml($relatedProduct['product']); ?>"
                                    loading="lazy">
                            </a>
                            <div class="shop-card-content">
                                <p class="shop-seller-name">Sold by <?php echo escapeHtml($relatedProduct['shop_name']); ?></p>
                                <h2><a class="shop-product-link" href="<?php echo escapeHtml($relatedProductUrl); ?>">
                                        <?php echo escapeHtml($relatedProduct['product']); ?>
                                    </a></h2>
                                <div class="shop-card-details">
                                    <span class="shop-price">₱<?php echo number_format((float) $relatedProduct['price'], 2); ?></span>
                                    <span class="stock-available"><?php echo (int) $relatedProduct['quantity']; ?> left in stock</span>
                                </div>
                            </div>
                        </article>
                    <?php } ?>
                </div>
            </section>
        <?php } ?>

        <?php if ((int) $product['quantity'] > 0) { ?>
            <dialog class="app-dialog quantity-dialog" id="productQuantityDialog" aria-labelledby="productQuantityTitle">
                <form method="post" action="<?php echo escapeHtml($productUrl); ?>">
                    <div class="dialog-content">
                        <div class="dialog-header">
                            <div>
                                <p class="dialog-eyebrow">Quick order</p>
                                <h2 id="productQuantityTitle">Choose quantity</h2>
                            </div>
                            <button class="dialog-close" type="submit" formmethod="dialog" aria-label="Close">&times;</button>
                        </div>
                        <div class="dialog-body">
                            <input type="hidden" name="csrf_token" value="<?php echo escapeHtml(csrfToken()); ?>">
                            <input type="hidden" name="id" id="quantityDialogProductId">
                            <input type="hidden" name="action" id="quantityDialogAction">
                            <div class="quantity-product-summary">
                                <img id="quantityDialogImage" src="../assets/img/produce-background.jpg" alt="">
                                <div>
                                    <strong id="quantityDialogProductName"></strong>
                                    <span id="quantityDialogUnitPrice"></span>
                                </div>
                            </div>
                            <div class="quantity-control-row">
                                <div>
                                    <label for="quantityDialogInput">Quantity</label>
                                    <div class="form-text" id="quantityDialogHelp"></div>
                                </div>
                                <div class="quantity-stepper">
                                    <button type="button" data-quantity-step="-1" aria-label="Decrease quantity">&minus;</button>
                                    <input type="number" id="quantityDialogInput" name="quantity" min="1" step="1" value="1" required>
                                    <button type="button" data-quantity-step="1" aria-label="Increase quantity">+</button>
                                </div>
                            </div>
                            <div class="quantity-total">
                                <span>Estimated total</span>
                                <strong id="quantityDialogTotal">₱0.00</strong>
                            </div>
                        </div>
                        <div class="dialog-footer">
                            <button class="button button-secondary" type="submit" formmethod="dialog">Cancel</button>
                            <button class="button button-success" type="submit" id="quantityDialogSubmit">Continue</button>
                        </div>
                    </div>
                </form>
            </dialog>
        <?php } ?>
    <?php } ?>
</main>

<?php include __DIR__ . '/../layout/footer.php'; ?>
