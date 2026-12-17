<?php
/**
 * Case study page template. A page file sets $caseKey and requires this:
 *   <?php $caseKey = 'paw-prints'; require __DIR__ . '/includes/case-study.php';
 * Content comes from work-content/case-studies/<key>.md.
 */
require_once __DIR__ . '/work-data.php';
require_once __DIR__ . '/work-render.php';

$cs = $caseStudiesAll[$caseKey ?? ''] ?? null;

// Drafts are previewable on localhost only.
if (!$cs || ($cs['status'] !== 'live' && !work_is_local())) {
  http_response_code(404);
  $pageTitle = 'Page not found | Rocket Science Designs';
  include WORK_ROOT . '/header.php';
  echo '<main><section class="section"><div class="max-width"><h1 class="section-title">Page not found</h1>'
     . '<p>That case study isn\'t here. <a href="/my-work-winnipeg">See all work</a>.</p></div></section></main>';
  include WORK_ROOT . '/footer.php';
  return;
}

$site    = 'https://rocketsciencedesigns.com';
$heroAbs = work_asset_exists($cs['hero']) ? $site . work_url($cs['hero']) : null;

$pageTitle       = $cs['meta_title'];
$metaDescription = $cs['meta_description'];
if ($heroAbs) $og_image = $heroAbs;

$jsonLd = [
  '@context' => 'https://schema.org',
  '@type'    => 'CreativeWork',
  'name'     => $cs['client'] . ' case study',
  'url'      => $site . $cs['url'],
  'creator'  => ['@type' => 'Person', 'name' => 'Rob Bond', 'worksFor' => ['@type' => 'Organization', 'name' => 'Rocket Science Designs']],
];
$extraHead = '<link rel="stylesheet" href="/assets/work.css?v=4">'
           . '<script type="application/ld+json">' . json_encode($jsonLd, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES) . '</script>';

/** One <figure> per picture or video. Back-to-back galleries are merged into one grid below. */
$renderMedia = function (array $media, ?array $piece): string {
  $figures = '';
  foreach ($media as $m) {
    // An image's own caption wins; otherwise the piece's title.
    $caption = ($m['caption'] ?? '') !== '' ? $m['caption'] : ($piece['title'] ?? (($m['type'] === 'image') ? $m['alt'] : ''));
    if ($m['type'] === 'video') {
      // .mp4 files aren't in git, so the poster is the sign that a video has been supplied.
      // The page shows the poster; the video itself plays in the viewer (assets/lightbox.js).
      $inner = work_asset_exists($m['poster'])
        ? '<a class="work-figure__open work-figure__open--video" href="' . work_e(work_url($m['src'])) . '" data-lightbox="video" data-poster="' . work_e(work_url($m['poster'])) . '" data-caption="' . work_e($caption) . '" aria-label="Play video: ' . work_e($caption) . '">'
          . work_picture($m['poster'], '', 'work-figure__img work-figure__poster') . '<span class="work-card__play" aria-hidden="true"></span></a>'
        : work_placeholder($m['src'], $caption, 'work-figure__img');
    } elseif (work_asset_exists($m['src'])) {
      $inner = '<a class="work-figure__open" href="' . work_e(work_url($m['src'])) . '" data-lightbox="image" data-caption="' . work_e($caption) . '" aria-label="View larger: ' . work_e($caption) . '">'
             . work_picture($m['src'], $m['alt'], 'work-figure__img') . '</a>';
    } else {
      $inner = work_placeholder($m['src'], $m['alt'], 'work-figure__img');
    }
    $figures .= '<figure class="work-figure">' . $inner
              . ($caption !== '' ? '<figcaption>' . work_e($caption) . '</figcaption>' : '') . "</figure>\n";
  }
  return $figures === '' ? '' : "<div class=\"work-gallery\">\n" . $figures . "</div>\n";
};

$body = work_case_study_body($cs['body'], $renderMedia);
$body = str_replace("</div>\n<div class=\"work-gallery\">\n", '', $body);

// Next live case study by order, wrapping round to the first.
$next = null;
$others = array_values(array_filter($caseStudies, fn($c) => $c['key'] !== $cs['key']));
foreach ($others as $c) if ($c['order'] > $cs['order']) { $next = $c; break; }
$next = $next ?? ($others[0] ?? null);

include WORK_ROOT . '/header.php';
echo work_warnings_html();
?>

<main class="work-page case-page">

<?php if ($cs['status'] !== 'live'): ?>
<p class="case-draft">DRAFT: visible on localhost only.</p>
<?php endif; ?>

<section class="section case-hero">
    <div class="max-width case-wrap">
        <div class="section-kicker">CASE STUDY</div>
        <h1 class="section-title"><?= work_e($cs['client']) ?></h1>
        <p class="work-lede"><?= work_e($cs['what']) ?></p>
        <p class="case-result"><?= work_e($cs['result']) ?></p>
        <div class="case-hero__image">
            <?= work_picture($cs['hero'], $cs['client'] . ' case study', 'case-hero__img', false) ?>
        </div>
        <dl class="case-snapshot">
            <div>
                <dt>What I did</dt>
                <dd class="work-tags"><?php foreach ($cs['tags'] as $tag): ?><span class="work-tag"><?= work_e($tag) ?></span><?php endforeach; ?></dd>
            </div>
            <?php if ($cs['year'] !== ''): ?>
            <div>
                <dt>Year</dt>
                <dd><?= work_e($cs['year']) ?></dd>
            </div>
            <?php endif; ?>
            <?php if ($cs['live'] !== ''): ?>
            <div>
                <?php if (preg_match('#^https?://#', $cs['live'])): ?>
                <dt>Live site</dt>
                <dd><a href="<?= work_e($cs['live']) ?>" target="_blank" rel="noopener"><?= work_e(preg_replace('#^https?://(www\.)?|/$#', '', $cs['live'])) ?></a></dd>
                <?php else: ?>
                <dt>Status</dt>
                <dd><?= work_e($cs['live']) ?></dd>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </dl>
    </div>
</section>

<section class="section">
    <article class="max-width case-wrap case-body">
<?= $body ?>
    </article>
</section>

<nav class="max-width case-wrap case-nav" aria-label="More work">
    <a href="/my-work-winnipeg">&larr; All work</a>
    <?php if ($next): ?>
    <a href="<?= work_e($next['url']) ?>">Next case study: <?= work_e($next['short']) ?> &rarr;</a>
    <?php endif; ?>
</nav>

<?php include WORK_ROOT . '/includes/cta-band.php'; ?>

</main>

<script src="/assets/lightbox.js?v=1" defer></script>
<?php include WORK_ROOT . '/footer.php'; ?>
