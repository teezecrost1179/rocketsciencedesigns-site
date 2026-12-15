<?php
/** Small HTML helpers shared by the Work page and case study pages. Requires work-data.php. */

function work_e(string $s): string {
  return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

/** Root-relative, URL-encoded path (some filenames contain spaces). */
function work_url(string $path): string {
  return '/' . implode('/', array_map('rawurlencode', explode('/', ltrim($path, '/'))));
}

/** The .webp sibling of a jpg/png, or '' if it hasn't been generated. */
function work_webp(string $path): string {
  $webp = preg_replace('/\.(jpe?g|png)$/i', '.webp', $path);
  return ($webp !== $path && work_asset_exists($webp)) ? $webp : '';
}

/** Grey 3:2 box naming the missing file, so nothing renders as a broken image. */
function work_placeholder(string $path, string $alt, string $class): string {
  return '<svg class="' . work_e($class) . ' work-placeholder" viewBox="0 0 600 400" role="img" aria-label="' . work_e($alt) . '">'
       . '<rect width="600" height="400" fill="#e9eaee"/>'
       . '<text x="300" y="190" text-anchor="middle" font-size="22" fill="#555">Image coming soon</text>'
       . '<text x="300" y="225" text-anchor="middle" font-size="16" fill="#555">' . work_e(basename($path)) . '</text>'
       . '</svg>';
}

/** <picture> with a WebP source when available, or the placeholder. */
function work_picture(string $path, string $alt, string $class, bool $lazy = true): string {
  if (!work_asset_exists($path)) return work_placeholder($path, $alt, $class);

  $size = getimagesize(WORK_ROOT . '/' . $path);
  $dims = $size ? ' width="' . $size[0] . '" height="' . $size[1] . '"' : '';
  $webp = work_webp($path);

  return '<picture>'
       . ($webp ? '<source type="image/webp" srcset="' . work_e(work_url($webp)) . '">' : '')
       . '<img class="' . work_e($class) . '" src="' . work_e(work_url($path)) . '" alt="' . work_e($alt) . '"' . $dims
       . ($lazy ? ' loading="lazy"' : '') . ' decoding="async">'
       . '</picture>';
}


/** True on a development machine, where drafts and warnings may be shown. */
function work_is_local(): bool {
  return PHP_SAPI === 'cli-server' || preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/', $_SERVER['HTTP_HOST'] ?? '') === 1;
}
