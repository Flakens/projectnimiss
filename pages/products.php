<?php

require_once __DIR__ . '/../functions/auth.php';
require_once __DIR__ . '/../functions/helpers.php';
require_once __DIR__ . '/../functions/Product.php';
require_once __DIR__ . '/../functions/product_images.php';
require_once __DIR__ . '/../functions/SellerNotification.php';
requireSellerOrAdmin();

$products = new Product();
$sellerNotifications = new SellerNotification();
$imageChoices = productImageChoices();
$availableCategories = $products->fetchCategories();
$userId = (int) $_SESSION['user_id'];
$isAdmin = isAdmin();
$error = null;

$postString = static function (string $key): string {
    return is_string($_POST[$key] ?? null) ? $_POST[$key] : '';
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrfToken();
    $action = $postString('action');
    $newImagePath = null;
    $oldImagePath = null;

    if ($action === 'add' || $action === 'update') {
        try {
            $newImagePath = resolveProductImage(
                $_FILES['image'] ?? [],
                $_POST['sample_image'] ?? null
            );
        } catch (RuntimeException $exception) {
            $error = $exception->getMessage();
        }
    }

    if ($error !== null) {
        $successStatus = '';
    } elseif ($action === 'add') {
        $error = $products->add(
            $postString('product'),
            $postString('category'),
            $postString('price'),
            $postString('quantity'),
            $newImagePath,
            $isAdmin ? null : $userId
        );
        $successStatus = 'added';
    } elseif ($action === 'update') {
        $id = filter_var($postString('id'), FILTER_VALIDATE_INT);
        $existingProduct = $id === false
            ? null
            : $products->fetchByIdForManager((int) $id, $userId, $isAdmin);
        $oldImagePath = $existingProduct['image_path'] ?? null;
        $error = $id === false || $existingProduct === null
            ? 'Invalid product.'
            : $products->update(
                (int) $id,
                $postString('product'),
                $postString('category'),
                $postString('price'),
                $postString('quantity'),
                $newImagePath,
                $userId,
                $isAdmin
            );
        $successStatus = 'updated';
    } elseif ($action === 'add_category') {
        requireAdmin();
        $error = $products->addCategory($postString('category'));
        $successStatus = 'category-added';
    } elseif ($action === 'delete') {
        $id = filter_var($postString('id'), FILTER_VALIDATE_INT);
        if ($id === false || $id < 1) {
            $error = 'Invalid product.';
        } else {
            $existingProduct = $products->fetchByIdForManager((int) $id, $userId, $isAdmin);
            if ($existingProduct === null || !$products->delete((int) $id, $userId, $isAdmin)) {
                $error = 'Invalid product.';
            } else {
                removeProductImage($existingProduct['image_path']);
            }
        }
        $successStatus = 'deleted';
    } elseif ($action === 'dismiss_notification') {
        $notificationId = filter_var($postString('notification_id'), FILTER_VALIDATE_INT);
        if (
            $notificationId === false
            || $notificationId < 1
            || !$sellerNotifications->dismiss((int) $notificationId, $userId)
        ) {
            $error = 'That notification could not be dismissed.';
        }
        $successStatus = 'notification-dismissed';
    } else {
        $error = 'Unknown product action.';
    }

    if ($error !== null && $newImagePath !== null) {
        removeProductImage($newImagePath);
    } elseif ($error === null && $newImagePath !== null && $oldImagePath !== null) {
        removeProductImage($oldImagePath);
    }

    if ($error === null) {
        header('Location: products.php?status=' . $successStatus);
        exit();
    }
}

