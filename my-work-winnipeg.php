<?php
require_once __DIR__ . '/includes/work-data.php';
require_once __DIR__ . '/includes/work-render.php';

$pageTitle       = 'Work & Case Studies | Rocket Science Designs, Winnipeg';
$metaDescription = 'Case studies and selected work from Rocket Science Designs: websites, Shopify builds, branding, email, video, print and events for Winnipeg and Manitoba businesses.';
$extraHead       = '<link rel="stylesheet" href="/assets/work.css?v=5">';

// Only offer filters that have at least one live piece.
$usedTypes = [];
foreach ($workItems as $item) foreach ($item['types'] as $t) $usedTypes[$t] = true;
$filters = array_intersect_key($workTypes, $usedTypes);

$activeType = isset($_GET['type']) && is_string($_GET['type']) && isset($filters[$_GET['type']]) ? $_GET['type'] : 'all';

// Detail-view data, keyed by slug. Kept out of the card markup to keep the HTML light.
$detail = [];
foreach ($workItems as $item) {
  $cs = $item['case_study'] !== null ? ($caseStudies[$item['case_study']] ?? null) : null;

  $media = [];
  foreach ($item['media'] as $m) {
    if ($m['type'] === 'video') {
      $media[] = [
        'type'   => 'video',
        'src'    => work_url($m['src']),
        'poster' => work_asset_exists($m['poster']) ? work_url($m['poster']) : '',
      ];
    } elseif (work_asset_exists($m['src'])) {
      $media[] = ['type' => 'image', 'src' => work_url(work_webp($m['src']) ?: $m['src']), 'alt' => $m['alt'], 'caption' => $m['caption'] ?? ''];
    } else {
      $media[] = ['type' => 'missing', 'name' => basename($m['src']), 'alt' => $m['alt']];
    }
  }

  $detail[$item['slug']] = [
    'title'  => $item['title'],
    'client' => $item['client'],
    'tags'   => array_values(array_map(fn($t) => $workTypes[$t]['label'] ?? $t, $item['types'])),
    'desc'   => $item['desc'],   // trusted HTML from work-content/pieces.txt
    'media'  => $media,
    'case'   => $cs ? ['key' => $cs['key'], 'short' => $cs['short'], 'url' => $cs['url']] : null,
  ];
}

include __DIR__ . '/header.php';
echo work_warnings_html();
?>

<noscript><style>.work-filters { display: none; }</style></noscript>

<main class="work-page">

<section class="section work-intro">
    <div class="max-width">
        <div class="section-kicker">MY WORK</div>
        <h1 class="section-title">From Small Digital Tasks to Broad Limitless Projects</h1>
        <p class="work-lede">Some clients hire me for a logo. Others hand me the website, the emails and the trade-show booth. Start with a case study to see a whole project, or filter the work to find the kind you need.</p>
    </div>
</section>

<?php if ($caseStudies): ?>
<section class="section work-featured" aria-labelledby="case-studies-heading">
    <div class="max-width">
        <h2 class="section-title" id="case-studies-heading">Case studies</h2>
        <p class="work-sub">The whole job, start to finish.</p>
        <ul class="work-cases">
            <?php $first = true; foreach ($caseStudies as $cs): ?>
            <li>
                <a class="work-case" href="<?= work_e($cs['url']) ?>" data-case="<?= work_e($cs['key']) ?>" data-from="featured">
                    <?= work_picture($cs['hero'], $cs['client'] . ' case study', 'work-case__img', !$first) ?>
                    <span class="work-case__body">
                        <h3 class="work-case__client"><?= work_e($cs['client']) ?></h3>
                        <span class="work-case__result"><?= work_e($cs['result']) ?></span>
                        <span class="work-tags">
                            <?php foreach ($cs['tags'] as $tag): ?><span class="work-tag"><?= work_e($tag) ?></span><?php endforeach; ?>
                        </span>
                        <span class="work-case__more">See the project &rarr;</span>
                    </span>
                </a>
            </li>
            <?php $first = false; endforeach; ?>
        </ul>
    </div>
