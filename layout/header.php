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

    <link rel="stylesheet" href="../assets/app.css?v=30">
</head>
<body>
