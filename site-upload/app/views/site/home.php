<?php
/** @var array $products @var array $categories @var ?string $age */
$l = lang();
render('site/layout_top', ['altPath' => '']);
$showPrices = setting('show_prices', '1') === '1';
$showOrders = setting('show_orders', '0') === '1';
$catColor = ['building' => ['#FF6B5B', '#FFE4E0'], 'montessori' => ['#1FA59A', '#D7F2EF'], 'stem' => ['#E0A400', '#FFF1C7']];
$ageLabels = ['2-3' => '2–3', '4-5' => '4–5', '6-8' => '6–8', '8plus' => '8+'];
$ageText = ['2-3' => t('age_23'), '4-5' => t('age_45'), '6-8' => t('age_68'), '8plus' => t('age_8p')];
$ageStyle = [
    '2-3' => ['#FFE4E0', '#FF6B5B', '#1D2B53', '#FF6B5B'],
    '4-5' => ['#D7F2EF', '#1FA59A', '#1D2B53', '#1FA59A'],
    '6-8' => ['#FFF1C7', '#FFC93C', '#1D2B53', '#FFC93C'],
    '8plus' => ['#1D2B53', '#FF6B5B', '#FFFFFF', '#FFC93C'],
];
?>
<div class="wrap">
  <section class="hero" aria-labelledby="hero-title">
    <div class="hero-copy">
      <span class="badge"><span class="dots" aria-hidden="true"><i style="background:#FF6B5B"></i><i style="background:#1FA59A"></i><i style="background:#FFC93C"></i></span><?= e(t('hero_badge')) ?></span>
      <h1 id="hero-title"><?= e(t('hero_title_a')) ?> <span class="hl"><?= e(t('hero_title_highlight')) ?></span></h1>
      <p class="hero-lead"><?= e(t('hero_lead')) ?></p>
      <div class="hero-ctas">
        <a class="btn btn-primary btn-lg btn-coral lift" href="#picks"><?= e(t('hero_cta')) ?> <?= icon('arrow', 18, 'class="flip"') ?></a>
        <a class="btn btn-outline btn-lg lift" href="#ages"><?= e(t('hero_cta2')) ?></a>
      </div>
      <ul class="trust">
        <?php foreach (['trust_1', 'trust_2', 'trust_3'] as $k): ?>
          <li><span style="color:#1FA59A"><?= icon('check', 18) ?></span><?= e(t($k)) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <div class="hero-art" aria-hidden="true">
      <div class="hero-block"><img class="hero-owl" src="<?= e(asset('img/icon.svg')) ?>" alt="" width="290" height="290"></div>
      <?php $i = 0; foreach (array_slice($categories, 0, 3) as $c): $i++; ?>
        <div class="sticker st-<?= $i ?>"><?= e($c['name']) ?></div>
      <?php endforeach; ?>
      <div class="brick-a"></div><div class="brick-b"></div>
    </div>
  </section>

  <section class="picks" id="picks" aria-labelledby="picks-title">
    <div class="picks-head">
      <div>
        <span class="kicker"><?= e(t('picks_kicker')) ?></span>
        <h2 class="h2" id="picks-title"><?= e(t('picks_title')) ?></h2>
      </div>
      <?php if ($products): ?>
      <div class="chips" role="group" aria-label="<?= e(t('filter_label')) ?>">
        <button type="button" class="chip" data-filter="all" aria-pressed="true"><?= e(t('filter_all')) ?></button>
        <?php foreach ($categories as $c): if (!$c['product_count']) continue; ?>
          <button type="button" class="chip" data-filter="<?= e($c['slug']) ?>" aria-pressed="false"><?= e($c['name']) ?></button>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>

    <?php if ($age): ?>
      <p class="age-note"><?= str_replace(e($ageLabels[$age]), '<bdi dir="ltr">' . e($ageLabels[$age]) . '</bdi>', e(t('ages_filtered', ['age' => $ageLabels[$age]]))) ?> <a class="btn btn-outline" style="min-height:40px" href="<?= e(lang_home($l)) ?>#picks"><?= e(t('clear_filter')) ?></a></p>
    <?php endif; ?>

    <?php if (!$products): ?>
      <div class="empty">
        <img src="<?= e(asset('img/icon.svg')) ?>" alt="" width="96" height="96">
        <h3 style="font-size:24px;font-weight:800"><?= e(t('empty_title')) ?></h3>
        <p class="muted" style="margin:0;max-width:460px"><?= e($age ? t('empty_filtered') : t('empty_text')) ?></p>
      </div>
    <?php else: ?>
      <div class="grid" id="product-grid">
        <?php foreach ($products as $p):
            $slug = $p['cat_slug'] ?? '';
            [$col, $tint] = $catColor[$slug] ?? [$p['cat_color'] ?? '#1D2B53', $p['cat_tint'] ?? '#FFF1C7'];
            $img = image_src($p['image_url']);
            $ageTxt = age_label($p['age_min'] !== null ? (int)$p['age_min'] : null, $p['age_max'] !== null ? (int)$p['age_max'] : null);
        ?>
        <article class="card lift" data-cat="<?= e($slug) ?>">
          <div class="card-img" style="background:<?= e($tint) ?>">
            <?php if ($img): ?>
              <img src="<?= e($img) ?>" alt="<?= e($p['title']) ?>" loading="lazy" referrerpolicy="no-referrer" width="400" height="400">
            <?php else: ?>
              <img class="noimg" src="<?= e(asset('img/icon.svg')) ?>" alt="" width="100" height="100">
            <?php endif; ?>
            <?php if (!empty($p['badge'])): ?><span class="card-badge"><?= e($p['badge']) ?></span><?php endif; ?>
          </div>
          <div class="card-body">
            <?php if ($slug): ?><span class="tag" style="background:<?= e($tint) ?>;border-color:<?= e($col) ?>"><?= e($p['cat_name']) ?></span><?php endif; ?>
            <h3><?= e($p['title']) ?></h3>
            <?php if ($p['rating'] !== null || ($showOrders && $p['orders_count'])): ?>
              <span class="rating">
                <?php if ($p['rating'] !== null): ?><span style="color:#E0A400"><?= icon('star', 15) ?></span><?= e(number_format((float)$p['rating'], 1)) ?><?php endif; ?>
                <?php if ($showOrders && $p['orders_count']): ?> · <?= e(t('card_orders', ['n' => number_format((int)$p['orders_count'])])) ?><?php endif; ?>
              </span>
            <?php endif; ?>
            <div class="card-meta">
              <span><?= $ageTxt ? str_replace(e($ageTxt), '<bdi dir="ltr">' . e($ageTxt) . '</bdi>', e(t('card_ages', ['age' => $ageTxt]))) : '' ?></span>
              <?php $ils = lang() === 'he' && isset($p['price_ils']) && $p['price_ils'] !== null; ?><?php if ($showPrices && ($ils || $p['price_from'] !== null)): ?><?php $pr = $ils ? money((float)$p['price_ils'], 'ILS') : money((float)$p['price_from'], $p['currency']); ?><b><?= str_replace(e($pr), '<bdi dir="ltr">' . e($pr) . '</bdi>', e(t('card_from', ['price' => $pr]))) ?></b><?php endif; ?>
            </div>
          </div>
          <a class="btn btn-primary" href="<?= e(url('go/' . $p['id']) . '?l=' . $l) ?>" rel="sponsored nofollow noopener" target="_blank"><?= e(t('card_cta')) ?> <?= icon('external', 16, 'class="flip"') ?></a>
          <small><?= e(t('card_affiliate')) ?></small>
        </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