</section>
<?php endif; ?>

<section class="section work-all" aria-labelledby="all-work-heading">
    <div class="max-width">
        <h2 class="section-title" id="all-work-heading">All work</h2>
        <p class="work-sub">Single pieces, newest and strongest first. Filter by what you're looking for.</p>

        <div class="work-filters" role="group" aria-label="Filter work by type">
            <button type="button" data-filter="all" aria-pressed="<?= $activeType === 'all' ? 'true' : 'false' ?>">All</button>
            <?php foreach ($filters as $key => $type): ?>
            <button type="button" data-filter="<?= work_e($key) ?>" aria-pressed="<?= $activeType === $key ? 'true' : 'false' ?>"><?= work_e($type['label']) ?></button>
            <?php endforeach; ?>
        </div>

        <p class="work-empty" hidden>Nothing here yet. Check back soon, or ask me about it.</p>

        <ul class="work-grid">
            <?php foreach ($workItems as $item):
                $cs      = $item['case_study'] !== null ? ($caseStudies[$item['case_study']] ?? null) : null;
                $isVideo = ($item['media'][0]['type'] ?? '') === 'video';
                $hidden  = $activeType !== 'all' && !in_array($activeType, $item['types'], true);
            ?>
            <li class="work-card" id="<?= work_e($item['slug']) ?>" data-type="<?= work_e(implode(' ', $item['types'])) ?>" data-client="<?= work_e(work_slugify($item['client'])) ?>"<?= $hidden ? ' hidden' : '' ?>>
                <a class="work-card__link" href="#<?= work_e($item['slug']) ?>">
                    <span class="work-card__media">
                        <?= work_picture($item['thumb'], $item['alt'], 'work-card__thumb') ?>
                        <?php if ($isVideo): ?><span class="work-card__play" aria-hidden="true"></span><?php endif; ?>
                    </span>
                    <span class="work-card__body">
                        <h3 class="work-card__title"><?= work_e($item['title']) ?></h3>
                        <?php if ($item['client'] !== ''): ?><span class="work-card__client"><?= work_e($item['client']) ?></span><?php endif; ?>
                        <?php if ($isVideo): ?><span class="visually-hidden">Video</span><?php endif; ?>
                    </span>
                </a>
                <?php if ($cs): ?>
                <a class="work-card__case" href="<?= work_e($cs['url']) ?>" data-case="<?= work_e($cs['key']) ?>" data-from="card">Part of the <?= work_e($cs['short']) ?> project &rarr;</a>
                <?php endif; ?>
            </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>

<?php include __DIR__ . '/includes/cta-band.php'; ?>

</main>

<dialog id="work-dialog" class="work-dialog" aria-labelledby="work-dialog-title">
    <div class="work-dialog__inner">
        <div class="work-dialog__bar">
            <button type="button" class="work-dialog__btn" data-action="prev" aria-label="Previous piece">&larr;</button>
            <span class="work-dialog__count" aria-live="polite"></span>
            <button type="button" class="work-dialog__btn" data-action="next" aria-label="Next piece">&rarr;</button>
            <button type="button" class="work-dialog__btn work-dialog__close" data-action="close" aria-label="Close">&times;</button>
        </div>
        <h2 id="work-dialog-title" class="work-dialog__title"></h2>
        <p class="work-dialog__client"></p>
        <p class="work-tags work-dialog__tags"></p>
        <p class="work-dialog__desc"></p>
        <div class="work-dialog__media" data-lightbox-group></div>
        <p class="work-dialog__case"><a data-from="dialog"></a></p>
    </div>
</dialog>

<script type="application/json" id="work-data"><?= json_encode($detail, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
<script src="/assets/lightbox.js?v=2" defer></script>
<script src="/assets/work.js?v=3" defer></script>

<?php include __DIR__ . '/footer.php'; ?>
