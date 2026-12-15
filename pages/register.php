<?php

require_once __DIR__ . '/../functions/User.php';
require_once __DIR__ . '/../functions/helpers.php';
require_once __DIR__ . '/../functions/auth.php';

$user = new User();
$username = '';
$email = '';
$error = null;
$returnTo = authReturnPath();
$returnQuery = $returnTo === 'home.php'
    ? ''
    : '?' . http_build_query(['return_to' => $returnTo]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = is_string($_POST['username'] ?? null) ? $_POST['username'] : '';
    $email = is_string($_POST['email'] ?? null) ? $_POST['email'] : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $confirmPassword = is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '';

    if ($password !== $confirmPassword) {
        $error = 'Password confirmation does not match.';
    } else {
        $error = $user->register($username, $email, $password);
    }

    if ($error === null) {
        $loginUrl = 'login.php?registered=1';
        if ($returnTo !== 'home.php') {
            $loginUrl .= '&' . http_build_query(['return_to' => $returnTo]);
        }
        header('Location: ' . $loginUrl);
        exit();
    }
}

$pageTitle = 'Create account | The Local Foods';
include __DIR__ . '/../layout/header.php';
include __DIR__ . '/../layout/topbar.php';
?>

<main class="auth-hero">
    <div class="auth-inner">
            <section class="auth-card-wrap">
                <div class="card auth-card">
                    <div class="card-content">
                        <h1>Create an account</h1>
                        <p class="text-muted">Create an account to shop and place orders. You can apply to sell after signing up.</p>

                        <?php if ($error !== null) { ?>
                            <div class="notice notice-danger" role="alert"><?php echo escapeHtml($error); ?></div>
                        <?php } ?>

                        <form method="post" action="register.php<?php echo escapeHtml($returnQuery); ?>">
                            <div class="form-group">
                                <label for="username">Username</label>
                                <input class="form-input" type="text" id="username" name="username" maxlength="50"
                                    value="<?php echo escapeHtml($username); ?>" autocomplete="username" required>
                            </div>
                            <div class="form-group">
                                <label for="email">Email</label>
                                <input class="form-input" type="email" id="email" name="email" maxlength="254"
                                    value="<?php echo escapeHtml($email); ?>" autocomplete="email" required>
                            </div>
                            <div class="form-group">
                                <label for="password">Password</label>
                                <input class="form-input" type="password" id="password" name="password"
                                    minlength="8" autocomplete="new-password" required>
                                <div class="form-text">Password must be at least 8 characters.</div>
                            </div>
                            <div class="form-group">
                                <label for="confirmPassword">Confirm password</label>
                                <input class="form-input" type="password" id="confirmPassword" name="confirm_password"
                                    minlength="8" autocomplete="new-password" required>
                            </div>
                            <button class="button button-success" type="submit">Create account</button>
                        </form>

                        <p class="auth-switch">Already have an account? <a href="login.php<?php echo escapeHtml($returnQuery); ?>">Login</a></p>
                    </div>
                </div>
            </section>
    </div>
</main>

<?php include __DIR__ . '/../layout/footer.php'; ?>
