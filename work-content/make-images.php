<?php
/**
 * Makes the extra image files the Work pages need, so you only supply the full-size image.
 *
 *   php work-content/make-images.php            do it
 *   php work-content/make-images.php --dry-run  just list what it would do
 *
 * For every .jpg/.png in /portfolio that isn't already a thumbnail:
 *   - name-thumb.jpg  600x400, centre-cropped. Only created if missing, so a
 *                     hand-made thumbnail is never overwritten.
 *   - name.webp and name-thumb.webp  Created if missing or older than the source.
 * Run locally (needs PHP's GD extension), then commit the new files.
 */

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
if (!function_exists('imagewebp')) { fwrite(STDERR, "PHP GD extension with WebP support is required.\n"); exit(1); }

$dry   = in_array('--dry-run', $argv, true);
$dir   = dirname(__DIR__) . '/portfolio';
$TW = 600; $TH = 400; $JPEG_Q = 85; $WEBP_Q = 80;
$made  = 0;

function load_img(string $path) {
  $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
  return $ext === 'png' ? @imagecreatefrompng($path) : @imagecreatefromjpeg($path);
}

function say(string $msg) { echo $msg, PHP_EOL; }

foreach (glob("$dir/*.{jpg,jpeg,png,JPG,JPEG,PNG}", GLOB_BRACE) as $src) {
  $base = preg_replace('/\.(jpe?g|png)$/i', '', $src);
  $isThumb = (bool)preg_match('/-thumb$/', $base);

  // 1. Thumbnail (only for full-size images, only if missing)
  if (!$isThumb && !is_file("$base-thumb.jpg")) {
    say(($dry ? '[dry] ' : '') . 'thumb  ' . basename("$base-thumb.jpg"));
    if (!$dry && ($im = load_img($src))) {
      [$w, $h] = [imagesx($im), imagesy($im)];
      $scale = max($TW / $w, $TH / $h);
      $cw = (int)round($TW / $scale); $ch = (int)round($TH / $scale);
      $cx = (int)(($w - $cw) / 2);    $cy = (int)(($h - $ch) / 2);
      $t = imagecreatetruecolor($TW, $TH);
      imagefill($t, 0, 0, imagecolorallocate($t, 255, 255, 255)); // flatten PNG transparency onto white
      imagecopyresampled($t, $im, 0, 0, $cx, $cy, $TW, $TH, $cw, $ch);
      imagejpeg($t, "$base-thumb.jpg", $JPEG_Q);
      imagedestroy($t); imagedestroy($im);
      $made++;
    }
  }

  // 2. WebP alongside every jpg/png (thumbs included)
  $webp = "$base.webp";
  if (!is_file($webp) || filemtime($webp) < filemtime($src)) {
    say(($dry ? '[dry] ' : '') . 'webp   ' . basename($webp));
    if (!$dry && ($im = load_img($src))) {
      imagepalettetotruecolor($im);
      imagealphablending($im, true); imagesavealpha($im, true);
      imagewebp($im, $webp, $WEBP_Q);
      imagedestroy($im);
      $made++;
    }
  }
}

// Thumbs created in step 1 this run also need WebP: a second pass picks them up.
if (!$dry && $made) {
  foreach (glob("$dir/*-thumb.jpg") as $src) {
    $webp = preg_replace('/\.jpg$/', '.webp', $src);
    if (!is_file($webp) && ($im = load_img($src))) { imagewebp($im, $webp, $WEBP_Q); imagedestroy($im); say('webp   ' . basename($webp)); $made++; }
  }
}

say($dry ? 'Dry run: nothing written.' : "Done: $made file(s) written.");
