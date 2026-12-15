<?php

require_once __DIR__ . '/../functions/auth.php';
require_once __DIR__ . '/../functions/helpers.php';
require_once __DIR__ . '/../functions/User.php';
requireLogin();

$users = new User();
$userId = (int) $_SESSION['user_id'];
$profile = $users->fetchProfile($userId);
$error = null;
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrfToken();
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';

    if ($action === 'profile') {
        $username = is_string($_POST['username'] ?? null) ? $_POST['username'] : '';
        $email = is_string($_POST['email'] ?? null) ? $_POST['email'] : '';
        $fullName = is_string($_POST['full_name'] ?? null) ? $_POST['full_name'] : '';
        $phone = is_string($_POST['phone'] ?? null) ? $_POST['phone'] : '';
        $deliveryAddress = is_string($_POST['delivery_address'] ?? null) ? $_POST['delivery_address'] : '';
        $error = $users->updateProfile($userId, $username, $email, $fullName, $phone, $deliveryAddress);
        if ($error === null) {
            $success = 'Profile updated.';
            $profile = $users->fetchProfile($userId);
            $returnTo = is_string($_POST['return_to'] ?? null) ? $_POST['return_to'] : '';
            if ($returnTo === 'cart.php') {
                header('Location: cart.php');
                exit();
            }
        }
    } elseif ($action === 'password') {
        $currentPassword = is_string($_POST['current_password'] ?? null) ? $_POST['current_password'] : '';
        $newPassword = is_string($_POST['new_password'] ?? null) ? $_POST['new_password'] : '';
        $confirmPassword = is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '';
        if ($newPassword !== $confirmPassword) {
            $error = 'New password confirmation does not match.';
        } else {
            $error = $users->changePassword($userId, $currentPassword, $newPassword);
            if ($error === null) {
                $success = 'Password changed.';
            }
        }
    } else {
        $error = 'Unknown account action.';
    }
}

$profile = $profile ?: [
    'username' => currentUsername() ?: '',
    'full_name' => '',
    'email' => '',
    'phone' => '',
    'delivery_address' => '',
    'role' => currentUserRole() ?: 'customer',
];
$pageTitle = 'My account | The Local Foods';
include __DIR__ . '/../layout/header.php';
include __DIR__ . '/../layout/topbar.php';
?>

<main class="page-container profile-page">
    <div class="page-heading">
        <div>
            <h1>My account</h1>
            <p class="text-muted">Manage your profile and password.</p>
        </div>
        <span class="user-role-badge user-role-<?php echo escapeHtml($profile['role']); ?>">
            <?php echo escapeHtml($profile['role'] === 'customer' ? 'Buyer' : ucfirst($profile['role'])); ?>
        </span>
    </div>

    <?php if ($error !== null) { ?>
        <div class="notice notice-danger" role="alert"><?php echo escapeHtml($error); ?></div>
    <?php } elseif ($success !== null) { ?>
        <div class="notice notice-success" role="status"><?php echo escapeHtml($success); ?></div>
    <?php } ?>

    <div class="profile-layout">
        <section class="card">
            <div class="card-content">
                <h2>Profile</h2>
                <form method="post" action="profile.php">
                    <input type="hidden" name="csrf_token" value="<?php echo escapeHtml(csrfToken()); ?>">
                    <input type="hidden" name="action" value="profile">
                    <?php if (($_GET['return_to'] ?? '') === 'cart.php') { ?>
                        <input type="hidden" name="return_to" value="cart.php">
                    <?php } ?>
                    <div class="form-group">
                        <label for="profileUsername">Username</label>
                        <input class="form-input" id="profileUsername" name="username" maxlength="50"
                            value="<?php echo escapeHtml($profile['username']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="profileEmail">Email</label>
                        <input class="form-input" id="profileEmail" name="email" type="email" maxlength="254"
                            value="<?php echo escapeHtml($profile['email']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="profileFullName">Full name</label>
                        <input class="form-input" id="profileFullName" name="full_name" maxlength="150"
                            autocomplete="name" value="<?php echo escapeHtml($profile['full_name'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="profilePhone">Phone number</label>
                        <input class="form-input" id="profilePhone" name="phone" maxlength="30"
                            autocomplete="tel" value="<?php echo escapeHtml($profile['phone'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="profileAddress">Delivery address</label>
                        <textarea class="form-input" id="profileAddress" name="delivery_address" rows="3"
                            maxlength="2000" autocomplete="street-address" required><?php echo escapeHtml($profile['delivery_address'] ?? ''); ?></textarea>
                    </div>
                    <button class="button button-success" type="submit">Save profile</button>
                </form>
            </div>
        </section>

        <section class="card">
            <div class="card-content">
                <h2>Change password</h2>
                <form method="post" action="profile.php">
                    <input type="hidden" name="csrf_token" value="<?php echo escapeHtml(csrfToken()); ?>">
                    <input type="hidden" name="action" value="password">
                    <div class="form-group">
                        <label for="currentPassword">Current password</label>
                        <input class="form-input" id="currentPassword" name="current_password" type="password" autocomplete="current-password" required>
                    </div>
                    <div class="form-group">
                        <label for="newPassword">New password</label>
                        <input class="form-input" id="newPassword" name="new_password" type="password" minlength="8" autocomplete="new-password" required>
                    </div>
                    <div class="form-group">
                        <label for="confirmPassword">Confirm new password</label>
                        <input class="form-input" id="confirmPassword" name="confirm_password" type="password" minlength="8" autocomplete="new-password" required>
                    </div>
                    <button class="button button-outline" type="submit">Change password</button>
                </form>
            </div>
        </section>
    </div>
</main>

<?php include __DIR__ . '/../layout/footer.php'; ?>
