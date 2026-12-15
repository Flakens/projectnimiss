<?php

require_once __DIR__ . '/../functions/auth.php';
requireLogin();
require_once __DIR__ . '/../functions/helpers.php';
require_once __DIR__ . '/../functions/Product.php';
require_once __DIR__ . '/../functions/cart.php';

$welcomeUsername = currentUsername() ?? '';
$welcomeRole = currentUserRole();
$welcomeCanManageProducts = canManageProducts();
$welcomeIsAdmin = isAdmin();
$welcomeRoleLabels = ['admin' => 'Admin', 'seller' => 'Seller', 'customer' => 'Customer'];
$welcomeRoleLabel = $welcomeRoleLabels[$welcomeRole] ?? '';

// Needed by layout/shop-product-card.php
$loggedIn = true;
$cart = getCart();
$welcomeCartProducts = count($cart);

$welcomeProducts = new Product();
$welcomeCategories = $welcomeProducts->fetchCategories(true);
$welcomeShopRows = $welcomeProducts->fetchForShop('', '', 5, 0, 'popular');

// A fitting photo for each category; any other category uses a photo of one of its own products.
$welcomeCategoryPhotos = [
    'Bakery' => 'pandesal.jpg',
    'Dairy & Eggs' => 'eggs.jpg',
    'Fruits' => 'mangoes.jpg',
    'Meat' => 'beef-steak.jpg',
    'Fruit mix' => 'fruit-mix.jpg',
    'Juice' => 'orange-juice.jpg',
    'Seafood' => 'shrimp.jpg',
    'Vegetables' => 'leafy-greens.jpg',
];
$welcomeCategoryTiles = [];
foreach ($welcomeCategories as $welcomeCategory) {
    if (isset($welcomeCategoryPhotos[$welcomeCategory])) {
        $welcomeImage = '../assets/img/product-gallery/' . $welcomeCategoryPhotos[$welcomeCategory];
    } else {
        $welcomeFirstProduct = $welcomeProducts->fetchForShop('', $welcomeCategory, 1)[0] ?? null;
        $welcomeImage = $welcomeFirstProduct['image_path'] ?? null;
    }
    $welcomeCategoryTiles[] = [
        'name' => $welcomeCategory,
        'url' => 'shop.php?' . http_build_query(['category' => $welcomeCategory]),
        'image' => productImageUrl($welcomeImage),
    ];
}

// Inline line icons (decorative; every tile has a visible text label).
$welcomeIcon = static function (string $paths): string {
    return '<svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false" fill="none" '
        . 'stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">'
        . $paths . '</svg>';
};

