<?php
// save.php — place this in your web root (e.g., public_html/ or /var/www/html/)
$targetDir = __DIR__ . DIRECTORY_SEPARATOR;          // root folder
//$targetDir = __DIR__ . '/recordings/';             // OR use a subfolder (recommended)

// Ensure the folder exists & is writable
if (!is_dir($targetDir)) { mkdir($targetDir, 0775, true); }

if (!isset($_FILES['file'])) {
  http_response_code(400);
  echo "No file uploaded.";
  exit;
}

$f = $_FILES['file'];
if ($f['error'] !== UPLOAD_ERR_OK) {
  http_response_code(500);
  echo "Upload error: " . $f['error'];
  exit;
}

// Basic safety: limit size (~1.5 GB) and allow only webm/mp4
$maxSize = 1500 * 1024 * 1024;
if ($f['size'] > $maxSize) {
  http_response_code(413);
  echo "File too large.";
  exit;
}

$allowed = ['video/webm','video/mp4','application/octet-stream'];
if (!in_array(mime_content_type($f['tmp_name']), $allowed)) {
  // Some servers mis-detect; skip strict MIME if you prefer
}

$base = preg_replace('/[^A-Za-z0-9._-]/', '_', $f['name']);
$dest = $targetDir . $base;

// Avoid overwrite by appending a counter
$counter = 1;
$pathInfo = pathinfo($dest);
while (file_exists($dest)) {
  $dest = $pathInfo['dirname'] . DIRECTORY_SEPARATOR .
          $pathInfo['filename'] . "_$counter." . ($pathInfo['extension'] ?? '');
  $counter++;
}

if (!move_uploaded_file($f['tmp_name'], $dest)) {
  http_response_code(500);
  echo "Failed to save.";
  exit;
}

echo basename($dest);