<?php
render('site/layout_top', ['altPath' => '', 'title' => t('not_found') . ' – Owlio Toys']);
?>
<div class="notfound">
  <img src="<?= e(asset('img/icon.svg')) ?>" alt="" width="140" height="140">
  <h1 class="h2"><?= e(t('not_found')) ?></h1>
  <p class="muted" style="margin:0"><?= e(t('not_found_text')) ?></p>
  <a class="btn btn-primary btn-lg lift" href="<?= e(lang_home(lang())) ?>"><?= e(t('back_home')) ?></a>
</div>
<?php render('site/layout_bottom', ['altPath' => '']);
