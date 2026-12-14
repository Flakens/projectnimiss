<?php
$productUrl = 'product.php?id=' . (int) $product['id'];
$loginUrl = 'login.php?' . http_build_query(['return_to' => $productUrl]);
?>
<article class="shop-card">
    <a class="shop-card-image-link" href="<?php echo escapeHtml($productUrl); ?>"
        aria-label="View <?php echo escapeHtml($product['product']); ?>">
        <img
            class="shop-product-image"
            src="<?php echo escapeHtml($product['image_path'] ?: '../assets/img/produce-background.jpg'); ?>"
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
            <span class="shop-price">₱<?php echo number_format((float) $product['price'], 2); ?></span>
            <span class="stock-available"><?php echo (int) $product['quantity']; ?> left in stock</span>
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
                        class="button button-outline"
                        type="button"
                        data-quantity-action="add"
                        data-product-id="<?php echo $productId; ?>"
                        data-product-name="<?php echo escapeHtml($product['product']); ?>"
                        data-product-price="<?php echo (float) $product['price']; ?>"
                        data-product-image="<?php echo escapeHtml($product['image_path'] ?: '../assets/img/produce-background.jpg'); ?>"
                        data-maximum-quantity="<?php echo $remainingStock; ?>">Add to cart</button>
                <?php } else { ?>
                    <button class="button button-outline" type="button" disabled>All available in cart</button>
                <?php } ?>
                <button
                    class="button button-success"
                    type="button"
                    data-quantity-action="buy"
                    data-product-id="<?php echo $productId; ?>"
                    data-product-name="<?php echo escapeHtml($product['product']); ?>"
                    data-product-price="<?php echo (float) $product['price']; ?>"
                    data-product-image="<?php echo escapeHtml($product['image_path'] ?: '../assets/img/produce-background.jpg'); ?>"
                    data-maximum-quantity="<?php echo $stock; ?>">Buy now</button>
            </div>
        <?php } else { ?>
            <a class="button button-success" href="<?php echo escapeHtml($loginUrl); ?>">Log in to buy</a>
        <?php } ?>
    </div>
</article>
