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
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@500..800&family=Noto+Serif+Display:ital@0;1&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css?v=21">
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
<a class="skip" href="#main">Перейти к содержанию</a>

<header class="hdr">
  <div class="hdr-in">
    <a href="index.html" class="logo" aria-label="High Level Service — на главную"><img src="assets/img/logo.svg" alt="" width="44" height="53"><span>HIGH LEVEL<small>SERVICE</small></span></a>
    <nav class="nav" aria-label="Основная навигация">
      <div class="nav-drop"><a href="services.html">Услуги<svg aria-hidden="true" class="ic" data-icon="lucide:chevron-down" xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24"><path fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m6 9l6 6l6-6"/></svg></a>
      <div class="nav-sub">
        <a href="diplomatic.html">Дипломатические приемы</a>
        <a href="weddings.html">Свадьбы</a>
        <a href="corporate.html">Корпоративные мероприятия</a>
        <a href="catering.html">Премиальный кейтеринг</a>
      </div></div>
      <a href="about.html">О компании</a>
      <div class="nav-drop"><a href="portfolio.html">Портфолио<svg aria-hidden="true" class="ic" data-icon="lucide:chevron-down" xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24"><path fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m6 9l6 6l6-6"/></svg></a>
      <div class="nav-sub">
        <a href="portfolio.html#receptions">Приемы</a>
        <a href="portfolio.html#forums">Форумы и деловые встречи</a>
        <a href="portfolio.html#banquets">Банкеты и праздники</a>
        <a href="portfolio.html#tables">Сервировка</a>
      </div></div>
      <a href="about.html#advantages">Преимущества</a>
      <a href="reviews.html">Отзывы</a>
      <a href="contacts.html">Контакты</a>
    </nav>
    <a href="tel:+998781403505" class="phone"><svg aria-hidden="true" class="ic" data-icon="lucide:phone" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24"><path fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233a14 14 0 0 0 6.392 6.384"/></svg>+998 78 140-35-05</a>
    <a href="#contact" data-lead class="btn btn-gold">Оставить заявку<svg aria-hidden="true" class="ic" data-icon="lucide:arrow-right" xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24"><path fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14m-7-7l7 7l-7 7"/></svg></a>
    <button type="button" class="burger" aria-expanded="false" aria-controls="mnav">Меню</button>
  </div>
  <nav id="mnav" class="mnav" aria-label="Мобильная навигация" hidden>
    <a href="services.html">Услуги</a>
    <a class="mnav-sub" href="diplomatic.html">Дипломатические приемы</a><a class="mnav-sub" href="weddings.html">Свадьбы</a><a class="mnav-sub" href="corporate.html">Корпоративные мероприятия</a><a class="mnav-sub" href="catering.html">Премиальный кейтеринг</a>
    <a href="about.html">О компании</a><a href="portfolio.html">Портфолио</a>
    <a class="mnav-sub" href="portfolio.html#receptions">Приемы</a><a class="mnav-sub" href="portfolio.html#forums">Форумы и деловые встречи</a><a class="mnav-sub" href="portfolio.html#banquets">Банкеты и праздники</a><a class="mnav-sub" href="portfolio.html#tables">Сервировка</a>
    <a href="about.html#advantages">Преимущества</a><a href="reviews.html">Отзывы</a><a href="contacts.html">Контакты</a>
    <a href="tel:+998781403505" class="mnav-phone">+998 78 140-35-05</a>
    <a href="#contact" data-lead class="btn btn-red">Оставить заявку</a>
  </nav>
</header>

<main id="main" tabindex="-1">
<?php if (!empty($menu['draft'])): ?><p class="mn-draft">Черновик: посетители его не видят. Опубликовать можно кнопкой в Telegram.</p><?php endif ?><section class="hero hero-sm hero-mn">
  <div class="hero-img"><img src="assets/img/mn-hero.webp" alt="" class="on" fetchpriority="high" style="object-position: 50% 50%"></div>
  <svg class="hero-wave" aria-hidden="true" viewBox="0 0 1440 210" preserveAspectRatio="none"><defs><clipPath id="hw-clip"><rect width="1440" height="101"/></clipPath></defs><path class="hw-top" d="M0 98L0 196C120 120 250 82 420 80L420 98Z"/><path class="hw-fill" clip-path="url(#hw-clip)" d="M0 196C120 120 250 82 420 80C540 77 660 99 760 99C820 99 880 95.3 916 80A640 122 0 0 1 1440 8.5L1440 101L0 101Z"/><path d="M0 196C120 120 250 82 420 80C540 77 660 99 760 99C820 99 880 95.3 916 80A640 122 0 0 1 1440 8.5" fill="none" stroke="#be965b" stroke-width="1.4" vector-effect="non-scaling-stroke"/></svg>
  <div class="hero-in">
    <nav class="crumbs" aria-label="Вы здесь"><ol><li><a href="index.html">Главная</a></li><li aria-current="page">Меню</li></ol></nav>
    <h1<?= mb_strlen($menu['title']) > 28 ? ' class="long"' : '' ?>><?= menu_e($menu['title']) ?></h1>
    <?php $w = menu_when($menu); if ($w['date'] . $w['time'] !== ''): ?><p class="mn-when"><?php if ($w['date']): ?><span><svg aria-hidden="true" class="ic" data-icon="lucide:calendar-days" xmlns="http://www.w3.org/2000/svg" width="26" height="26" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"><path d="M8 2v3m8-3v3"/><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M3 9h18M8 13h.01M12 13h.01M16 13h.01M8 17h.01M12 17h.01M16 17h.01"/></g></svg><?= menu_e($w['date']) ?></span><?php endif; if ($w['time']): ?><span><svg aria-hidden="true" class="ic" data-icon="lucide:clock" xmlns="http://www.w3.org/2000/svg" width="26" height="26" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></g></svg><?= menu_e($w['time']) ?></span><?php endif ?></p><?php endif ?>
  </div>