// Quick links: the same pages and conditions as layout/sidebar.php.
$welcomeLinks = [
    [
        'href' => 'shop.php',
        'title' => 'Shop',
        'text' => 'Browse everything that is in stock right now.',
        'icon' => $welcomeIcon('<path d="M4 9.5 5.5 4h13L20 9.5"/><path d="M4 9.5a2.7 2.7 0 0 0 5.3 0 2.7 2.7 0 0 0 5.4 0 2.7 2.7 0 0 0 5.3 0"/><path d="M5.5 12v8h13v-8"/><path d="M10 20v-4.5h4V20"/>'),
    ],
    [
        'href' => 'cart.php',
        'title' => 'Cart',
        'text' => $welcomeCartProducts === 0
            ? 'Your cart is empty for now.'
            : $welcomeCartProducts . ' product' . ($welcomeCartProducts === 1 ? ' is' : 's are') . ' waiting in your cart.',
        'badge' => $welcomeCartProducts > 0 ? (string) $welcomeCartProducts : null,
        'icon' => $welcomeIcon('<path d="M3 4h2.2l2.1 10.2a1.5 1.5 0 0 0 1.5 1.2h8.4a1.5 1.5 0 0 0 1.5-1.1L20.5 8H6.1"/><circle cx="9.5" cy="19.5" r="1.2"/><circle cx="17" cy="19.5" r="1.2"/>'),
    ],
    [
        'href' => 'orders.php',
        'title' => 'Order history',
        'text' => $welcomeIsAdmin
            ? 'See every order placed in the shop.'
            : ($welcomeRole === 'seller' ? 'Follow your sales and your own purchases.' : 'Check your orders and their status.'),
        'icon' => $welcomeIcon('<path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6M9 12h6M9 16h3"/>'),
    ],
    [
        'href' => 'profile.php',
        'title' => 'My account',
        'text' => 'Update your profile, delivery details and password.',
        'icon' => $welcomeIcon('<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>'),
    ],
];
if ($welcomeCanManageProducts) {
    $welcomeLinks[] = [
        'href' => 'products.php',
        'title' => 'Products',
        'text' => $welcomeIsAdmin ? 'Review and manage products from all sellers.' : 'Manage the products listed by your store.',
        'icon' => $welcomeIcon('<path d="M12 3 20 7.5v9L12 21l-8-4.5v-9z"/><path d="m4 7.5 8 4.5 8-4.5M12 12v9"/>'),
    ];
} else {
    $welcomeLinks[] = [
        'href' => 'seller.php',
        'title' => 'Apply to sell',
        'text' => 'Have food to sell? Send an application to open your own store.',
        'icon' => $welcomeIcon('<path d="M12 21v-9"/><path d="M12 12C12 7.5 9 5 4.5 5 4.5 9.5 7.5 12 12 12z"/><path d="M12 14c0-4 2.5-6.5 7.5-6.5 0 4-2.5 6.5-7.5 6.5z"/>'),
    ];
}
if ($welcomeIsAdmin) {
    $welcomeLinks[] = [
        'href' => 'admin-users.php',
        'title' => 'Registered users',
        'text' => 'Manage accounts, roles and account access.',
        'icon' => $welcomeIcon('<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.6a3.5 3.5 0 0 1 0 6.8M18 14.2a6.5 6.5 0 0 1 3.5 5.8"/>'),
    ];
    $welcomeLinks[] = [
        'href' => 'seller-applications.php',
        'title' => 'Seller applications',
        'text' => 'Review applications before granting seller access.',
        'icon' => $welcomeIcon('<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V2.8h6V4"/><path d="m9 13 2 2 4-4"/>'),
    ];
}

$welcomeHeroPhotos = [
    ['file' => 'mangoes.jpg', 'class' => 'welcome-photo-main'],
    ['file' => 'pandesal.jpg', 'class' => 'welcome-photo-top'],
    ['file' => 'shrimp.jpg', 'class' => 'welcome-photo-bottom'],
];

$pageTitle = 'Home | The Local Foods';
$pageStyles = ['home.css'];
include __DIR__ . '/../layout/header.php';
include __DIR__ . '/../layout/topbar.php';
?>

