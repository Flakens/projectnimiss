<?php

function productImageChoices(): array
{
    return [
        ['label' => 'Beef', 'path' => '../assets/img/product-gallery/beef-steak.jpg'],
        ['label' => 'Mixed meat cuts', 'path' => '../assets/img/product-gallery/chicken.jpg'],
        ['label' => 'Fish', 'path' => '../assets/img/product-gallery/fish.jpg'],
        ['label' => 'Tomatoes', 'path' => '../assets/img/product-gallery/tomatoes.jpg'],
        ['label' => 'Mixed vegetables', 'path' => '../assets/img/product-gallery/leafy-greens.jpg'],
        ['label' => 'Carrots', 'path' => '../assets/img/product-gallery/carrots.jpg'],
        ['label' => 'Apples', 'path' => '../assets/img/product-gallery/apples.jpg'],
        ['label' => 'Rice', 'path' => '../assets/img/product-gallery/rice.jpg'],
        ['label' => 'Eggs', 'path' => '../assets/img/product-gallery/eggs.jpg'],
        ['label' => 'Bread', 'path' => '../assets/img/product-gallery/bread.jpg'],
        ['label' => 'Chicken breast', 'path' => '../assets/img/product-gallery/chicken-breast.jpg'],
        ['label' => 'Pork chops', 'path' => '../assets/img/product-gallery/pork-chop.jpg'],
        ['label' => 'Shrimp', 'path' => '../assets/img/product-gallery/shrimp.jpg'],
        ['label' => 'Potatoes', 'path' => '../assets/img/product-gallery/potatoes.jpg'],
        ['label' => 'Broccoli', 'path' => '../assets/img/product-gallery/broccoli.jpg'],
        ['label' => 'Red onions', 'path' => '../assets/img/product-gallery/red-onions.jpg'],
        ['label' => 'Bananas', 'path' => '../assets/img/product-gallery/bananas.jpg'],
        ['label' => 'Mangoes', 'path' => '../assets/img/product-gallery/mangoes.jpg'],
        ['label' => 'Fresh milk', 'path' => '../assets/img/product-gallery/milk-bottle.jpg'],
        ['label' => 'Cheddar cheese', 'path' => '../assets/img/product-gallery/cheddar-cheese.jpg'],
        ['label' => 'Pandesal', 'path' => '../assets/img/product-gallery/pandesal.jpg'],
        ['label' => 'Fruit mix', 'path' => '../assets/img/product-gallery/fruit-mix.jpg'],
        ['label' => 'Fruit cups', 'path' => '../assets/img/product-gallery/fruit-cups.jpg'],
        ['label' => 'Juice glasses', 'path' => '../assets/img/product-gallery/juice-glasses.jpg'],
        ['label' => 'Orange juice', 'path' => '../assets/img/product-gallery/orange-juice.jpg'],
        ['label' => 'Four Seasons juice', 'path' => '../assets/img/product-gallery/four-seasons-juice.jpg'],
    ];
}

function storeProductImage(array $upload): ?string
{
    if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if (($upload['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('The product image could not be uploaded.');
    }

    if (!isset($upload['tmp_name'], $upload['size'])
        || !is_uploaded_file($upload['tmp_name'])
        || (int) $upload['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException('Choose an image smaller than 5 MB.');
    }

    $imageInfo = getimagesize($upload['tmp_name']);
    $fileInfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $fileInfo->file($upload['tmp_name']);
    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    if ($imageInfo === false || !isset($extensions[$mimeType])) {
        throw new RuntimeException('Product images must be JPG, PNG, or WebP files.');
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mimeType];
    $directory = __DIR__ . '/../assets/img/products';
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('The product image folder could not be created.');
    }

    if (!move_uploaded_file($upload['tmp_name'], $directory . '/' . $filename)) {
        throw new RuntimeException('The product image could not be saved.');
    }

    return '../assets/img/products/' . $filename;
}

function resolveProductImage(array $upload, mixed $selectedImage): ?string
{
    $availableImages = array_column(productImageChoices(), 'path');
    if ($selectedImage !== null
        && $selectedImage !== ''
        && (!is_string($selectedImage) || !in_array($selectedImage, $availableImages, true))) {
        throw new RuntimeException('Choose an image from the gallery or upload your own.');
    }

    $uploadedImage = storeProductImage($upload);
    if ($uploadedImage !== null) {
        return $uploadedImage;
    }

    return is_string($selectedImage) && $selectedImage !== '' ? $selectedImage : null;
}

function removeProductImage(?string $imagePath): void
{
    if ($imagePath === null || !preg_match('/\A\.\.\/assets\/img\/products\/[a-f0-9]{32}\.(?:jpg|png|webp)\z/', $imagePath)) {
        return;
    }

    $path = __DIR__ . '/../assets/img/products/' . basename($imagePath);
    if (is_file($path) && !unlink($path)) {
        throw new RuntimeException('The old product image could not be removed.');
    }
}
