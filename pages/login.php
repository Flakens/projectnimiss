<?php

require_once __DIR__ . '/../functions/User.php';
require_once __DIR__ . '/../functions/helpers.php';
require_once __DIR__ . '/../functions/auth.php';

$user = new User();
$identity = '';
$error = null;
$returnTo = authReturnPath();
$returnQuery = $returnTo === 'home.php'
    ? ''
    : '?' . http_build_query(['return_to' => $returnTo]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identity = is_string($_POST['identity'] ?? null) ? trim($_POST['identity']) : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    $error = $user->login($identity, $password);

    if ($error === null) {
        header('Location: ' . $returnTo);
        exit();
    }
}

$pageTitle = 'Login | The Local Foods';
include __DIR__ . '/../layout/header.php';
include __DIR__ . '/../layout/topbar.php';
?>

<main class="auth-hero">
    <div class="auth-inner">
            <section class="auth-card-wrap">
                <div class="card auth-card">
                    <div class="card-content">
                        <h1>Login</h1>
                        <p class="text-muted">Sign in to continue shopping or manage your store.</p>

                        <?php if (($_GET['registered'] ?? '') === '1') { ?>
                            <div class="notice notice-success" role="status">Account created. You can sign in now.</div>
                        <?php } ?>
                        <?php if ($error !== null) { ?>
                            <div class="notice notice-danger" role="alert"><?php echo escapeHtml($error); ?></div>
                        <?php } ?>

                        <form method="post" action="login.php<?php echo escapeHtml($returnQuery); ?>">
                            <div class="form-group">
                                <label for="identity">Username or email</label>
                                <input class="form-input" type="text" id="identity" name="identity"
                                    value="<?php echo escapeHtml($identity); ?>" autocomplete="username" required>
                            </div>
                            <div class="form-group">
                                <label for="password">Password</label>
                                <input class="form-input" type="password" id="password" name="password"
                                    autocomplete="current-password" required>
                            </div>
                            <button class="button button-success" type="submit">Login</button>
                        </form>

                        <p class="auth-switch">Don't have an account? <a href="register.php<?php echo escapeHtml($returnQuery); ?>">Register</a></p>
                    </div>
                </div>
            </section>
    </div>
</main>

<?php include __DIR__ . '/../layout/footer.php'; ?>
