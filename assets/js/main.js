// Прелоадер: проигрываем заставку и по её окончании плавно показываем сайт.
// Ролик ускорен до ~2,6 с, и дольше 3,5 с заставка не держится ни на какой сети. Сайт открывается сразу, если включено
// «уменьшить движение», автозапуск запрещён (энергосбережение iOS) или посетитель кликнул / нажал Esc или Tab.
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
  setTimeout(finish, 3500);
  const fast = () => { v.playbackRate = Math.max(1, v.duration / 2.6); };
  v.readyState ? fast() : v.addEventListener('loadedmetadata', fast, { once: true });
  v.addEventListener('ended', finish);
  v.addEventListener('error', finish);
  v.play()?.catch(finish);
  pre.addEventListener('click', finish);
  document.addEventListener('keydown', e => { if (e.key === 'Escape' || e.key === 'Tab') finish(); });
}

// Слайдеры: если лента прокручивается (планшет, телефон), стрелки листают её; если всё помещается — переставляют карточки по кругу.
document.querySelectorAll('[data-slider]').forEach(s => {
  const t = s.querySelector('.track');
  const go = dir => {
    const max = t.scrollWidth - t.clientWidth;
    if (max < 2) return dir > 0 ? t.append(t.firstElementChild) : t.prepend(t.lastElementChild);
    const edge = dir > 0 ? t.scrollLeft > max - 2 : t.scrollLeft < 2;
    t.scrollTo({ left: edge ? (dir > 0 ? 0 : max) : t.scrollLeft + dir * t.firstElementChild.offsetWidth,
      behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
  };
  s.querySelector('[data-next]')?.addEventListener('click', () => go(1));
  s.querySelector('[data-prev]')?.addEventListener('click', () => go(-1));
});

// Шапка едет за страницей: после начала прокрутки получает фон. Кнопка чата на телефоне и планшете прячется,
// пока листают вниз, чтобы не закрывать ролики и ссылки (стили — в style.css).
let lastY = scrollY;
const onScroll = () => {
  const c = document.documentElement.classList;
  c.toggle('is-stuck', scrollY > 24);
  if (Math.abs(scrollY - lastY) < 8) return;
  c.toggle('is-down', scrollY > lastY && scrollY > 200);
  lastY = scrollY;
};
addEventListener('scroll', onScroll, { passive: true }); onScroll();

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

// Формы заявки: внизу страницы и в окне. Обработчик — api.php на хостинге.
const PHONE = '+998 78 140-35-05';
const lead = document.querySelector('.lead-dlg'), leadForm = lead.querySelector('form'), leadDone = lead.querySelector('.lead-done');
// На GitHub Pages нет PHP: отправить заявку некуда, говорим об этом честно. Используется и в chat.js.
const leadEndpoint = location.hostname.endsWith('github.io') ? '' : leadForm.dataset.endpoint;

const showLead = done => { leadForm.hidden = done; leadDone.hidden = !done; if (!lead.open) lead.showModal(); };
document.addEventListener('click', e => {
  const a = e.target.closest('[data-lead]');
  if (!a) return;
  e.preventDefault(); e.stopPropagation(); // без JS ссылка ведёт к форме внизу; Lenis не должен прокручивать к якорю
  leadForm.elements.topic.value = a.dataset.lead;
  leadForm.querySelector('.ttl').textContent = a.dataset.lead ? `Заявка: ${a.dataset.lead.toLowerCase()}` : 'Оставить заявку';
  if (mnav.contains(a)) { mnav.hidden = true; burger.setAttribute('aria-expanded', false); }
  showLead(false);
  if (matchMedia('(hover: hover)').matches) leadForm.elements.name.focus(); // на телефоне фокус сразу открыл бы клавиатуру
}, true);
lead.addEventListener('click', e => { if (e.target === lead || e.target.closest('.lead-x, [data-close]')) lead.close(); });

document.querySelectorAll('[data-form]').forEach(form => {
  const status = form.querySelector('.form-status'), send = form.querySelector('[type="submit"]');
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
    if (!leadEndpoint) return say(`Это превью сайта, заявка не отправлена. Позвоните нам: ${PHONE}`, 'error');

    send.disabled = true; send.setAttribute('aria-busy', 'true'); say('Отправляем заявку…');
    try {
      const res = await postLead(new FormData(form));
      form.reset(); say('');
      leadDone.querySelector('.lead-p').textContent = res.queued ? queuedText(res.id) : `Заявка №${res.id} у менеджера. Перезвоним по указанному номеру.`;
      const tg = leadDone.querySelector('[data-tg]');
      tg.hidden = !res.tg; if (res.tg) tg.href = res.tg;
      showLead(true); leadDone.focus();
    } catch (err) {
      say(err.message, 'error');
    } finally {
      send.disabled = false; send.removeAttribute('aria-busy');
    }
  });
});

// Отправка заявки с формы, из окна и из чата. Ошибка — с текстом для посетителя.
async function postLead(data) {
  let r, res;
  try {
    r = await fetch(leadEndpoint, { method: 'POST', body: data, signal: AbortSignal.timeout(15000) });
    res = await r.json();
  } catch { throw new Error(`Не удалось отправить заявку. Проверьте интернет и попробуйте еще раз или позвоните: ${PHONE}`); }
  if (!r.ok || !res.ok) throw new Error(res.error || `Не удалось отправить заявку. Позвоните нам: ${PHONE}`);
  return res;
}
// Заявка сохранена на сервере, но в Telegram менеджеров пока не ушла.
function queuedText(id) { return `Заявку №${id} сохранили, но менеджер увидит ее не сразу. Если срочно, позвоните: ${PHONE}`; }

// Видео первого экрана: появляется поверх фото, когда готово играть. При «уменьшить движение» и экономии трафика остаётся фото.
(() => {
  const v = document.querySelector('.hero-img video');
  if (!v || matchMedia('(prefers-reduced-motion: reduce)').matches || (navigator.connection && navigator.connection.saveData)) return;
  v.muted = true; // без этого iOS не даёт автозапуск
  v.addEventListener('playing', () => v.classList.add('on'), { once: true });
  const run = () => new IntersectionObserver(([e]) => { if (e.isIntersecting) v.play().catch(() => {}); else v.pause(); }).observe(v);
  // после заставки, чтобы видео не мешало ей загрузиться и не шло, пока его не видно
  if (document.documentElement.classList.contains('is-loading')) document.addEventListener('hls:ready', run, { once: true });
  else run();
})();
