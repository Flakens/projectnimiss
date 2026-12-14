<?php

require_once __DIR__ . '/../functions/auth.php';
requireLogin();

$pageTitle = 'Home | The Local Foods';
include __DIR__ . '/../layout/header.php';
include __DIR__ . '/../layout/topbar.php';
include __DIR__ . '/../layout/landing-hero.php';
include __DIR__ . '/../layout/footer.php';