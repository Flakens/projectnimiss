<?php
$productUrl = 'product.php?id=' . (int) $product['id'];
$loginUrl = 'login.php?' . http_build_query(['return_to' => $productUrl]);
// Cart-with-plus icon for the compact "Add to cart" button (the button carries the text label).
$cartIcon = '<svg class="button-icon-svg" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false">'
    . '<path d="M3 4h2.2l2.1 10.2a1.5 1.5 0 0 0 1.5 1.2h8.4a1.5 1.5 0 0 0 1.5-1.1L20.5 8H6.1" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>'
    . '<circle cx="9.5" cy="19.5" r="1.4" fill="currentColor"/><circle cx="17" cy="19.5" r="1.4" fill="currentColor"/>'
    . '<path d="M13 9.5v4M11 11.5h4" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/>'
    . '</svg>';
?>
<article class="shop-card">
    <a class="shop-card-image-link" href="<?php echo escapeHtml($productUrl); ?>"
        aria-label="View <?php echo escapeHtml($product['product']); ?>">
        <img
            class="shop-product-image"
            src="<?php echo escapeHtml(productImageUrl($product['image_path'])); ?>"
            alt="<?php echo escapeHtml($product['product']); ?>"
            loading="lazy">
    </a>
    <div class="shop-card-content">
        <p class="shop-category"><?php echo escapeHtml($product['category']); ?></p>
        <p class="shop-seller-name">Sold by <?php echo escapeHtml($product['shop_name']); ?></p>
        <h2><a class="shop-product-link" href="<?php echo escapeHtml($productUrl); ?>">
                <?php echo escapeHtml($product['product']); ?>
            </a></h2>
        <div class="shop-card-details">
            <span class="shop-price">
                ₱<?php echo number_format((float) $product['price'], 2); ?>
                <?php if (productSaleUnit((string) $product['category']) === 'kg') { ?> / kg<?php } ?>
            </span>
            <span class="stock-available">
                <?php echo escapeHtml(formatSaleQuantity((float) $product['quantity'], (string) $product['category'])); ?>
                <?php echo productSaleUnit((string) $product['category']) === 'kg' ? ' left' : ' left in stock'; ?>
            </span>
        </div>
        <?php if ($loggedIn) { ?>
            <div class="shop-actions">
                <?php
                $productId = (int) $product['id'];
                $stock = (int) $product['quantity'];
                $remainingStock = max(0, $stock - (int) ($cart[$productId] ?? 0));
                ?>
                <?php if ($remainingStock > 0) { ?>
                    <button
                        class="button button-outline button-icon"
                        type="button"
                        aria-label="Add <?php echo escapeHtml($product['product']); ?> to cart"
                        title="Add to cart"
                        data-quantity-action="add"
                        data-product-id="<?php echo $productId; ?>"
                        data-product-name="<?php echo escapeHtml($product['product']); ?>"
                        data-product-price="<?php echo (float) $product['price']; ?>"
                        data-product-image="<?php echo escapeHtml(productImageUrl($product['image_path'])); ?>"
                        data-sale-unit="<?php echo escapeHtml(productSaleUnit((string) $product['category'])); ?>"
                        data-maximum-quantity="<?php echo $remainingStock; ?>"><?php echo $cartIcon; ?></button>
                <?php } else { ?>
                    <button class="button button-outline button-icon" type="button" disabled
                        aria-label="All available stock of <?php echo escapeHtml($product['product']); ?> is in your cart"
                        title="All available stock is in your cart"><?php echo $cartIcon; ?></button>
                <?php } ?>
                <button
                    class="button button-success"
                    type="button"
                    data-quantity-action="buy"
                    data-product-id="<?php echo $productId; ?>"
                    data-product-name="<?php echo escapeHtml($product['product']); ?>"
                    data-product-price="<?php echo (float) $product['price']; ?>"
                    data-product-image="<?php echo escapeHtml(productImageUrl($product['image_path'])); ?>"
                    data-sale-unit="<?php echo escapeHtml(productSaleUnit((string) $product['category'])); ?>"
                    data-maximum-quantity="<?php echo $stock; ?>">Buy now</button>
            </div>
        <?php } else { ?>
            <a class="button button-success" href="<?php echo escapeHtml($loginUrl); ?>">Log in to buy</a>
        <?php } ?>
    </div>
</article>
