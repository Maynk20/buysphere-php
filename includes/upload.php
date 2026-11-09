<?php
/**
 * BuySphere Image Upload Handler
 * Secure image validation, sanitization, and storage.
 */

function handle_image_upload(array $file, string $targetDir, ?string &$errorMessage = null): ?string {
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errorMessage = 'File upload failed with error code: ' . $file['error'];
        return null;
    }

    // Limit maximum size to 3MB
    $maxBytes = 3 * 1024 * 1024;
    if ($file['size'] > $maxBytes) {
        $errorMessage = 'Image size must be less than 3 MB.';
        return null;
    }

    // Extension validation
    $originalName = $file['name'];
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
    if (!in_array($extension, $allowedExtensions, true)) {
        $errorMessage = 'Only JPG, JPEG, PNG, and WEBP images are allowed.';
        return null;
    }

    // MIME type validation using Fileinfo
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    $allowedMimes = [
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png',
        'webp' => 'image/webp'
    ];

    if (!isset($allowedMimes[$extension]) || $allowedMimes[$extension] !== $mimeType) {
        $errorMessage = 'Invalid image content detected.';
        return null;
    }

    // Additional sanity check: verify it can be read as an image
    $imageInfo = @getimagesize($file['tmp_name']);
    if ($imageInfo === false) {
        $errorMessage = 'Uploaded file is not a valid image.';
        return null;
    }

    // Create target directory if needed
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    // Generate safe unique filename
    $safeName = 'prod_' . bin2hex(random_bytes(6)) . '_' . time() . '.' . $extension;
    $targetPath = rtrim($targetDir, '/\\') . DIRECTORY_SEPARATOR . $safeName;

    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        $errorMessage = 'Could not save the uploaded file.';
        return null;
    }

    return $safeName;
}

