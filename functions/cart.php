<?php

require_once __DIR__ . '/auth.php';
startAppSession();

function getCart(): array
{
    $cart = $_SESSION['cart'] ?? [];
    if (!is_array($cart)) {
        return [];
    }

    $validCart = [];
    foreach ($cart as $id => $quantity) {
        $productId = filter_var((string) $id, FILTER_VALIDATE_INT);
        $productQuantity = filter_var($quantity, FILTER_VALIDATE_INT);
        if ($productId !== false && $productId > 0 && $productQuantity !== false && $productQuantity > 0) {
            $validCart[$productId] = $productQuantity;
        }
    }

    return $validCart;
}

function cartItemCount(): int
{
    return array_sum(getCart());
}
