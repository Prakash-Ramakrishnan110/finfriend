<?php
/**
 * Safe base64 image upload helper.
 * Validates MIME type using getimagesizefromstring() and enforces a 5 MB limit.
 */

function ff_handle_base64_image_upload(string $rawData, string $targetDir = '../profile/'): string
{
    if (!str_contains($rawData, ';base64,')) {
        http_response_code(400);
        exit('Invalid image payload.');
    }

    [, $base64Part] = explode(';base64,', $rawData, 2);
    $binary = base64_decode($base64Part, true);
    if ($binary === false || strlen($binary) === 0 || strlen($binary) > 5 * 1024 * 1024) {
        http_response_code(400);
        exit('Invalid or oversized image.');
    }

    $info = @getimagesizefromstring($binary);
    $allowedMimes = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];
    if ($info === false || !isset($info['mime'], $allowedMimes[$info['mime']])) {
        http_response_code(400);
        exit('Unsupported image format.');
    }

    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    $ext = $allowedMimes[$info['mime']];
    $fileName = rtrim($targetDir, '/') . '/' . bin2hex(random_bytes(16)) . '.' . $ext;
    if (file_put_contents($fileName, $binary) === false) {
        http_response_code(500);
        exit('Failed to save image.');
    }

    return $fileName;
}
