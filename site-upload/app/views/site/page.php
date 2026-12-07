<?php
/** @var array $page */
$alt = 'page/' . $page['slug'];
render('site/layout_top', ['altPath' => $alt, 'title' => $page['title'] . ' – Owlio Toys']);
?>
<div class="page">
  <h1><?= e($page['title']) ?></h1>
  <article><?= md((string)$page['body']) ?></article>
</div>
<?php render('site/layout_bottom', ['altPath' => $alt]);