</section><?= menu_html($menu) ?>

<section id="contact" class="cta">
  <div class="cta-txt">
    <h2 class="ttl">Готовы создать<br> незабываемое событие?</h2>
    <p>Оставьте заявку, и мы подберем лучшее решение<br> для вашего мероприятия.</p>
  </div>
  <form class="cta-form" data-form data-endpoint="api.php" novalidate>
    <div class="fields">
      <input class="hp" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
      <input name="name" placeholder="Ваше имя" aria-label="Ваше имя" autocomplete="name" maxlength="100" required aria-describedby="form-status">
      <input name="phone" type="tel" placeholder="Телефон" aria-label="Телефон" autocomplete="tel" maxlength="30" required aria-describedby="form-status">
      <input name="comment" placeholder="Комментарий (необязательно)" aria-label="Комментарий" maxlength="500">
    </div>
    <div class="cta-act">
      <button type="submit" class="btn btn-red btn-send">Отправить заявку<svg aria-hidden="true" class="ic" data-icon="lucide:arrow-right" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24"><path fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14m-7-7l7 7l-7 7"/></svg></button>
      <p class="form-status" id="form-status" role="status"></p>
    </div>
  </form>
</section>
</main>

<footer class="ftr">
  <div class="ftr-top">
    <a href="index.html" class="logo" aria-label="High Level Service — на главную"><img src="assets/img/logo.svg" alt="" width="44" height="53"><span>HIGH LEVEL<small>SERVICE</small></span></a>
    <nav class="nav" aria-label="Навигация в подвале">
      <a href="services.html">Услуги</a>
      <a href="about.html">О компании</a>
      <a href="portfolio.html">Портфолио</a>
      <a href="about.html#advantages">Преимущества</a>
      <a href="reviews.html">Отзывы</a>
      <a href="contacts.html">Контакты</a>
    </nav>
    <a href="tel:+998781403505" class="phone"><svg aria-hidden="true" class="ic" data-icon="lucide:phone" xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24"><path fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233a14 14 0 0 0 6.392 6.384"/></svg>+998 78 140-35-05</a>
    <div class="soc">
      <a href="https://www.instagram.com/catering_highlevel/" target="_blank" rel="noopener" aria-label="Instagram"><svg aria-hidden="true" class="ic" data-icon="lucide:instagram" xmlns="http://www.w3.org/2000/svg" width="26" height="26" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"><rect width="20" height="20" x="2" y="2" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8A4 4 0 0 1 16 11.37m1.5-4.87h.01"/></g></svg></a>
      <a href="https://www.facebook.com/HighLevelService/" target="_blank" rel="noopener" aria-label="Facebook"><svg aria-hidden="true" class="ic" data-icon="lucide:facebook" xmlns="http://www.w3.org/2000/svg" width="26" height="26" viewBox="0 0 24 24"><path fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/></svg></a>
      <a href="https://t.me/+998933923331" target="_blank" rel="noopener" aria-label="Telegram"><svg aria-hidden="true" class="ic" data-icon="lucide:send" xmlns="http://www.w3.org/2000/svg" width="26" height="26" viewBox="0 0 24 24"><path fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.03 15.76a3 3 0 0 0-1.8-1.8l-5.71-2.08a1 1 0 0 1 .1-1.8l17-7a1 1 0 0 1 1.3 1.3l-7 17a1 1 0 0 1-1.86-.04zM20.7 3.3L9.34 14.66"/></svg></a>
    </div>
  </div>
  <div class="ftr-bot">
    <p>© 2026 High Level Service. Все права защищены.</p>
    <p><a href="privacy.html">Политика конфиденциальности</a><span>|</span><a href="terms.html">Условия использования</a></p>
  </div>
