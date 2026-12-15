<?php

require_once __DIR__ . '/../functions/auth.php';
if (isLoggedIn()) {
    header('Location: home.php');
    exit();
}

require_once __DIR__ . '/../functions/helpers.php';
require_once __DIR__ . '/../functions/Product.php';

// Categories that currently have products in stock, so every link leads somewhere.
$landingCategories = (new Product())->fetchCategories(true);

// Gallery photo for each known category. Categories without a mapped photo get an illustrated tile.
$landingCategoryPhotos = [
    'bakery' => '../assets/img/product-gallery/pandesal.jpg',
    'dairy & eggs' => '../assets/img/product-gallery/eggs.jpg',
    'fruits' => '../assets/img/product-gallery/mangoes.jpg',
    'meat' => '../assets/img/product-gallery/beef-steak.jpg',
    'fruit mix' => '../assets/img/product-gallery/fruit-mix.jpg',
    'juice' => '../assets/img/product-gallery/orange-juice.jpg',
    'seafood' => '../assets/img/product-gallery/shrimp.jpg',
    'vegetables' => '../assets/img/product-gallery/tomatoes.jpg',
];

$pageTitle = 'The Local Foods | Fresh food from local sellers';
$pageStyles = ['landing.css'];
include __DIR__ . '/../layout/header.php';
include __DIR__ . '/../layout/topbar.php';
?>

<main class="landing">
    <?php include __DIR__ . '/../layout/landing-hero.php'; ?>

    <?php if ($landingCategories !== []) { ?>
        <section class="landing-section" aria-labelledby="landingCategoriesTitle">
            <div class="landing-container">
                <header class="landing-section-head">
                    <div>
                        <p class="landing-kicker">Shop by category</p>
                        <h2 class="landing-section-title" id="landingCategoriesTitle">What are you cooking today?</h2>
                    </div>
                    <a class="landing-text-link" href="shop.php">
                        See all products <span class="landing-arrow" aria-hidden="true">&rarr;</span>
                    </a>
                </header>

                <ul class="landing-category-grid">
                    <?php foreach ($landingCategories as $landingCategory) {
                        $landingCategoryKey = strtolower(trim((string) $landingCategory));
                        $landingCategoryPhoto = $landingCategoryPhotos[$landingCategoryKey] ?? null;
                        $landingCategoryUrl = 'shop.php?' . http_build_query(['category' => $landingCategory]);
                        $landingCategoryUnit = productSaleUnit((string) $landingCategory) === 'kg' ? 'Sold per kg' : 'Sold per piece';
                        ?>
                        <li>
                            <a class="landing-category-tile<?php echo $landingCategoryPhoto === null ? ' landing-category-tile-plain' : ''; ?>"
                                href="<?php echo escapeHtml($landingCategoryUrl); ?>">
                                <?php if ($landingCategoryPhoto !== null) { ?>
                                    <img class="landing-category-photo"
                                        src="<?php echo escapeHtml(productImageUrl($landingCategoryPhoto)); ?>"
                                        alt="" width="480" height="360">
                                <?php } else { ?>
                                    <svg class="landing-category-icon" viewBox="0 0 48 48" width="56" height="56" aria-hidden="true" focusable="false">
                                        <path d="M8 26h32a16 16 0 0 1-32 0Z" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linejoin="round"/>
                                        <path d="M5 26h38M19 42h10" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/>
                                        <path d="M18 19c-2-3 2-5 0-8M24 19c-2-3 2-5 0-8M30 19c-2-3 2-5 0-8" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/>
                                    </svg>
                                <?php } ?>
                                <span class="landing-category-body">
                                    <span class="landing-category-name"><?php echo escapeHtml($landingCategory); ?></span>
                                    <span class="landing-category-unit"><?php echo escapeHtml($landingCategoryUnit); ?></span>
                                </span>
                            </a>
                        </li>
                    <?php } ?>
                </ul>
            </div>
        </section>
    <?php } ?>

    <section class="landing-section landing-section-steps" aria-labelledby="landingStepsTitle">
        <div class="landing-container">
            <header class="landing-section-head landing-section-head-center">
                <div>
                    <p class="landing-kicker">How it works</p>
                    <h2 class="landing-section-title" id="landingStepsTitle">Your order in three simple steps</h2>
                </div>
            </header>

            <ol class="landing-steps">
                <li class="landing-step">
                    <span class="landing-step-number" aria-hidden="true">1</span>
                    <h3>Browse fresh products</h3>
                    <p>Look through photos, prices and current stock from local sellers. You can browse before you sign up.</p>
                </li>
                <li class="landing-step">
                    <span class="landing-step-number" aria-hidden="true">2</span>
                    <h3>Choose your quantity</h3>
                    <p>Meat, seafood, vegetables and fruit are sold by weight in 0.25&nbsp;kg steps. Everything else is sold per piece.</p>
                </li>
                <li class="landing-step">
                    <span class="landing-step-number" aria-hidden="true">3</span>
                    <h3>Check out</h3>
                    <p>Add your delivery details and place your order. Pay cash on delivery, and follow your order until it is delivered.</p>
                </li>
            </ol>
        </div>
    </section>

    <section class="landing-section landing-section-sell" aria-labelledby="landingSellTitle">
        <div class="landing-container">
            <div class="landing-sell">
                <div class="landing-sell-copy">
                    <p class="landing-kicker">Sell with us</p>
                    <h2 class="landing-section-title" id="landingSellTitle">Grow, bake or catch something good?</h2>
                    <p class="landing-sell-text">Create an account, then apply to sell from your account. Once you are approved, you can list your products for local shoppers.</p>
                </div>
                <div class="landing-sell-actions">
                    <a class="button button-success button-large" href="register.php">Create an account</a>
                    <a class="landing-text-link" href="login.php">
                        Already have one? Log in <span class="landing-arrow" aria-hidden="true">&rarr;</span>
                    </a>
                </div>
            </div>
        </div>
    </section>
</main>

<?php include __DIR__ . '/../layout/footer.php'; ?>