<main class="page-container welcome-page">
    <section class="welcome-hero" aria-labelledby="welcomeTitle">
        <div class="welcome-hero-copy">
            <p class="welcome-eyebrow">
                <span class="welcome-eyebrow-dot" aria-hidden="true"></span>
                The Local Foods<?php if ($welcomeRoleLabel !== '') { ?>
                    <span class="welcome-eyebrow-role"><?php echo escapeHtml($welcomeRoleLabel); ?> account</span>
                <?php } ?>
            </p>
            <h1 class="welcome-title" id="welcomeTitle">
                Welcome back<?php if ($welcomeUsername !== '') { ?>,
                    <span class="welcome-title-name"><?php echo escapeHtml($welcomeUsername); ?></span><?php } ?>
            </h1>
            <p class="welcome-lead">
                Everything in the shop is in stock and ready to order.
                Pick what you need and check out when you are ready.
            </p>
            <div class="welcome-actions">
                <a class="button button-success button-large welcome-cta" href="shop.php">
                    Browse the shop <span class="button-arrow button-arrow-forward" aria-hidden="true">&rarr;</span>
                </a>
                <?php if ($welcomeCartProducts > 0) { ?>
                    <a class="button button-outline button-large" href="cart.php">
                        View your cart (<?php echo $welcomeCartProducts; ?>)
                    </a>
                <?php } else { ?>
                    <a class="button button-outline button-large" href="orders.php">Order history</a>
                <?php } ?>
            </div>
        </div>
        <div class="welcome-hero-photos" aria-hidden="true">
            <?php foreach ($welcomeHeroPhotos as $welcomePhoto) { ?>
                <img class="welcome-photo <?php echo escapeHtml($welcomePhoto['class']); ?>"
                    src="<?php echo escapeHtml(productImageUrl('../assets/img/product-gallery/' . $welcomePhoto['file'])); ?>"
                    alt="" width="960" height="720">
            <?php } ?>
        </div>
    </section>

    <section class="welcome-section" aria-labelledby="welcomeLinksTitle">
        <header class="welcome-section-heading">
            <p class="shop-eyebrow">Your shortcuts</p>
            <h2 id="welcomeLinksTitle">Where would you like to go?</h2>
        </header>
        <ul class="welcome-links">
            <?php foreach ($welcomeLinks as $welcomeLink) { ?>
                <li>
                    <a class="welcome-link" href="<?php echo escapeHtml($welcomeLink['href']); ?>">
                        <span class="welcome-link-icon"><?php echo $welcomeLink['icon']; ?></span>
                        <span class="welcome-link-body">
                            <span class="welcome-link-title">
                                <?php echo escapeHtml($welcomeLink['title']); ?>
                                <?php if (($welcomeLink['badge'] ?? null) !== null) { ?>
                                    <span class="welcome-link-badge" aria-hidden="true"><?php echo escapeHtml($welcomeLink['badge']); ?></span>
                                <?php } ?>
                            </span>
                            <span class="welcome-link-text"><?php echo escapeHtml($welcomeLink['text']); ?></span>
                        </span>
                        <span class="welcome-link-arrow" aria-hidden="true">&rarr;</span>
                    </a>
                </li>
            <?php } ?>
        </ul>
    </section>

    <?php if ($welcomeCategoryTiles !== []) { ?>
        <section class="welcome-section" aria-labelledby="welcomeCategoriesTitle">
            <header class="welcome-section-heading">
                <p class="shop-eyebrow">Shop by category</p>
                <h2 id="welcomeCategoriesTitle">What are you cooking today?</h2>
            </header>
            <ul class="welcome-categories">
                <?php foreach ($welcomeCategoryTiles as $welcomeTile) { ?>
                    <li>
                        <a class="welcome-category" href="<?php echo escapeHtml($welcomeTile['url']); ?>">
                            <img class="welcome-category-image" src="<?php echo escapeHtml($welcomeTile['image']); ?>"
                                alt="" loading="lazy" width="960" height="720">
                            <span class="welcome-category-label">
                                <span class="welcome-category-name"><?php echo escapeHtml($welcomeTile['name']); ?></span>
                                <span class="welcome-category-more" aria-hidden="true">Shop now &rarr;</span>
                            </span>
                        </a>
                    </li>
                <?php } ?>
            </ul>
        </section>
    <?php } ?>

    <?php if ($welcomeShopRows !== []) { ?>
        <section class="welcome-section welcome-products" aria-labelledby="welcomeProductsTitle">
            <header class="welcome-section-heading welcome-section-heading-row">
                <div>
                    <p class="shop-eyebrow">In stock now</p>
                    <h2 id="welcomeProductsTitle">Picked from the shop</h2>
                    <p class="welcome-section-text">Best sellers come first, just like in the shop.</p>
                </div>
                <a class="welcome-see-all" href="shop.php">See all products <span aria-hidden="true">&rarr;</span></a>
            </header>
            <div class="shop-grid welcome-product-grid">
                <?php foreach ($welcomeShopRows as $product) {
                    include __DIR__ . '/../layout/shop-product-card.php';
                } ?>
            </div>

            <dialog class="app-dialog quantity-dialog" id="productQuantityDialog" aria-labelledby="productQuantityTitle">
                <form method="post" action="shop.php">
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
        </section>
    <?php } ?>
</main>

<?php include __DIR__ . '/../layout/footer.php'; ?>
