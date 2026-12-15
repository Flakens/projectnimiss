<?php

require_once __DIR__ . '/../functions/helpers.php';
require_once __DIR__ . '/../functions/auth.php';
require_once __DIR__ . '/../functions/Product.php';
require_once __DIR__ . '/../functions/cart.php';

$products = new Product();
$notice = null;
$noticeType = 'success';
$loggedIn = isLoggedIn();
$cart = getCart();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrfToken();
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    $requestedQuantity = is_string($_POST['quantity'] ?? null) && is_numeric($_POST['quantity'])
        ? (float) $_POST['quantity']
        : 0.0;

    if (!$loggedIn) {
        $notice = 'Please log in to add products to your cart or place an order.';
        $noticeType = 'danger';
    } elseif (($action !== 'add' && $action !== 'buy') || $id === false || $id < 1) {
        $notice = 'That product could not be found.';
        $noticeType = 'danger';
    } elseif ($requestedQuantity <= 0) {
        $notice = 'Choose a valid quantity.';
        $noticeType = 'danger';
    } else {
        $product = $products->fetchById((int) $id);
        $minimumQuantity = productSaleUnit((string) ($product['category'] ?? '')) === 'kg' ? 0.25 : 1.0;
        if ($product === null || (float) $product['quantity'] < $minimumQuantity) {
            $notice = 'This product is currently out of stock.';
            $noticeType = 'danger';
        } elseif ($minimumQuantity === 0.25 && (abs(($requestedQuantity * 4) - round($requestedQuantity * 4)) > 0.0001)) {
            $notice = 'Weight must be in 0.25 kg increments.';
            $noticeType = 'danger';
        } elseif ($requestedQuantity < $minimumQuantity) {
            $notice = 'Minimum quantity is ' . number_format($minimumQuantity, 2) . '.';
            $noticeType = 'danger';
        } elseif ($requestedQuantity > (float) $product['quantity']) {
            $notice = 'Only ' . rtrim(rtrim(number_format((float) $product['quantity'], 3, '.', ''), '0'), '.') . ($minimumQuantity === 0.25 ? ' kg' : '') . ' left in stock.';
            $noticeType = 'danger';
        } elseif ($action === 'buy') {
            $_SESSION['checkout_items'] = [(int) $id => $requestedQuantity];
            $_SESSION['checkout_source'] = 'buy';
            header('Location: cart.php?checkout=1');
            exit();
        } else {
            $currentQuantity = $cart[(int) $id] ?? 0;
            $remainingStock = (float) $product['quantity'] - (float) $currentQuantity;
            if ($requestedQuantity > $remainingStock) {
                $notice = 'Your cart already has all available stock of this product.';
                if ($remainingStock > 0) {
                    $notice = 'You can add only ' . $remainingStock . ' more of this product.';
                }
                $noticeType = 'danger';
            } else {
                $cart[(int) $id] = $currentQuantity + $requestedQuantity;
                $_SESSION['cart'] = $cart;
                $notice = $requestedQuantity . ' item' . ($requestedQuantity === 1 ? '' : 's') . ' added to your cart.';
            }
        }
    }
}

$categories = $products->fetchCategories(true);
$searchQuery = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$selectedCategory = is_string($_GET['category'] ?? null) ? trim($_GET['category']) : '';
$sort = is_string($_GET['sort'] ?? null) ? trim($_GET['sort']) : 'popular';
if (!in_array($sort, ['popular', 'price-low', 'price-high', 'newest', 'name'], true)) {
    $sort = 'popular';
}
if ($selectedCategory !== '' && !in_array($selectedCategory, $categories, true)) {
    $selectedCategory = '';
}
$pageSize = 10;
$totalProducts = $products->countForShop($searchQuery, $selectedCategory);
$hasUnfilteredBestSellers = $searchQuery === '' && $selectedCategory === '';
$bestSellerRows = [];
if ($hasUnfilteredBestSellers && $totalProducts > 0) {
    foreach ($products->fetchForShop($searchQuery, $selectedCategory, 5) as $product) {
        if ((int) $product['units_sold'] < 1) {
            break;
        }
        $bestSellerRows[] = $product;
    }
}
$catalogProductCount = $totalProducts - count($bestSellerRows);
$totalPages = max(1, (int) ceil($catalogProductCount / $pageSize));
$requestedPage = filter_var($_GET['page'] ?? null, FILTER_VALIDATE_INT);
$currentPage = $requestedPage === false || $requestedPage === null || $requestedPage < 1
    ? 1
    : min((int) $requestedPage, $totalPages);
