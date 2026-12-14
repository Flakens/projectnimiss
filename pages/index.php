<?php

require_once __DIR__ . '/../functions/auth.php';
if (isLoggedIn()) {
    header('Location: home.php');
    exit();
}

$pageTitle = 'The Local Foods';
include __DIR__ . '/../layout/header.php';
include __DIR__ . '/../layout/topbar.php';
include __DIR__ . '/../layout/landing-hero.php';
?>

<section class="features-section" aria-labelledby="index-features-title">
    <div class="section-heading">
        <h2 id="index-features-title">A fresher way to shop</h2>
        <p class="text-muted">Discover local food, choose your quantities, and place an order from your cart.</p>
    </div>
    <div class="feature-grid">
        <article class="card">
            <div class="card-content">
                <h3>Shop fresh food</h3>
                <p>Explore product photos, prices, and live stock from local sellers.</p>
            </div>
        </article>
        <article class="card">
            <div class="card-content">
                <h3>Easy ordering</h3>
                <p>Add what you need to your cart and place your order in a few steps.</p>
            </div>
        </article>
        <article class="card">
            <div class="card-content">
                <h3>Sell with us</h3>
                <p>Apply to become a seller and share your products with local shoppers.</p>
            </div>
        </article>
    </div>
</section>

<?php include __DIR__ . '/../layout/footer.php'; ?>