$productRows = $products->fetchForManager($userId, $isAdmin);
$dashboardProductCount = count($productRows);
$dashboardStockCount = 0;
$dashboardLowStockCount = 0;
$dashboardSoldOutCount = 0;
foreach ($productRows as $dashboardRow) {
    $dashboardStockCount += (float) $dashboardRow['quantity'];
    if ((float) $dashboardRow['quantity'] === 0) {
        $dashboardSoldOutCount++;
    } elseif ((float) $dashboardRow['quantity'] <= 5) {
        $dashboardLowStockCount++;
    }
}
$soldOutNotifications = $isAdmin ? [] : $sellerNotifications->fetchUnreadForSeller($userId);
$status = is_string($_GET['status'] ?? null) ? $_GET['status'] : '';
$notices = [
    'added' => 'Product added.',
    'updated' => 'Product updated.',
    'deleted' => 'Product deleted.',
    'notification-dismissed' => 'Notification dismissed.',
    'category-added' => 'Category added.',
];
$notice = $error;
$noticeType = $error !== null || $status === 'deleted' ? 'danger' : 'success';
if ($notice === null && isset($notices[$status])) {
    $notice = $notices[$status];
}

$pageTitle = 'Products | The Local Foods';
include __DIR__ . '/../layout/header.php';
include __DIR__ . '/../layout/topbar.php';
?>

<?php if ($notice !== null) { ?>
    <div class="product-toast-container" aria-live="<?php echo $error !== null ? 'assertive' : 'polite'; ?>" aria-atomic="true">
        <div id="productNotice" class="notice notice-<?php echo $noticeType === 'danger' ? 'danger' : 'success'; ?> product-notice" role="<?php echo $error !== null ? 'alert' : 'status'; ?>">
            <span><?php echo escapeHtml($notice); ?></span>
            <button type="button" class="notice-close" data-notice-close aria-label="Close">&times;</button>
        </div>
    </div>
<?php } ?>

