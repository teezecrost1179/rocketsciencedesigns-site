<?php
/**
 * Work data loader.
 *
 * Content lives in plain text so it's easy to edit by hand:
 *   work-content/pieces.txt             grid pieces, in page order
 *   work-content/case-studies/<key>.md  one file per case study
 * Each file's header explains its format.
 *
 * After include, these globals exist:
 *   $workTypes     filter key => ['label','service_pages']
 *   $workItems     list of pieces, page order, LIVE ONLY
 *   $workItemsAll  same, including drafts
 *   $caseStudies   key => case study (LIVE ONLY), sorted by `order`
 *   $caseStudiesAll
 *   $workWarnings  list of problems found (shown on localhost only, see work_warnings_html())
 *
 * Helpers: work_slugify(), work_find_piece(), work_case_study_body(), work_asset_exists().
 */

$workTypes = [
  'branding'    => ['label' => 'Branding & Logos',   'service_pages' => ['/logo-branding-design-winnipeg']],
  'websites'    => ['label' => 'Websites & Shopify', 'service_pages' => ['/web-design-services-winnipeg', '/shopify-design-winnipeg']],
  'marketing'   => ['label' => 'Email & Marketing',  'service_pages' => ['/email-marketing-winnipeg']],
  'video'       => ['label' => 'Video & Social',     'service_pages' => ['/video-content-winnipeg']],
  'print'       => ['label' => 'Print & Events',     'service_pages' => ['/print-packaging-design-winnipeg']],
  'photography' => ['label' => 'Photography',        'service_pages' => ['/product-photography-winnipeg']],
  'automation'  => ['label' => 'Automation',         'service_pages' => ['/ai-automation-api-integrations-winnipeg']],
];

define('WORK_ROOT', dirname(__DIR__));            // site root
define('WORK_CONTENT', WORK_ROOT . '/work-content');
define('WORK_MEDIA_DIR', 'portfolio');            // bare filenames resolve here

$workWarnings = [];

function work_slugify(string $s): string {
  $s = strtolower(html_entity_decode($s, ENT_QUOTES, 'UTF-8'));
  $s = strtr($s, ['&' => ' and ', '+' => ' and ', '’' => '', "'" => '', '“' => '', '”' => '']);
  $s = preg_replace('/[^a-z0-9]+/', '-', $s);
  return trim($s, '-');
}

/** "abc.jpg" -> "portfolio/abc.jpg"; paths containing "/" are kept as-is (relative to site root). */
function work_path(string $p): string {
  $p = trim($p);
  if ($p === '') return '';
  return strpos($p, '/') === false ? WORK_MEDIA_DIR . '/' . $p : ltrim($p, '/');
}

function work_asset_exists(string $path): bool {
  return $path !== '' && is_file(WORK_ROOT . '/' . $path);
}

/** Strip note lines. $hashToo: also treat lines starting with # as notes (pieces.txt only). */
function work_strip_notes(string $text, bool $hashToo): array {
  $out = [];
  foreach (preg_split('/\R/', $text) as $line) {
    $t = ltrim($line);
    if (strpos($t, '//') === 0) continue;
    if ($hashToo && strpos($t, '#') === 0) continue;
    $out[] = rtrim($line);
  }
  return $out;
}