</footer>
</div>
<!-- Окно заявки: открывают ссылки [data-lead], после отправки любой формы показывает «Спасибо» -->
<dialog class="lead-dlg" aria-labelledby="lead-ttl" data-lenis-prevent>
  <button type="button" class="chat-x lead-x" aria-label="Закрыть окно"><svg aria-hidden="true" class="ic" data-icon="lucide:x" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24"><path fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 6L6 18M6 6l12 12"/></svg></button>
  <form data-form data-endpoint="api.php" novalidate>
    <h2 class="ttl" id="lead-ttl">Оставить заявку</h2>
    <p class="lead-p">Перезвоним, уточним дату и число гостей, пришлем меню и расчет.</p>
    <input class="hp" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
    <input type="hidden" name="topic">
    <label>Ваше имя<input name="name" autocomplete="name" maxlength="100" required aria-describedby="lead-status"></label>
    <label>Телефон<input name="phone" type="tel" autocomplete="tel" maxlength="30" required aria-describedby="lead-status"></label>
    <label>Комментарий<input name="comment" placeholder="Дата, гости, площадка" maxlength="500"></label>
    <button type="submit" class="btn btn-red">Отправить заявку</button>
    <p class="form-status" id="lead-status" role="status"></p>
    <p class="lead-note">Отправляя заявку, вы соглашаетесь с <a href="privacy.html">политикой конфиденциальности</a>.</p>
  </form>
  <div class="lead-done" tabindex="-1" hidden>
    <h2 class="ttl">Спасибо!</h2>
    <p class="lead-p"></p>
    <a class="btn btn-red" target="_blank" rel="noopener" data-tg hidden><svg aria-hidden="true" class="ic" data-icon="tabler:brand-telegram" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24"><path fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m15 10l-4 4l6 6l4-16l-18 7l4 2l2 6l3-4"/></svg>Получить ответ в Telegram</a>
    <button type="button" class="btn btn-gold" data-close>Закрыть</button>
  </div>
</dialog>
<!-- Чат-подбор формата -->
<div class="mbtn">
  <button class="chat-fab" type="button" aria-controls="chat" aria-expanded="false" aria-label="Открыть чат"><svg aria-hidden="true" class="ic" data-icon="lucide:message-circle" xmlns="http://www.w3.org/2000/svg" width="26" height="26" viewBox="0 0 24 24"><path fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.992 16.342a2 2 0 0 1 .094 1.167l-1.065 3.29a1 1 0 0 0 1.236 1.168l3.413-.998a2 2 0 0 1 1.099.092a10 10 0 1 0-4.777-4.719"/></svg></button>
</div>
<section class="chat" id="chat" role="dialog" aria-labelledby="chat-ttl" hidden>
  <div class="chat-hd">
    <img src="assets/img/logo.svg" alt="" width="30" height="36">
    <div><p class="chat-ttl" id="chat-ttl">Подбор формата</p><p class="chat-sub">High Level Service</p></div>
    <button class="chat-x" type="button" aria-label="Закрыть чат"><svg aria-hidden="true" class="ic" data-icon="lucide:x" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24"><path fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 6L6 18M6 6l12 12"/></svg></button>
  </div>
  <div class="chat-log" role="log" aria-live="polite" data-lenis-prevent></div>
  <div class="chat-ft">
    <p class="chat-ft-t">Обсудить детали?<br>Позвоните или напишите</p>
    <a class="chat-ft-a" href="tel:+998933923331" aria-label="Позвонить: +998 93 392-33-31" title="+998 93 392-33-31"><svg aria-hidden="true" class="ic" data-icon="lucide:phone" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24"><path fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233a14 14 0 0 0 6.392 6.384"/></svg></a>
    <a class="chat-ft-a" href="https://t.me/+998933923331" target="_blank" rel="noopener" aria-label="Написать в Telegram" title="Telegram"><svg aria-hidden="true" class="ic" data-icon="tabler:brand-telegram" xmlns="http://www.w3.org/2000/svg" width="21" height="21" viewBox="0 0 24 24"><path fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m15 10l-4 4l6 6l4-16l-18 7l4 2l2 6l3-4"/></svg></a>
    <a class="chat-ft-a" href="https://wa.me/998933923331" target="_blank" rel="noopener" aria-label="Написать в WhatsApp" title="WhatsApp"><svg aria-hidden="true" class="ic" data-icon="tabler:brand-whatsapp" xmlns="http://www.w3.org/2000/svg" width="21" height="21" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"><path d="m3 21l1.65-3.8a9 9 0 1 1 3.4 2.9z"/><path d="M9 10a.5.5 0 0 0 1 0V9a.5.5 0 0 0-1 0za5 5 0 0 0 5 5h1a.5.5 0 0 0 0-1h-1a.5.5 0 0 0 0 1"/></g></svg></a>
  </div>
</section>
<script src="https://cdn.jsdelivr.net/npm/gsap@3.15.1/dist/gsap.min.js" defer></script>
<script src="https://cdn.jsdelivr.net/npm/gsap@3.15.1/dist/ScrollTrigger.min.js" defer></script>
<script src="https://cdn.jsdelivr.net/npm/lenis@1.3.31/dist/lenis.min.js" defer></script>
<script src="assets/js/main.js?v=8" defer></script>
<script src="assets/js/motion.js?v=7" defer></script>
<script src="assets/js/chat.js?v=8" defer></script>
</body>
</html>
