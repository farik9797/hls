<?php require __DIR__ . '/menu.inc.php'; $menu = menu_page(); ?>
<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow"><!-- превью: убрать при переносе на боевой домен -->
<title>Меню приема | High Level Service</title>
<meta name="description" content="Меню мероприятия, которое обслуживает High Level Service.">
<meta property="og:title" content="Меню приема | High Level Service">
<meta property="og:description" content="Меню мероприятия, которое обслуживает High Level Service.">
<link rel="icon" href="assets/img/logo.svg" type="image/svg+xml">
<meta property="og:type" content="website">
<meta property="og:site_name" content="High Level Service">
<meta property="og:locale" content="ru_RU">
<meta property="og:image" content="https://hl-service.tw1.ru/assets/img/og.jpg"><!-- при запуске hl-service.uz заменить домен -->
<meta name="twitter:card" content="summary_large_image">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@500..800&family=Noto+Serif+Display:wght@600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css?v=24">
<script>
/* Экраны шире 1440 (до 1920): вся страница масштабируется пропорционально макету, без пустых полей по бокам. */
(function () {
  var r = document.documentElement, z = 1;
  try { if (sessionStorage.hlsIntro) r.classList.remove('is-loading'); } catch (e) {} /* заставку уже видели в этой вкладке */
  function fit() {
    var n = Math.min(Math.max(r.clientWidth / 1440, 1), 4 / 3);
    if (n === z) return;
    z = n; r.style.setProperty('--z', n);
    if (window.ScrollTrigger) ScrollTrigger.refresh();
  }
  fit();
  if (window.ResizeObserver) new ResizeObserver(fit).observe(r); else addEventListener('resize', fit);
})();
</script>
</head>
<body>
<!-- Собрано tools/build-pages.py, руками не править -->
<div class="page" id="top">

<main id="main" tabindex="-1">
<?php if (!empty($menu['draft'])): ?><p class="mn-draft">Черновик: посетители его не видят. Опубликовать можно кнопкой в Telegram.</p><?php endif ?><section class="hero hero-sm hero-mn">
  <div class="hero-img"><img src="assets/img/mn-hero.webp" alt="" class="on" fetchpriority="high" style="object-position: 50% 50%"></div>
  <svg class="hero-wave" aria-hidden="true" viewBox="0 0 1440 210" preserveAspectRatio="none"><defs><clipPath id="hw-clip"><rect width="1440" height="101"/></clipPath></defs><path class="hw-top" d="M0 98L0 196C120 120 250 82 420 80L420 98Z"/><path class="hw-fill" clip-path="url(#hw-clip)" d="M0 196C120 120 250 82 420 80C540 77 660 99 760 99C820 99 880 95.3 916 80A640 122 0 0 1 1440 8.5L1440 101L0 101Z"/><path d="M0 196C120 120 250 82 420 80C540 77 660 99 760 99C820 99 880 95.3 916 80A640 122 0 0 1 1440 8.5" fill="none" stroke="#be965b" stroke-width="1.4" vector-effect="non-scaling-stroke"/></svg>
  <div class="hero-in">
    <div class="logo"><img src="assets/img/logo.svg" alt="" width="44" height="53"><span>HIGH LEVEL<small>SERVICE</small></span></div>
    <h1<?= mb_strlen($menu['title']) > 28 ? ' class="long"' : '' ?>><?= menu_e($menu['title']) ?></h1>
    <?php $w = menu_when($menu); if ($w['date'] . $w['time'] !== ''): ?><p class="mn-when"><?php if ($w['date']): ?><span><svg aria-hidden="true" class="ic" data-icon="lucide:calendar-days" xmlns="http://www.w3.org/2000/svg" width="26" height="26" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"><path d="M8 2v3m8-3v3"/><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M3 9h18M8 13h.01M12 13h.01M16 13h.01M8 17h.01M12 17h.01M16 17h.01"/></g></svg><?= menu_e($w['date']) ?></span><?php endif; if ($w['time']): ?><span><svg aria-hidden="true" class="ic" data-icon="lucide:clock" xmlns="http://www.w3.org/2000/svg" width="26" height="26" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></g></svg><?= menu_e($w['time']) ?></span><?php endif ?></p><?php endif ?>
  </div>
</section><?= menu_html($menu) ?>

</main>

</div>
</body>
</html>