/* ---------------------------------------------------------------- */
/* pieces.txt                                                        */
/* ---------------------------------------------------------------- */
function work_parse_pieces(string $file, array &$warn): array {
  if (!is_file($file)) { $warn[] = "Missing $file"; return []; }
  $lines = work_strip_notes(file_get_contents($file), true);
  $blocks = []; $cur = null;
  foreach ($lines as $line) {
    if (strpos($line, '== ') === 0) {
      if ($cur) $blocks[] = $cur;
      $cur = ['title' => trim(substr($line, 3)), 'lines' => []];
    } elseif ($cur) {
      $cur['lines'][] = $line;
    }
  }
  if ($cur) $blocks[] = $cur;

  $items = [];
  foreach ($blocks as $b) {
    $f = ['media' => [], 'desc' => []];
    $inDesc = false;
    foreach ($b['lines'] as $line) {
      if (!$inDesc && trim($line) === '') { if ($f['media'] || count($f) > 2) $inDesc = true; continue; }
      if (!$inDesc && preg_match('/^([a-z][a-z ]*?)\s*:\s*(.*)$/i', $line, $m)) {
        $key = strtolower($m[1]); $val = trim($m[2]);
        if ($key === 'image' || $key === 'video') {
          [$src, $extra] = array_map('trim', array_pad(explode('|', $val, 2), 2, ''));
          $f['media'][] = ['type' => $key, 'src' => work_path($src), 'extra' => $extra];
        } else {
          $f[$key] = $val;
        }
        continue;
      }
      $inDesc = true;
      $f['desc'][] = $line;
    }

    $title = $b['title'];
    $slug  = !empty($f['slug']) ? work_slugify($f['slug']) : work_slugify($title);
    $types = array_values(array_filter(array_map('trim', explode(',', strtolower($f['types'] ?? '')))));
    $alt   = $f['alt'] ?? $title;

    $thumb = !empty($f['thumb']) ? work_path($f['thumb']) : '';
    if ($thumb === '') {
      foreach ($f['media'] as $m) if ($m['type'] === 'image') {
        $thumb = preg_replace('/\.(jpe?g|png|webp)$/i', '-thumb.jpg', $m['src']); break;
      }
    }

    $media = [];
    foreach ($f['media'] as $m) {
      if ($m['type'] === 'image') {
        $media[] = ['type' => 'image', 'src' => $m['src'], 'alt' => $m['extra'] !== '' ? $m['extra'] : $alt, 'caption' => $m['extra']];
      } else {
        // video: optional "| poster.jpg"; defaults to the thumb
        $media[] = ['type' => 'video', 'src' => $m['src'], 'poster' => $m['extra'] !== '' ? work_path($m['extra']) : $thumb];
      }
    }

    $items[] = [
      'slug'       => $slug,
      'title'      => $title,
      'client'     => $f['client'] ?? '',
      'types'      => $types,
      'case_study' => !empty($f['case']) ? work_slugify($f['case']) : null,
      'status'     => strtolower($f['status'] ?? 'live') === 'draft' ? 'draft' : 'live',
      'thumb'      => $thumb,
      'alt'        => $alt,
      'media'      => $media,
      'desc'       => trim(implode("\n", $f['desc'])),
      'date'       => trim($f['date'] ?? ''),
    ];
  }
  return $items;
}

/* ---------------------------------------------------------------- */
/* case-studies/*.md                                                 */
/* ---------------------------------------------------------------- */
function work_parse_case_study(string $file): array {
  $lines = work_strip_notes(file_get_contents($file), false);
  $meta = []; $body = []; $inBody = false;
  foreach ($lines as $line) {
    if (!$inBody && trim($line) === '---') { $inBody = true; continue; }
    if ($inBody) { $body[] = $line; continue; }
    if (preg_match('/^([a-z][a-z ]*?)\s*:\s*(.*)$/i', $line, $m)) $meta[strtolower($m[1])] = trim($m[2]);
  }
  $key = basename($file, '.md');
  return [
    'key'              => $key,
    'status'           => strtolower($meta['status'] ?? 'draft') === 'live' ? 'live' : 'draft',
    'order'            => (int)($meta['order'] ?? 99),
    'url'              => '/' . $key . '-case-study-winnipeg',
    'client'           => $meta['client'] ?? '',
    'short'            => $meta['short'] ?? ($meta['client'] ?? $key),
    'what'             => $meta['what'] ?? '',
    'result'           => $meta['result'] ?? '',
    'tags'             => array_values(array_filter(array_map('trim', explode(',', $meta['tags'] ?? '')))),
    'year'             => $meta['year'] ?? '',
    'live'             => $meta['live'] ?? '',
    'hero'             => work_path($meta['hero'] ?? ''),
    'meta_title'       => $meta['meta title'] ?? (($meta['client'] ?? $key) . ' Case Study | Rocket Science Designs'),
    'meta_description' => $meta['meta description'] ?? ($meta['result'] ?? ''),
    'body'             => trim(implode("\n", $body)),   // markdown-ish; render with work_case_study_body()
  ];
}