</div>

<div class="marquee-outer"><div class="marquee-band" aria-hidden="true">
  <div class="marquee">
    <?php $words = explode('|', t('marquee')); $sq = ['#FF6B5B', '#1FA59A', '#FFC93C']; for ($r = 0; $r < 2; $r++): foreach ($words as $i => $w): ?>
      <span><?= e($w) ?></span><span class="sq" style="background:<?= $sq[$i % 3] ?>"></span>
    <?php endforeach; endfor; ?>
  </div>
</div></div>

<div class="wrap">
  <section class="ages" id="ages" aria-labelledby="ages-title">
    <h2 class="h2" id="ages-title"><?= e(t('ages_title')) ?></h2>
    <p class="muted" style="margin:12px 0 0"><?= e(t('ages_lead')) ?></p>
    <div class="age-grid">
      <?php foreach ($ageLabels as $k => $label): [$bg, $sh, $fg, $stud] = $ageStyle[$k]; ?>
        <a class="age-card lift" href="<?= e(lang_home($l) . '?age=' . $k) ?>#picks" style="background:<?= $bg ?>;color:<?= $fg ?>;box-shadow:0 5px 0 <?= $sh ?>" aria-current="<?= $age === $k ? 'true' : 'false' ?>">
          <span class="studs" aria-hidden="true"><i style="background:<?= $stud ?>"></i><i style="background:<?= $stud ?>"></i></span>
          <b><?= e($label) ?></b>
          <span><?= e($ageText[$k]) ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="how" id="how" aria-labelledby="how-title">
    <div class="how-intro">
      <span class="kicker"><?= e(t('how_kicker')) ?></span>
      <h2 id="how-title"><?= e(t('how_title')) ?></h2>
      <p class="muted" style="margin:0;font-size:18px;max-width:440px"><?= e(t('how_lead')) ?></p>
    </div>
    <ol>
      <?php foreach ([1 => '#FF6B5B', 2 => '#1FA59A', 3 => '#E0A400'] as $n => $c): ?>
        <li><span class="num" style="color:<?= $c ?>">0<?= $n ?></span><div><h3><?= e(t("how_{$n}_t")) ?></h3><p><?= e(t("how_{$n}_d")) ?></p></div></li>
      <?php endforeach; ?>
    </ol>
  </section>

  <?php $soc = array_filter(['tiktok' => setting('social_tiktok'), 'instagram' => setting('social_instagram'), 'youtube' => setting('social_youtube'), 'pinterest' => setting('social_pinterest')], fn($u) => valid_http_url($u)); ?>
  <?php if ($soc): ?>
  <section class="follow" aria-labelledby="follow-title">
    <div class="follow-card">
      <img src="<?= e(asset('img/icon.svg')) ?>" alt="" width="110" height="110">
      <div>
        <h2 id="follow-title"><?= e(t('follow_title')) ?></h2>
        <p class="muted" style="margin:0"><?= e(t('follow_lead')) ?></p>
      </div>
      <div class="socials">
        <?php foreach ($soc as $k => $u): ?>
          <a class="btn btn-primary lift" href="<?= e($u) ?>" rel="noopener" target="_blank"><?= icon($k) ?><?= e(['tiktok' => 'TikTok', 'instagram' => 'Instagram', 'youtube' => 'YouTube', 'pinterest' => 'Pinterest'][$k]) ?></a>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
  <?php endif; ?>
</div>
<?php render('site/layout_bottom', ['altPath' => '']);
