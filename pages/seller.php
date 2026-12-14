<?php

require_once __DIR__ . '/../functions/helpers.php';
require_once __DIR__ . '/../functions/auth.php';
require_once __DIR__ . '/../functions/SellerApplication.php';
requireLogin();

$applicationService = new SellerApplication();
$userId = (int) $_SESSION['user_id'];
$role = currentUserRole();
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $role === 'customer') {
    requireValidCsrfToken();
    $storeName = is_string($_POST['store_name'] ?? null) ? $_POST['store_name'] : '';
    $description = is_string($_POST['description'] ?? null) ? $_POST['description'] : '';
    $error = $applicationService->submit($userId, $storeName, $description);

    if ($error === null) {
        header('Location: seller.php?status=submitted');
        exit();
    }
}

$application = $applicationService->latestForUser($userId);
$submitted = ($_GET['status'] ?? '') === 'submitted';
$pageTitle = 'Sell on The Local Foods';
include __DIR__ . '/../layout/header.php';
include __DIR__ . '/../layout/topbar.php';
?>

<main class="page-container auth-inner">
    <section class="card">
        <div class="card-content">
            <?php if ($role === 'seller' || $role === 'admin') { ?>
                <h1>You can sell on The Local Foods</h1>
                <p class="text-muted">Manage your products and inventory from your seller page.</p>
                <a class="button button-success" href="products.php">Manage products</a>
            <?php } elseif ($application !== null && $application['status'] === 'pending') { ?>
                <h1>Application under review</h1>
                <p>Seller application for <strong><?php echo escapeHtml($application['store_name']); ?></strong>
                    submitted <?php echo escapeHtml($application['created_at']); ?>.</p>
                <p class="text-muted">An admin will review your application. You can manage products after approval.</p>
                <a class="button button-outline" href="shop.php">Back to shop</a>
            <?php } else { ?>
                <h1>Apply to become a seller</h1>
                <p class="text-muted">Tell us about your store. An admin must approve your application before you can list products.</p>

                <?php if ($submitted) { ?>
                    <div class="notice notice-success" role="status">Your application was submitted for review.</div>
                <?php } ?>
                <?php if ($application !== null && $application['status'] === 'rejected') { ?>
                    <div class="notice notice-danger" role="status">Your previous application was not approved. You may submit a new application.</div>
                <?php } ?>
                <?php if ($error !== null) { ?>
                    <div class="notice notice-danger" role="alert"><?php echo escapeHtml($error); ?></div>
                <?php } ?>

                <form method="post" action="seller.php">
                    <input type="hidden" name="csrf_token" value="<?php echo escapeHtml(csrfToken()); ?>">
                    <div class="form-group">
                        <label for="storeName">Store name</label>
                        <input class="form-input" type="text" id="storeName" name="store_name" maxlength="100" required>
                    </div>
                    <div class="form-group">
                        <label for="storeDescription">What will you sell?</label>
                        <textarea class="form-input" id="storeDescription" name="description" rows="5" maxlength="2000" required></textarea>
                    </div>
                    <button class="button button-success" type="submit">Submit application</button>
                </form>
            <?php } ?>
        </div>
    </section>
</main>

<?php include __DIR__ . '/../layout/footer.php'; ?>
