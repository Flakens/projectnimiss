<?php

require_once __DIR__ . '/../functions/auth.php';
require_once __DIR__ . '/../functions/helpers.php';
require_once __DIR__ . '/../functions/SellerApplication.php';
requireAdmin();

$applications = new SellerApplication();
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrfToken();
    $applicationId = filter_var($_POST['application_id'] ?? null, FILTER_VALIDATE_INT);
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';

    if ($applicationId === false || $applicationId < 1 || !in_array($action, ['approve', 'reject'], true)) {
        $error = 'Invalid seller application action.';
    } else {
        $error = $applications->review(
            (int) $applicationId,
            (int) $_SESSION['user_id'],
            $action === 'approve'
        );
    }

    if ($error === null) {
        $status = $action === 'approve' ? 'approved' : 'rejected';
        header('Location: seller-applications.php?status=' . $status);
        exit();
    }
}

$pendingApplications = $applications->fetchPending();
$pageTitle = 'Seller applications | The Local Foods';
include __DIR__ . '/../layout/header.php';
include __DIR__ . '/../layout/topbar.php';
?>

<main class="page-container">
    <h1>Seller applications</h1>
    <p class="text-muted">Review applications before granting seller access.</p>

    <?php if ($error !== null) { ?>
        <div class="notice notice-danger" role="alert"><?php echo escapeHtml($error); ?></div>
    <?php } elseif (($_GET['status'] ?? '') === 'approved') { ?>
        <div class="notice notice-success" role="status">Seller application approved.</div>
    <?php } elseif (($_GET['status'] ?? '') === 'rejected') { ?>
        <div class="notice notice-success" role="status">Seller application rejected.</div>
    <?php } ?>

    <?php if ($pendingApplications === []) { ?>
        <div class="card empty-shop">
            <h2>No pending applications</h2>
        </div>
    <?php } else { ?>
        <div class="seller-application-list">
            <?php foreach ($pendingApplications as $application) { ?>
                <article class="card seller-application-card">
                    <div class="card-content">
                        <h2><?php echo escapeHtml($application['store_name']); ?></h2>
                        <p class="text-muted">
                            Applicant: <?php echo escapeHtml($application['username']); ?>
                            (<?php echo escapeHtml($application['email']); ?>)
                        </p>
                        <p><?php echo nl2br(escapeHtml($application['description'])); ?></p>
                        <small class="text-muted">Submitted <?php echo escapeHtml($application['created_at']); ?></small>
                        <div class="seller-review-actions">
                            <form method="post" action="seller-applications.php">
                                <input type="hidden" name="csrf_token" value="<?php echo escapeHtml(csrfToken()); ?>">
                                <input type="hidden" name="application_id" value="<?php echo (int) $application['id']; ?>">
                                <button class="button button-success" type="submit" name="action" value="approve">Approve seller</button>
                            </form>
                            <form method="post" action="seller-applications.php">
                                <input type="hidden" name="csrf_token" value="<?php echo escapeHtml(csrfToken()); ?>">
                                <input type="hidden" name="application_id" value="<?php echo (int) $application['id']; ?>">
                                <button class="button button-danger" type="submit" name="action" value="reject">Reject</button>
                            </form>
                        </div>
                    </div>
                </article>
            <?php } ?>
        </div>
    <?php } ?>
</main>

<?php include __DIR__ . '/../layout/footer.php'; ?>
