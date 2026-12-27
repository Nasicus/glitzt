<?php
// Still JPEG of a litz for link previews: chat apps reject multi-MB images.
$name = basename((string)($_GET['litz'] ?? ''));
$file = '../assets/litzes/' . $name;
if (!preg_match('/^[A-Za-z0-9._-]+\.gif$/', $name) || !is_file($file)) {
    http_response_code(404);
    exit;
}

$image = function_exists('imagecreatefromgif') ? @imagecreatefromgif($file) : false;
if (!$image) {
    header('Location: /assets/litzes/' . $name);
    exit;
}

header('Content-Type: image/jpeg');
header('Cache-Control: public, max-age=31536000, immutable');
imagepalettetotruecolor($image);
imagejpeg($image, null, 80);
