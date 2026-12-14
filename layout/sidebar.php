<?php $sidebarCurrentPage = basename($_SERVER['PHP_SELF']); ?>

<div class="app-nav-menu" id="appSidebar" aria-labelledby="appNavigationToggle" hidden>
    <nav aria-label="Main navigation">
        <div class="app-nav-title">The Local Foods</div>
        <a class="menu-item <?php echo $sidebarCurrentPage === 'home.php' ? 'active' : ''; ?>"
            href="home.php">Home</a>
        <a class="menu-item <?php echo $sidebarCurrentPage === 'shop.php' ? 'active' : ''; ?>"
            href="shop.php">Shop</a>
        <a class="menu-item <?php echo $sidebarCurrentPage === 'profile.php' ? 'active' : ''; ?>"
            href="profile.php">My account</a>
        <a class="menu-item <?php echo $sidebarCurrentPage === 'orders.php' ? 'active' : ''; ?>"
            href="orders.php">Order history</a>
        <?php if ($canManageProducts) { ?>
            <a class="menu-item <?php echo $sidebarCurrentPage === 'products.php' ? 'active' : ''; ?>"
                href="products.php">
                <span>Products</span>
                <?php if (!$isAdmin && $sellerNotificationCount > 0) { ?>
                    <span class="nav-notification-count"><?php echo $sellerNotificationCount > 99 ? '99+' : $sellerNotificationCount; ?></span>
                <?php } ?>
            </a>
        <?php } else { ?>
            <a class="menu-item <?php echo $sidebarCurrentPage === 'seller.php' ? 'active' : ''; ?>"
                href="seller.php">Apply to sell</a>
        <?php } ?>
        <?php if ($isAdmin) { ?>
            <a class="menu-item <?php echo $sidebarCurrentPage === 'admin-users.php' ? 'active' : ''; ?>"
                href="admin-users.php">Registered users</a>
            <a class="menu-item <?php echo $sidebarCurrentPage === 'seller-applications.php' ? 'active' : ''; ?>"
                href="seller-applications.php">Seller applications</a>
        <?php } ?>
    </nav>
</div>
