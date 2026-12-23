// Прелоадер: проигрываем заставку и по её окончании плавно показываем сайт.
// Сайт открывается сразу, если: включено «уменьшить движение», видео не стартовало за 3 с (медленная сеть,
// запрет автозапуска в режиме энергосбережения iOS) или посетитель кликнул / нажал Esc или Tab.
const pre = document.querySelector('.preloader');
if (pre && !document.documentElement.classList.contains('is-loading')) pre.remove(); // заставку уже видели (sessionStorage, скрипт в <head>)
else if (pre) {
  const v = pre.querySelector('video');
  let done = false;
  const finish = () => {
    if (done) return;
    done = true;
    try { sessionStorage.hlsIntro = 1; } catch {}
    pre.classList.add('is-done');
    document.documentElement.classList.remove('is-loading');
    document.dispatchEvent(new Event('hls:ready')); // motion.js запускает анимацию первого экрана
    setTimeout(() => pre.remove(), 1000);
  };
  if (matchMedia('(prefers-reduced-motion: reduce)').matches || v.ended) finish();
  const stall = setTimeout(finish, 3000);
  v.addEventListener('playing', () => { clearTimeout(stall); setTimeout(finish, (v.duration - v.currentTime + 1) * 1000 || 10000); }, { once: true });
  v.addEventListener('ended', finish);
  v.addEventListener('error', finish);
  v.play()?.catch(finish);
  pre.addEventListener('click', finish);
  document.addEventListener('keydown', e => { if (e.key === 'Escape' || e.key === 'Tab') finish(); });
}

// Слайдеры: стрелки переставляют карточки по кругу (макет статичный, этого достаточно).
document.querySelectorAll('[data-slider]').forEach(s => {
  const t = s.querySelector('.track');
  s.querySelector('[data-next]')?.addEventListener('click', () => t.append(t.firstElementChild));
  s.querySelector('[data-prev]')?.addEventListener('click', () => t.prepend(t.lastElementChild));
});

const burger = document.querySelector('.burger'), mnav = document.getElementById('mnav');
burger.addEventListener('click', () => {
  const open = mnav.hidden;
  mnav.hidden = !open; burger.setAttribute('aria-expanded', open);
});
mnav.addEventListener('click', e => { if (e.target.closest('a')) { mnav.hidden = true; burger.setAttribute('aria-expanded', false); } });
document.addEventListener('keydown', e => { if (e.key === 'Escape' && !mnav.hidden) { mnav.hidden = true; burger.setAttribute('aria-expanded', false); burger.focus(); } });

// Видео в окне: кнопка в первом экране (видна, только когда в data-video вписана ссылка: embed YouTube/Vimeo или .mp4) и ролики Instagram.
const play = document.querySelector('.play'), dlg = document.querySelector('.video-dlg'), box = dlg?.querySelector('.video-box');
let opener = null;
if (play?.dataset.video) play.hidden = false;
if (dlg) {
  document.addEventListener('click', e => {
    const el = e.target.closest('[data-video]');
    if (!el?.dataset.video) return;
    e.preventDefault(); // без JS плитка Instagram просто открывает пост
    const url = el.dataset.video; opener = el;
    dlg.classList.toggle('is-tall', el.hasAttribute('data-tall'));
    box.innerHTML = /\.(mp4|webm)(\?|$)/i.test(url)
      ? `<video src="${encodeURI(url)}" controls autoplay playsinline></video>`
      : `<iframe src="${encodeURI(url)}" title="Видео о High Level Service" allow="autoplay; fullscreen; picture-in-picture"></iframe>`;
    dlg.showModal();
  });
  dlg.querySelector('.video-close').addEventListener('click', () => dlg.close());
  dlg.addEventListener('click', e => { if (e.target === dlg) dlg.close(); });
  dlg.addEventListener('close', () => { box.innerHTML = ''; opener?.focus(); }); // остановить видео при закрытии
}

// Отзывы: стрелка и точки появляются, только если отзывов больше одного.
const reviews = [...document.querySelectorAll('.rv')];
if (reviews.length > 1) {
  const next = document.querySelector('[data-rv-next]'), dots = document.querySelector('.reviews .dots');
  let cur = 0;
  dots.innerHTML = reviews.map(() => '<i></i>').join('');
  const show = i => {
    cur = i;
    reviews.forEach((r, k) => { r.hidden = k !== i; });
    [...dots.children].forEach((d, k) => d.classList.toggle('on', k === i));
  };
  next.hidden = dots.hidden = false;
  next.addEventListener('click', () => show((cur + 1) % reviews.length));
  document.querySelector('.rv-row').setAttribute('aria-live', 'polite');
  show(0);
}