<main class="page-container">
    <a class="button button-outline mb-3" href="shop.php"><span class="button-arrow button-arrow-back" aria-hidden="true">&larr;</span> Back to shop</a>

    <div class="page-heading">
        <div>
            <h1>Products</h1>
            <p class="text-muted"><?php echo $isAdmin ? 'Review and manage products from all sellers.' : 'Manage the products listed by your store.'; ?></p>
        </div>
        <div class="page-heading-actions">
            <?php if ($isAdmin) { ?>
                <button class="button button-outline" type="button" data-dialog-open="addCategoryModal">
                    Add category
                </button>
            <?php } ?>
            <button class="button button-success" type="button" data-dialog-open="addProductModal">
                Add product
            </button>
        </div>
    </div>

    <div class="dashboard-stat-grid">
        <article class="dashboard-stat card">
            <div class="card-content">
                <span>Products</span>
                <strong><?php echo $dashboardProductCount; ?></strong>
            </div>
        </article>
        <article class="dashboard-stat card">
            <div class="card-content">
                <span>Units in stock</span>
                <strong><?php echo $dashboardStockCount; ?></strong>
            </div>
        </article>
        <article class="dashboard-stat card">
            <div class="card-content">
                <span>Low stock</span>
                <strong><?php echo $dashboardLowStockCount; ?></strong>
            </div>
        </article>
        <article class="dashboard-stat dashboard-stat-danger card">
            <div class="card-content">
                <span>Sold out</span>
                <strong><?php echo $dashboardSoldOutCount; ?></strong>
            </div>
        </article>
    </div>

    <?php if ($soldOutNotifications !== []) { ?>
        <section class="card seller-notifications" aria-labelledby="sellerNotificationsTitle">
            <div class="card-header" id="sellerNotificationsTitle">Sales and stock alerts</div>
            <div class="seller-notification-list">
                <?php foreach ($soldOutNotifications as $notification) { ?>
                    <article class="seller-notification">
                        <div>
                            <?php if ($notification['notification_type'] === 'sold_out') { ?>
                                <strong><?php echo escapeHtml($notification['product_name']); ?> sold out</strong>
                                <p>The final item was purchased. Restock it to make it available again.</p>
                            <?php } else { ?>
                                <strong><?php echo (int) $notification['quantity']; ?> × <?php echo escapeHtml($notification['product_name']); ?> sold</strong>
                                <p>Someone purchased this item.</p>
                            <?php } ?>
                            <time datetime="<?php echo escapeHtml($notification['created_at']); ?>">
                                <?php echo escapeHtml($notification['created_at']); ?>
                            </time>
                        </div>
                        <div class="seller-notification-actions">
                            <?php if ($notification['notification_type'] === 'sold_out' && $notification['product_id'] !== null) { ?>
                                <button
                                    class="button button-outline"
                                    type="button"
                                    data-dialog-open="editProductModal-<?php echo (int) $notification['product_id']; ?>">
                                    Restock product
                                </button>
                            <?php } ?>
                            <form method="post" action="products.php">
                                <input type="hidden" name="csrf_token" value="<?php echo escapeHtml(csrfToken()); ?>">
                                <input type="hidden" name="action" value="dismiss_notification">
                                <input type="hidden" name="notification_id" value="<?php echo (int) $notification['id']; ?>">
                                <button class="button button-secondary" type="submit">Dismiss</button>
                            </form>
                        </div>
                    </article>
                <?php } ?>
            </div>
        </section>
    <?php } ?>

    <div class="card">
        <div class="card-header">All products</div>
        <div class="table-wrap">
            <table class="product-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Photo</th>
                        <th>Category</th>
                        <th>Price (PHP)</th>
                        <th>Quantity</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($productRows === []) { ?>
                        <tr>
                            <td colspan="6" class="empty-products">No products yet. Add your first product.</td>
                        </tr>
                    <?php } ?>
                    <?php foreach ($productRows as $row) { ?>
                        <tr>
                            <td><?php echo escapeHtml($row['product']); ?></td>
                            <td><img class="product-thumbnail" src="<?php echo escapeHtml(productImageUrl($row['image_path'])); ?>" alt="<?php echo escapeHtml($row['product']); ?>"></td>
                            <td><?php echo escapeHtml($row['category']); ?></td>
                            <td>₱<?php echo number_format((float) $row['price'], 2); ?></td>
                            <td>
                                <?php if ((float) $row['quantity'] === 0) { ?>
                                    <span class="inventory-status inventory-status-sold-out">
                                        <span aria-hidden="true"></span>
                                        Sold out
                                    </span>
                                <?php } elseif ((float) $row['quantity'] <= 5) { ?>
                                    <span class="inventory-status inventory-status-low">
                                        <span aria-hidden="true"></span>
                                        Low · <?php echo escapeHtml(formatSaleQuantity((float) $row['quantity'], (string) $row['category'])); ?> left
                                    </span>
                                <?php } else { ?>
                                    <span class="inventory-status inventory-status-in-stock">
                                        <span aria-hidden="true"></span>
                                        In stock · <?php echo escapeHtml(formatSaleQuantity((float) $row['quantity'], (string) $row['category'])); ?>
                                    </span>
                                <?php } ?>
                            </td>
                            <td class="action-cell">
                                <button
                                    class="button button-small product-action-edit"
                                    type="button"
                                    data-dialog-open="editProductModal-<?php echo (int) $row['id']; ?>">
                                    Edit
                                </button>
                                <button
                                    class="button button-small product-action-delete"
                                    type="button"
                                    data-dialog-open="deleteProductModal-<?php echo (int) $row['id']; ?>">
                                    Delete
                                </button>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<?php if ($isAdmin) { ?>
    <dialog class="app-dialog" id="addCategoryModal" aria-labelledby="addCategoryTitle">
        <div class="dialog-content">
            <div class="dialog-header">
                <h2 id="addCategoryTitle">Add category</h2>
                <button type="button" class="dialog-close" data-dialog-close aria-label="Close">&times;</button>
            </div>
            <form method="post" action="products.php">
                <div class="dialog-body">
                    <input type="hidden" name="csrf_token" value="<?php echo escapeHtml(csrfToken()); ?>">
                    <input type="hidden" name="action" value="add_category">
                    <div class="form-group">
                        <label for="newProductCategory">Category name</label>
                        <input class="form-input" type="text" id="newProductCategory" name="category"
                            maxlength="100" required>
                    </div>
                </div>
                <div class="dialog-footer">
                    <button class="button button-secondary" type="button" data-dialog-close>Cancel</button>
                    <button class="button button-success" type="submit">Add category</button>
                </div>
            </form>
        </div>
    </dialog>
<?php } ?>

<dialog class="app-dialog add-product-dialog" id="addProductModal" aria-labelledby="addProductTitle">
    <div class="dialog-content">
        <div class="dialog-header add-product-header">
            <div>
                <span class="dialog-eyebrow">Seller inventory</span>
                <h2 id="addProductTitle">Add a new product</h2>
            </div>
            <button type="button" class="dialog-close" data-dialog-close aria-label="Close">&times;</button>
        </div>
        <form method="post" action="products.php" enctype="multipart/form-data">
            <div class="dialog-body add-product-body">
                <input type="hidden" name="csrf_token" value="<?php echo escapeHtml(csrfToken()); ?>">
                <input type="hidden" name="action" value="add">

                <div class="add-product-layout">
                    <section class="add-product-details" aria-label="Product details">
                        <div class="form-section-heading">
                            <span>01</span>
                            <div>
                                <strong>Product details</strong>
                                <small>Give shoppers the essential information.</small>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="addProductName">Product name</label>
                            <input class="form-input" type="text" id="addProductName" name="product"
                                maxlength="150" placeholder="e.g. Fresh vine tomatoes" required>
                        </div>

                        <div class="add-product-field-grid">
                            <div class="form-group">
                                <label for="addProductCategory">Category</label>
                                <div class="category-select-wrap">
                                    <select class="form-input category-select" id="addProductCategory" name="category" required>
                                        <option value="" selected disabled>Choose a category</option>
                                        <?php foreach ($availableCategories as $category) { ?>
                                            <option value="<?php echo escapeHtml($category); ?>"><?php echo escapeHtml($category); ?></option>
                                        <?php } ?>
                                    </select>
                                    <span class="category-select-chevron" aria-hidden="true"></span>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="addProductPrice" id="addProductPriceLabel">Price (₱)</label>
                                <div class="currency-input">
                                    <span>₱</span>
                                    <input class="form-input" type="number" id="addProductPrice" name="price"
                                        min="0" max="99999999.99" step="0.01" placeholder="0.00" required>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="addProductQuantity" id="addProductQuantityLabel">Stock quantity</label>
                            <input class="form-input" type="number" id="addProductQuantity" name="quantity"
                                min="0" step="1" placeholder="0" required>
                            <div class="form-text" id="addProductQuantityHelp">Use whole pieces for non-meat products.</div>
                        </div>
                    </section>

                    <aside class="add-product-media" aria-label="Product image">
                        <div class="form-section-heading">
                            <span>02</span>
                            <div>
                                <strong>Product image</strong>
                                <small>Help it stand out in the shop.</small>
                            </div>
                        </div>

                        <div class="product-upload-zone">
                            <img class="product-upload-preview" id="addProductUploadPreview"
                                alt="New product image preview" hidden>
                            <label class="product-upload-empty" id="addProductUploadEmpty" for="addProductImage">
                                <span class="upload-icon" aria-hidden="true">↑</span>
                                <strong>Upload product photo</strong>
                                <small>JPG, PNG or WebP · up to 5 MB</small>
                            </label>
                            <label class="product-upload-replace" id="addProductUploadReplace"
                                for="addProductImage" hidden>
                                Replace image
                            </label>
                            <input
                                class="product-upload-input"
                                type="file"
                                id="addProductImage"
                                name="image"
                                accept="image/jpeg,image/png,image/webp"
                                data-upload-preview="addProductUploadPreview">
                        </div>
                    </aside>
                </div>

                <section class="add-product-samples" aria-labelledby="addProductSamplesTitle">
                    <div class="form-section-heading">
                        <span>03</span>
                        <div>
                            <strong id="addProductSamplesTitle">Or use a sample image</strong>
                            <small>Optional · use only when you do not have an actual photo.</small>
                        </div>
                    </div>
                    <div class="sample-image-picker" id="addProductSampleImage">
                        <?php foreach ($imageChoices as $choice) { ?>
                            <label class="sample-image-option">
                                <input type="radio" name="sample_image"
                                    value="<?php echo escapeHtml($choice['path']); ?>">
                                <img src="<?php echo escapeHtml(productImageUrl($choice['path'])); ?>"
                                    alt="<?php echo escapeHtml($choice['label']); ?>"
                                    loading="lazy">
                                <span><?php echo escapeHtml($choice['label']); ?></span>
                            </label>
                        <?php } ?>
                    </div>
                </section>
            </div>
            <div class="dialog-footer add-product-footer">
                <button class="button button-secondary" type="button" data-dialog-close>Cancel</button>
                <button class="button button-success" type="submit">
                    <span aria-hidden="true">＋</span>
                    Add product
                </button>
            </div>
        </form>
    </div>
</dialog>

<?php foreach ($productRows as $row) { ?>
    <dialog class="app-dialog" id="editProductModal-<?php echo (int) $row['id']; ?>" aria-labelledby="editProductTitle-<?php echo (int) $row['id']; ?>">
        <div class="dialog-content">
                <div class="dialog-header">
                    <h2 id="editProductTitle-<?php echo (int) $row['id']; ?>">Edit product</h2>
                    <button type="button" class="dialog-close" data-dialog-close aria-label="Close">&times;</button>
                </div>
                <form method="post" action="products.php" enctype="multipart/form-data">
                    <div class="dialog-body">
                        <input type="hidden" name="csrf_token" value="<?php echo escapeHtml(csrfToken()); ?>">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="id" value="<?php echo (int) $row['id']; ?>">
                        <div class="form-group">
                            <label for="editProductName-<?php echo (int) $row['id']; ?>">Product name</label>
                            <input class="form-input" type="text" id="editProductName-<?php echo (int) $row['id']; ?>"
                                name="product" maxlength="150" value="<?php echo escapeHtml($row['product']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="editProductCategory-<?php echo (int) $row['id']; ?>">Category</label>
                            <div class="category-select-wrap">
                                <select class="form-input category-select" id="editProductCategory-<?php echo (int) $row['id']; ?>"
                                    name="category" required>
                                    <?php if (!in_array($row['category'], $availableCategories, true)) { ?>
                                        <option value="<?php echo escapeHtml($row['category']); ?>" selected>
                                            <?php echo escapeHtml($row['category']); ?> (current)
                                        </option>
                                    <?php } ?>
                                    <?php foreach ($availableCategories as $category) { ?>
                                        <option value="<?php echo escapeHtml($category); ?>"
                                            <?php echo $category === $row['category'] ? 'selected' : ''; ?>>
                                            <?php echo escapeHtml($category); ?>
                                        </option>
                                    <?php } ?>
                                </select>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="editProductPrice-<?php echo (int) $row['id']; ?>">Price (₱)</label>
                            <input class="form-input" type="number" id="editProductPrice-<?php echo (int) $row['id']; ?>"
                                name="price" min="0" max="99999999.99" step="0.01"
                                value="<?php echo escapeHtml($row['price']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="editProductQuantity-<?php echo (int) $row['id']; ?>">
                                <?php echo in_array(strtolower($row['category']), ['meat', 'seafood', 'vegetables', 'fruits'], true) ? 'Stock in kilograms' : 'Quantity'; ?>
                            </label>
                            <input class="form-input" type="number" id="editProductQuantity-<?php echo (int) $row['id']; ?>"
                                name="quantity" min="0"
                                step="<?php echo in_array(strtolower($row['category']), ['meat', 'seafood', 'vegetables', 'fruits'], true) ? '0.25' : '1'; ?>"
                                value="<?php echo escapeHtml(number_format((float) $row['quantity'], in_array(strtolower($row['category']), ['meat', 'seafood', 'vegetables', 'fruits'], true) ? 2 : 0, '.', '')); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="editProductImage-<?php echo (int) $row['id']; ?>">Upload the actual product image</label>
                            <input
                                class="form-input"
                                type="file"
                                id="editProductImage-<?php echo (int) $row['id']; ?>"
                                name="image"
                                accept="image/jpeg,image/png,image/webp"
                                data-upload-preview="editProductUploadPreview-<?php echo (int) $row['id']; ?>">
                            <?php if ($row['image_path']) { ?>
                                <img class="product-upload-preview" id="editProductUploadPreview-<?php echo (int) $row['id']; ?>"
                                    src="<?php echo escapeHtml(productImageUrl($row['image_path'])); ?>"
                                    alt="<?php echo escapeHtml($row['product']); ?>">
                            <?php } else { ?>
                                <img class="product-upload-preview" id="editProductUploadPreview-<?php echo (int) $row['id']; ?>"
                                    alt="New product image preview" hidden>
                            <?php } ?>
                            <div class="form-text">Recommended. JPG, PNG, or WebP, up to 5 MB.</div>
                        </div>
                        <div class="form-group">
                            <label>Optional replacement sample image</label>
                            <div class="sample-image-picker" id="editProductSampleImage-<?php echo (int) $row['id']; ?>">
                                <label class="sample-image-option sample-image-option-none">
                                    <input type="radio" name="sample_image" value="" checked>
                                    <span class="sample-image-none">Keep current</span>
                                </label>
                                <?php foreach ($imageChoices as $choice) { ?>
                                    <label class="sample-image-option">
                                        <input type="radio" name="sample_image"
                                            value="<?php echo escapeHtml($choice['path']); ?>">
                                        <img src="<?php echo escapeHtml(productImageUrl($choice['path'])); ?>"
                                            alt="<?php echo escapeHtml($choice['label']); ?>"
                                            loading="lazy">
                                        <span><?php echo escapeHtml($choice['label']); ?></span>
                                    </label>
                                <?php } ?>
                            </div>
                            <div class="form-text">Leave blank to keep the current image.</div>
                        </div>
                    </div>
                    <div class="dialog-footer">
                        <button class="button button-secondary" type="button" data-dialog-close>Cancel</button>
                        <button class="button button-success" type="submit">Save changes</button>
                    </div>
                </form>
        </div>
    </dialog>

    <dialog class="app-dialog" id="deleteProductModal-<?php echo (int) $row['id']; ?>" aria-labelledby="deleteProductTitle-<?php echo (int) $row['id']; ?>">
        <div class="dialog-content">
                <div class="dialog-header">
                    <h2 id="deleteProductTitle-<?php echo (int) $row['id']; ?>">Delete product?</h2>
                    <button type="button" class="dialog-close" data-dialog-close aria-label="Close">&times;</button>
                </div>
                <div class="dialog-body">
                    Delete <strong><?php echo escapeHtml($row['product']); ?></strong> from the inventory?
                </div>
                <form method="post" action="products.php">
                    <div class="dialog-footer">
                        <input type="hidden" name="csrf_token" value="<?php echo escapeHtml(csrfToken()); ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?php echo (int) $row['id']; ?>">
                        <button class="button button-secondary" type="button" data-dialog-close>Cancel</button>
                        <button class="button button-danger" type="submit">Delete product</button>
                    </div>
                </form>
        </div>
    </dialog>
<?php } ?>

<?php include __DIR__ . '/../layout/footer.php'; ?>
