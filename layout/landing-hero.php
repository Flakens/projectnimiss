<?php
// Landing page hero (pages/index.php). Expects $landingCategories (array of category names) from the page.
$landingHeroCategories = $landingCategories ?? [];
$landingHeroCollage = [
    ['../assets/img/product-gallery/mangoes.jpg', 'landing-collage-a'],
    ['../assets/img/product-gallery/pandesal.jpg', 'landing-collage-b'],
    ['../assets/img/product-gallery/fish.jpg', 'landing-collage-c'],
];
?>
<section class="landing-hero" aria-labelledby="landingHeroTitle">
    <img class="landing-hero-photo"
        src="<?php echo escapeHtml(productImageUrl('../assets/img/produce-background.jpg')); ?>"
        alt="" width="1600" height="1200" fetchpriority="high">

    <div class="landing-container landing-hero-inner">
        <div class="landing-hero-copy">
            <p class="landing-hero-eyebrow">
                <span class="landing-hero-dot" aria-hidden="true"></span>
                Fresh food from local sellers
            </p>
            <h1 class="landing-hero-title" id="landingHeroTitle">
                Fresh picks.
                <span class="landing-hero-accent">For every table.</span>
            </h1>
            <p class="landing-hero-lead">Shop meat, seafood, vegetables, fruit, bread and more from local sellers, and have your order delivered to your door.</p>

            <div class="landing-hero-actions">
                <a class="button button-success button-large" href="shop.php">
                    Start shopping <span class="button-arrow button-arrow-forward" aria-hidden="true">&rarr;</span>
                </a>
                <a class="button button-outline button-large landing-hero-secondary" href="register.php">Create an account</a>
            </div>

            <?php if ($landingHeroCategories !== []) { ?>
                <nav class="landing-hero-chips" aria-label="Popular categories">
                    <ul>
                        <?php foreach ($landingHeroCategories as $landingHeroCategory) { ?>
                            <li>
                                <a class="landing-chip" href="<?php echo escapeHtml('shop.php?' . http_build_query(['category' => $landingHeroCategory])); ?>">
                                    <?php echo escapeHtml($landingHeroCategory); ?>
                                </a>
                            </li>
                        <?php } ?>
                    </ul>
                </nav>
            <?php } ?>

            <ul class="landing-hero-facts">
                <li>
                    <svg viewBox="0 0 20 20" width="18" height="18" aria-hidden="true" focusable="false"><path d="M4 10.5 8 14l8-8.5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    Cash on delivery
                </li>
                <li>
                    <svg viewBox="0 0 20 20" width="18" height="18" aria-hidden="true" focusable="false"><path d="M4 10.5 8 14l8-8.5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    Buy by the kilo or by the piece
                </li>
                <li>
                    <svg viewBox="0 0 20 20" width="18" height="18" aria-hidden="true" focusable="false"><path d="M4 10.5 8 14l8-8.5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    Browse without signing up
                </li>
            </ul>
        </div>

        <div class="landing-collage" aria-hidden="true">
            <?php foreach ($landingHeroCollage as [$landingCollagePhoto, $landingCollageClass]) { ?>
                <div class="landing-collage-card <?php echo escapeHtml($landingCollageClass); ?>">
                    <img src="<?php echo escapeHtml(productImageUrl($landingCollagePhoto)); ?>" alt="" width="480" height="360">
                </div>
            <?php } ?>
        </div>
    </div>
</section>