// Маска телефона для всех полей type="tel" (форма и чат): +998 90 123-45-67.
// Номер с другим кодом страны («+7…», «+82…») вводится без маски — на сайт пишут и посольства.
function maskPhone(v) {
  if (v.lastIndexOf('+') > 0) v = v.slice(v.lastIndexOf('+')); // набрали «+…» поверх подставленного «+998 »
  let d = v.replace(/\D/g, '');
  if (!d) return v.trim() === '+' ? '+' : '';
  if (d.startsWith('998')) d = d.slice(3);
  else if (v.trim().startsWith('+')) return '+' + d.slice(0, 15);
  d = d.slice(0, 9);
  let out = '+998';
  if (d) out += ' ' + d.slice(0, 2);
  if (d.length > 2) out += ' ' + d.slice(2, 5);
  if (d.length > 5) out += '-' + d.slice(5, 7);
  if (d.length > 7) out += '-' + d.slice(7, 9);
  return out;
}
// Узбекский номер — ровно 12 цифр с 998, иностранный — от 9 цифр. Используется и в chat.js.
function phoneOk(v) { const d = v.replace(/\D/g, ''); return d.startsWith('998') ? d.length === 12 : d.length >= 9; }
document.addEventListener('input', e => {
  const i = e.target;
  if (i.type !== 'tel' || e.inputType?.startsWith('delete') && !/\d$/.test(i.value)) return; // стирание разделителя не форматируем, иначе он «возвращается»
  const m = maskPhone(i.value);
  if (m !== i.value) i.value = m;
});
// Вставка номера целиком в пустое поле (или поверх «+998 ») заменяет его, а не дописывается к префиксу.
document.addEventListener('paste', e => {
  const i = e.target;
  if (i.type !== 'tel' || !/^(\+998\s*)?$/.test(i.value)) return;
  e.preventDefault();
  i.value = maskPhone(e.clipboardData.getData('text'));
});
document.addEventListener('focusin', e => { if (e.target.type === 'tel' && !e.target.value) e.target.value = '+998 '; });
document.addEventListener('focusout', e => { if (e.target.type === 'tel' && /^\+998\s*$/.test(e.target.value)) e.target.value = ''; });

// Форма заявки. Обработчик задаётся в data-endpoint (при переносе на WP — admin-ajax или REST).
const form = document.querySelector('[data-form]');
const status = form.querySelector('.form-status'), send = form.querySelector('[type="submit"]');
const PHONE = '+998 78 140-35-05';
const say = (text, kind = '') => { status.textContent = text; status.dataset.kind = kind; };

form.addEventListener('input', e => {
  if (e.target.getAttribute('aria-invalid')) { e.target.removeAttribute('aria-invalid'); if (status.dataset.kind === 'error') say(''); }
});

form.addEventListener('submit', async e => {
  e.preventDefault();
  if (send.disabled) return;
  const { name, phone } = form.elements, bad = [];
  if (name.value.trim().length < 2) bad.push([name, 'имя']);
  if (!phoneOk(phone.value)) bad.push([phone, 'телефон полностью']);
  form.querySelectorAll('[aria-invalid]').forEach(i => i.removeAttribute('aria-invalid'));
  if (bad.length) {
    bad.forEach(([i]) => i.setAttribute('aria-invalid', 'true'));
    bad[0][0].focus();
    return say('Укажите ' + bad.map(b => b[1]).join(' и ') + '.', 'error');
  }
  // shortcut: без data-endpoint (статичное превью) заявку отправить некуда — говорим об этом честно.
  if (!form.dataset.endpoint) return say(`Это превью сайта, заявка не отправлена. Позвоните нам: ${PHONE}`, 'error');

  send.disabled = true; send.setAttribute('aria-busy', 'true'); say('Отправляем заявку…');
  try {
    const r = await fetch(form.dataset.endpoint, { method: 'POST', body: new FormData(form), signal: AbortSignal.timeout(15000) });
    if (!r.ok) throw new Error(r.status);
    const res = await r.json().catch(() => ({}));
    form.reset();
    say('Заявка отправлена. Мы свяжемся с вами по указанному телефону.', 'ok');
    if (res.tg) status.append(' Предложение можно получить и в ', Object.assign(document.createElement('a'), { href: res.tg, target: '_blank', rel: 'noopener', textContent: 'Telegram' }), '.');
  } catch {
    say(`Не удалось отправить заявку. Проверьте интернет и попробуйте ещё раз или позвоните: ${PHONE}`, 'error');
  } finally {
    send.disabled = false; send.removeAttribute('aria-busy');
  }
});

// Слайды первого экрана: растворение раз в 6 с, без кнопок. При «уменьшить движение» остаётся первое фото.
(() => {
  const slides = [...document.querySelectorAll('.hero-img img')];
  if (slides.length < 2 || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  let i = 0;
  const run = () => setInterval(() => {
    const next = slides[(i + 1) % slides.length];
    if (document.hidden || !next.complete) return; // не показываем недогруженное фото
    slides[i].classList.remove('on'); next.classList.add('on');
    i = slides.indexOf(next);
  }, 6000);
  // отсчёт — после заставки, иначе первое фото сменится, пока его не видно
  if (document.documentElement.classList.contains('is-loading')) document.addEventListener('hls:ready', run, { once: true });
  else run();
})();