$offset = ($currentPage - 1) * $pageSize;
$catalogQueryOffset = $offset + ($hasUnfilteredBestSellers ? count($bestSellerRows) : 0);
$pageProductRows = $products->fetchForShop(
    $searchQuery,
    $selectedCategory,
    $pageSize,
    $catalogQueryOffset,
    $sort
);
$showBestSellers = $currentPage === 1 && $hasUnfilteredBestSellers;
$productRows = $pageProductRows;
$shopQuery = [];
if ($searchQuery !== '') {
    $shopQuery['q'] = $searchQuery;
}
if ($selectedCategory !== '') {
    $shopQuery['category'] = $selectedCategory;
}
if ($sort !== 'popular') {
    $shopQuery['sort'] = $sort;
}
$paginationStart = max(1, $currentPage - 2);
$paginationEnd = min($totalPages, $paginationStart + 4);
$paginationStart = max(1, $paginationEnd - 4);
$formQuery = $shopQuery;
if ($currentPage > 1) {
    $formQuery['page'] = $currentPage;
}
$shopQueryString = http_build_query($formQuery);
$pageTitle = 'Shop | The Local Foods';
include __DIR__ . '/../layout/header.php';
include __DIR__ . '/../layout/topbar.php';
?>

<main class="page-container shop-page<?php echo !$loggedIn && $pageProductRows === [] ? ' shop-page-guest-empty' : ''; ?>">
    <header class="shop-heading">
        <p class="shop-eyebrow">FRESH PICKS, READY FOR YOU</p>
        <h1>Shop fresh products</h1>
        <p class="text-muted">Browse what's in stock and add your favorites to the cart.</p>
    </header>

    <section class="shop-browse" aria-label="Find products">
        <form class="shop-search-form" method="get" action="shop.php">
            <label class="sr-only" for="shopSearch">Search products</label>
            <input
                class="form-input shop-search-input"
                id="shopSearch"
                type="search"
                name="q"
                autocomplete="off"
                spellcheck="false"
                maxlength="100"
                value="<?php echo escapeHtml($searchQuery); ?>"
                placeholder="Search products or categories">
            <?php if ($selectedCategory !== '') { ?>
                <input type="hidden" name="category" value="<?php echo escapeHtml($selectedCategory); ?>">
            <?php } ?>
            <input type="hidden" name="sort" value="<?php echo escapeHtml($sort); ?>">
            <details class="shop-sort-menu">
                <summary class="shop-sort-trigger" aria-label="Sort products">
                    <span>
                        <small>Sort by</small>
                        <strong id="shopSortCurrent">
                            <?php
                            $sortLabels = [
                                'popular' => 'Popular',
                                'price-low' => 'Price: Low to high',
                                'price-high' => 'Price: High to low',
                                'newest' => 'Newest',
                                'name' => 'Name A-Z',
                            ];
                            echo escapeHtml($sortLabels[$sort]);
                            ?>
                        </strong>
                    </span>
                    <span class="category-menu-chevron" aria-hidden="true"></span>
                </summary>
                <div class="shop-sort-options">
                    <?php foreach ($sortLabels as $sortValue => $sortLabel) { ?>
                        <a
                            class="shop-sort-option<?php echo $sortValue === $sort ? ' active' : ''; ?>"
                            href="shop.php?<?php echo escapeHtml(http_build_query(array_merge($shopQuery, ['sort' => $sortValue]))); ?>">
                            <span><?php echo escapeHtml($sortLabel); ?></span>
                            <?php if ($sortValue === $sort) { ?>
                                <span aria-hidden="true">✓</span>
                            <?php } ?>
                        </a>
                    <?php } ?>
                </div>
            </details>
            <button class="button button-success" type="submit">Search</button>
            <?php if ($searchQuery !== '' || $selectedCategory !== '') { ?>
                <a class="button button-outline" href="shop.php">Clear filters</a>
            <?php } ?>
        </form>

        <?php if ($categories !== []) { ?>
            <div class="shop-category-filters">
                <?php
                $allProductsUrl = $searchQuery === ''
                    ? 'shop.php'
                    : 'shop.php?' . http_build_query(['q' => $searchQuery]);
                ?>
                <details class="shop-category-menu">
                    <summary class="button button-outline category-menu-trigger">
                        Categories
                        <?php if ($selectedCategory !== '') { ?>
                            <span class="category-menu-current"><?php echo escapeHtml($selectedCategory); ?></span>
                        <?php } ?>
                        <span class="category-menu-chevron" aria-hidden="true"></span>
                    </summary>
                    <nav class="category-menu-options" aria-label="Filter by category">
                        <a class="category-menu-option<?php echo $selectedCategory === '' ? ' active' : ''; ?>"
                            href="<?php echo escapeHtml($allProductsUrl); ?>"
                            <?php echo $selectedCategory === '' ? 'aria-current="page"' : ''; ?>>All products</a>
                        <?php foreach ($categories as $category) {
                            $categoryQuery = ['category' => $category];
                            if ($searchQuery !== '') {
                                $categoryQuery['q'] = $searchQuery;
                            }
                            ?>
                            <a class="category-menu-option<?php echo $selectedCategory === $category ? ' active' : ''; ?>"
                                href="shop.php?<?php echo escapeHtml(http_build_query($categoryQuery)); ?>"
                                <?php echo $selectedCategory === $category ? 'aria-current="page"' : ''; ?>>
                                <?php echo escapeHtml($category); ?>
                            </a>
                        <?php } ?>
                    </nav>
                </details>
            </div>
        <?php } ?>
        <?php if ($totalProducts > 0) { ?>
            <p class="shop-results-count">
                Showing <?php echo $offset + 1; ?>–<?php echo min($offset + count($pageProductRows), $catalogProductCount); ?>
                of <?php echo $catalogProductCount; ?> products
            </p>
        <?php } elseif ($searchQuery !== '' || $selectedCategory !== '') { ?>
            <p class="shop-results-count">0 matching products</p>
        <?php } ?>
    </section>

    <?php if ($notice !== null) { ?>
        <div class="notice notice-<?php echo escapeHtml($noticeType); ?>" role="status"><?php echo escapeHtml($notice); ?></div>
    <?php } ?>

    <?php if ($pageProductRows === [] && $categories === [] && $loggedIn) { ?>
        <div class="card empty-shop">
            <h2>Nothing on the shelves yet</h2>
            <p class="text-muted">Products added to the inventory will appear here.</p>
            <?php if ($canManageProducts) { ?>
                <a class="button button-outline" href="products.php">Manage products</a>
            <?php } else { ?>
                <a class="button button-outline" href="seller.php">Apply to sell</a>
            <?php } ?>
        </div>
    <?php } elseif ($pageProductRows === [] && ($searchQuery !== '' || $selectedCategory !== '')) { ?>
        <div class="card empty-shop">
            <h2>No matching products</h2>
            <p class="text-muted">Try another search or choose a different category.</p>
            <a class="button button-outline" href="shop.php">Clear filters</a>
        </div>
    <?php } elseif ($pageProductRows !== []) { ?>
        <?php if ($showBestSellers) { ?>
            <section class="best-sellers" aria-labelledby="bestSellersTitle">
                <header class="best-sellers-heading">
                    <p class="shop-eyebrow">CUSTOMER FAVORITES</p>
                    <h2 id="bestSellersTitle">Best sellers</h2>
                </header>
                <?php if ($bestSellerRows !== []) { ?>
                    <div class="shop-grid">
                        <?php foreach ($bestSellerRows as $product) {
                            include __DIR__ . '/../layout/shop-product-card.php';
                        } ?>
                    </div>
                <?php } else { ?>
                    <p class="best-sellers-empty">Best sellers will appear here after customers place orders.</p>
                <?php } ?>
            </section>
        <?php } ?>
        <?php if ($productRows !== []) { ?>
            <?php if ($bestSellerRows !== []) { ?>
                <h2 class="shop-catalog-title">More products</h2>
            <?php } ?>
            <div class="shop-grid">
            <?php foreach ($productRows as $product) { ?>
                <?php include __DIR__ . '/../layout/shop-product-card.php'; ?>
            <?php } ?>
            </div>
        <?php } ?>
        <?php if ($totalPages > 1) { ?>
            <nav class="shop-pagination" aria-label="Product pages">
                <span>Page <?php echo $currentPage; ?> of <?php echo $totalPages; ?></span>
                <form class="shop-pagination-links" method="get" action="shop.php">
                    <?php foreach ($shopQuery as $queryName => $queryValue) { ?>
                        <input type="hidden" name="<?php echo escapeHtml($queryName); ?>"
                            value="<?php echo escapeHtml($queryValue); ?>">
                    <?php } ?>
                    <?php if ($currentPage > 1) { ?>
                        <button class="shop-page-link" type="submit" name="page" value="<?php echo $currentPage - 1; ?>"
                            aria-label="Previous page">&laquo; Previous</button>
                    <?php } ?>
                    <?php for ($pageNumber = $paginationStart; $pageNumber <= $paginationEnd; $pageNumber++) {
                        ?>
                        <button class="shop-page-link<?php echo $pageNumber === $currentPage ? ' active' : ''; ?>"
                            type="submit" name="page" value="<?php echo $pageNumber; ?>"
                            <?php echo $pageNumber === $currentPage ? 'aria-current="page"' : ''; ?>>
                            <?php echo $pageNumber; ?>
                        </button>
                    <?php } ?>
                    <?php if ($currentPage < $totalPages) { ?>
                        <button class="shop-page-link" type="submit" name="page" value="<?php echo $currentPage + 1; ?>"
                            aria-label="Next page">Next &raquo;</button>
                    <?php } ?>
                </form>
            </nav>
        <?php } ?>
        <dialog class="app-dialog quantity-dialog" id="productQuantityDialog" aria-labelledby="productQuantityTitle">
            <form method="post" action="shop.php<?php echo $shopQueryString !== '' ? '?' . escapeHtml($shopQueryString) : ''; ?>">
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
</main>

<?php include __DIR__ . '/../layout/footer.php'; ?>