/* ---------------------------------------------------------------- */
/* Load + validate                                                   */
/* ---------------------------------------------------------------- */
$workItemsAll = work_parse_pieces(WORK_CONTENT . '/pieces.txt', $workWarnings);

// Newest first by date: (YYYY-MM or YYYY). A year-only date sorts after that year's months;
// undated pieces go last. Equal dates keep their order in pieces.txt (usort is stable).
$workDateKey = fn(array $i) => preg_match('/^(\d{4})(?:-(\d{2}))?$/', $i['date'], $m) ? $m[1] . '-' . ($m[2] ?? '00') : '';
usort($workItemsAll, fn($a, $b) => strcmp($workDateKey($b), $workDateKey($a)));

$caseStudiesAll = [];
foreach (glob(WORK_CONTENT . '/case-studies/*.md') ?: [] as $f) {
  $cs = work_parse_case_study($f);
  $caseStudiesAll[$cs['key']] = $cs;
}
uasort($caseStudiesAll, fn($a, $b) => $a['order'] <=> $b['order']);
$caseStudies = array_filter($caseStudiesAll, fn($c) => $c['status'] === 'live');

$seen = [];
foreach ($workItemsAll as $i) {
  $where = "Piece \"{$i['title']}\"";
  if (isset($seen[$i['slug']])) $workWarnings[] = "$where: same link ID as \"{$seen[$i['slug']]}\". Add a slug: line to one of them.";
  $seen[$i['slug']] = $i['title'];
  if ($i['status'] !== 'live') continue;
  if (!$i['types']) $workWarnings[] = "$where: no types: line.";
  if ($i['date'] === '') $workWarnings[] = "$where: no date: line, so it shows last.";
  elseif ($workDateKey($i) === '') $workWarnings[] = "$where: date \"{$i['date']}\" should look like 2026-09 or 2026.";
  foreach ($i['types'] as $t) if (!isset($workTypes[$t])) $workWarnings[] = "$where: unknown type \"$t\".";
  if (!$i['media']) $workWarnings[] = "$where: no image: or video: line.";
  if ($i['case_study'] && !isset($caseStudiesAll[$i['case_study']])) $workWarnings[] = "$where: unknown case \"{$i['case_study']}\".";
  if (!work_asset_exists($i['thumb'])) $workWarnings[] = "$where: thumbnail not found ({$i['thumb']}).";
  foreach ($i['media'] as $m) {
    // .mp4 files aren't in git (gitignored), so only check images locally
    if ($m['type'] === 'image' && !work_asset_exists($m['src'])) $workWarnings[] = "$where: image not found ({$m['src']}).";
  }
}

$workItems = array_values(array_filter($workItemsAll, fn($i) => $i['status'] === 'live'));

function work_find_piece(string $titleOrSlug, bool $includeDrafts = false): ?array {
  global $workItemsAll;
  $want = work_slugify($titleOrSlug);
  foreach ($workItemsAll as $i) {
    if ($i['slug'] === $want && ($includeDrafts || $i['status'] === 'live')) return $i;
  }
  return null;
}

foreach ($caseStudiesAll as $cs) {
  if (preg_match_all('/^@piece\s+(.+)$/m', $cs['body'], $mm)) {
    foreach ($mm[1] as $ref) {
      if (!work_find_piece(trim($ref), true)) $workWarnings[] = "Case study \"{$cs['key']}\": @piece \"" . trim($ref) . "\" doesn't match any piece title.";
    }
  }
  if ($cs['status'] === 'live' && !work_asset_exists($cs['hero'])) $workWarnings[] = "Case study \"{$cs['key']}\": hero image not found ({$cs['hero']}).";
}

