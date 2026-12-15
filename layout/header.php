<?php

require_once __DIR__ . '/../functions/helpers.php';
$pageTitle = $pageTitle ?? 'The Local Foods';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo escapeHtml($pageTitle); ?></title>

    <link rel="stylesheet" href="../assets/app.css?v=44">
    <?php
    // Optional page-specific stylesheets from assets/css/, e.g. $pageStyles = ['landing.css'];
    // Each is versioned by its last-modified time so browsers never show a stale copy.
    foreach ($pageStyles ?? [] as $pageStyle) {
        $pageStyleFile = __DIR__ . '/../assets/css/' . basename((string) $pageStyle);
        if (is_file($pageStyleFile)) { ?>
    <link rel="stylesheet" href="../assets/css/<?php echo escapeHtml(basename((string) $pageStyle)); ?>?v=<?php echo filemtime($pageStyleFile); ?>">
    <?php }
    } ?>
</head>
<body>
