<?php

require_once __DIR__ . '/../functions/User.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrfToken();
    $user = new User();
    $user->logout();
}

header('Location: index.php');
exit();