/** Dev-only warning box. Renders nothing on the live site. */
function work_warnings_html(): string {
  global $workWarnings;
  $host = $_SERVER['HTTP_HOST'] ?? '';
  $isLocal = PHP_SAPI === 'cli-server' || preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/', $host);
  if (!$isLocal || !$workWarnings) return '';
  $li = implode('', array_map(fn($w) => '<li>' . htmlspecialchars($w) . '</li>', $workWarnings));
  return '<div style="background:#fff4d6;border:2px solid #e0a800;padding:1rem 1.25rem;margin:1rem;font:14px/1.5 monospace;color:#111">'
       . '<strong>Work content warnings (localhost only, ' . count($workWarnings) . ')</strong><ul style="margin:.5rem 0 0 1.25rem">' . $li . '</ul></div>';
}

/**
 * Case study body -> HTML. Minimal markdown: ## / ###, paragraphs, "- " lists,
 * > quotes, **bold**, *italic*, [text](url), and @piece / @image / @video lines.
 * $renderMedia(array $mediaList, ?array $piece): string  is supplied by the template,
 * so the media markup lives in one place.
 */
function work_case_study_body(string $md, callable $renderMedia): string {
  $inline = function (string $s): string {
    $s = htmlspecialchars($s, ENT_NOQUOTES, 'UTF-8');
    $s = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $s);
    $s = preg_replace('/(?<![*\w])\*(?!\s)(.+?)\*(?!\w)/', '<em>$1</em>', $s);
    $s = preg_replace_callback('/\[([^\]]+)\]\(([^)\s]+)\)/', function ($m) {
      $ext = preg_match('#^https?://#', $m[2]) ? ' target="_blank" rel="noopener"' : '';
      return '<a href="' . htmlspecialchars($m[2], ENT_QUOTES) . '"' . $ext . '>' . $m[1] . '</a>';
    }, $s);
    return $s;
  };

  $html = ''; $para = []; $list = []; $quote = [];
  $flush = function () use (&$html, &$para, &$list, &$quote, $inline) {
    if ($para)  { $html .= '<p>' . $inline(implode(' ', $para)) . "</p>\n"; $para = []; }
    if ($list)  { $html .= "<ul>\n" . implode('', array_map(fn($l) => '<li>' . $inline($l) . "</li>\n", $list)) . "</ul>\n"; $list = []; }
    if ($quote) { $html .= '<blockquote>' . implode('', array_map(fn($q) => '<p>' . $inline($q) . '</p>', $quote)) . "</blockquote>\n"; $quote = []; }
  };

  foreach (preg_split('/\R/', $md) as $line) {
    $t = trim($line);
    if ($t === '') { $flush(); continue; }
    if (preg_match('/^(#{2,3})\s+(.*)$/', $t, $m)) {
      $flush(); $lvl = strlen($m[1]);
      $html .= "<h$lvl id=\"" . work_slugify($m[2]) . "\">" . $inline($m[2]) . "</h$lvl>\n"; continue;
    }
    if (preg_match('/^@piece\s+(.+)$/', $t, $m)) {
      $flush(); $p = work_find_piece($m[1], function_exists("work_is_local") && work_is_local());
      if ($p) $html .= $renderMedia($p['media'], $p);
      continue;
    }
    if (preg_match('/^@(image|video)\s+(.+)$/', $t, $m)) {
      $flush();
      [$src, $extra] = array_map('trim', array_pad(explode('|', $m[2], 2), 2, ''));
      $item = $m[1] === 'image'
        ? ['type' => 'image', 'src' => work_path($src), 'alt' => $extra]
        : ['type' => 'video', 'src' => work_path($src), 'poster' => work_path($extra)];
      $html .= $renderMedia([$item], null); continue;
    }
    if (strpos($t, '- ') === 0) { if ($para) $flush(); $list[] = substr($t, 2); continue; }
    if (strpos($t, '>') === 0)  { if ($para) $flush(); $quote[] = ltrim(substr($t, 1)); continue; }
    $para[] = $t;
  }
  $flush();
  return $html;
}
