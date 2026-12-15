<?php

require_once __DIR__ . '/auth.php';

function escapeHtml($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * The address to show a product image at. Adds the file's last-modified
 * time (?v=...) so browsers fetch a fresh copy whenever the image file is
 * replaced, instead of showing an old cached picture. Stored paths in the
 * database stay unversioned; only use this for src attributes.
 */
function productImageUrl(?string $path): string
{
    $path = $path ?: '../assets/img/produce-background.jpg';

    // Stored paths are relative to pages/, e.g. ../assets/img/product-gallery/fish.jpg
    // (and never look outside assets/, e.g. ../assets/../db/config.php).
    if (str_starts_with($path, '../assets/') && strpos($path, '..', 3) === false) {
        $file = __DIR__ . '/../' . substr($path, 3);
        if (is_file($file)) {
            return $path . '?v=' . filemtime($file);
        }
    }

    return $path;
}

function productSaleUnit(string $category): string
{
    $category = strtolower(trim($category));
    return in_array($category, ['meat', 'seafood', 'vegetables', 'fruits'], true)
        ? 'kg'
        : 'piece';
}

function formatSaleQuantity(float $quantity, string $category): string
{
    $value = rtrim(rtrim(number_format($quantity, 3, '.', ''), '0'), '.');
    return productSaleUnit($category) === 'kg' ? $value . ' kg' : $value;
}

function normalizeSaleQuantity(string $quantity, string $category): array|string
{
    $quantity = trim($quantity);
    if (!preg_match('/^(?:0|[1-9][0-9]{0,7})(?:\.[0-9]{1,3})?$/', $quantity)) {
        return 'Enter a valid quantity.';
    }

    $quantityValue = (float) $quantity;
    if ($quantityValue === 0.0) {
        return '0.000';
    }
    $minimum = productSaleUnit($category) === 'kg' ? 0.25 : 1.0;
    if ($quantityValue < $minimum) {
        return productSaleUnit($category) === 'kg'
            ? 'Minimum weight is 0.25 kg.'
            : 'Quantity must be at least 1.';
    }

    if (productSaleUnit($category) === 'kg' && fmod($quantityValue * 100, 25.0) !== 0.0) {
        return 'Weight must be in 0.25 kg increments.';
    }
    if (productSaleUnit($category) === 'piece' && floor($quantityValue) !== $quantityValue) {
        return 'Piece quantities must be whole numbers.';
    }

    return number_format($quantityValue, 3, '.', '');
}
