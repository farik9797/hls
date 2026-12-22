// Чат-подбор формата: бот задаёт вопросы кнопками, показывает варианты услуг и собирает контакт.
// Заявка уходит туда же, куда форма в «Контактах» (data-endpoint у [data-form]).

// Варианты по форматам. Сюда HLS вписывает свои пакеты: название, состав, цену («по запросу», если без цены).
// shortcut: варианты-заглушки до получения состава и цен от клиента; при переносе на WP — вынести в ACF.
const OFFERS = {
  'Кофе-брейк': [
    { title: 'Кофе-брейк · вариант 1', text: '[состав уточнить]', price: 'Цена по запросу' },
    { title: 'Кофе-брейк · вариант 2', text: '[состав уточнить]', price: 'Цена по запросу' },
  ],
  'Фуршет': [
    { title: 'Фуршет · вариант 1', text: '[состав уточнить]', price: 'Цена по запросу' },
    { title: 'Фуршет · вариант 2', text: '[состав уточнить]', price: 'Цена по запросу' },
  ],
  'Банкет': [
    { title: 'Банкет · вариант 1', text: '[состав уточнить]', price: 'Цена по запросу' },
    { title: 'Банкет · вариант 2', text: '[состав уточнить]', price: 'Цена по запросу' },
  ],
  'Обед или бизнес-ланч': [
    { title: 'Обед · вариант 1', text: '[состав уточнить]', price: 'Цена по запросу' },
    { title: 'Обед · вариант 2', text: '[состав уточнить]', price: 'Цена по запросу' },
  ],
  'Свадьба': [
    { title: 'Свадьба · вариант 1', text: '[состав уточнить]', price: 'Цена по запросу' },
  ],
  'Дипломатический приём': [
    { title: 'Приём · вариант 1', text: '[состав уточнить]', price: 'Цена по запросу' },
  ],
};

const STEPS = [
  { key: 'Формат', q: 'Здравствуйте! Подберу формат и передам менеджеру, он пришлёт предложение. Что планируете?', opts: [...Object.keys(OFFERS), 'Другое'] },
  { key: 'Гостей', q: 'Сколько будет гостей?', opts: ['До 30', '30–100', '100–300', 'Больше 300'] },
  { key: 'Когда', q: 'Когда мероприятие?', opts: ['В ближайшие две недели', 'В течение месяца', 'Позже', 'Дата пока не известна'] },
];

const fab = document.querySelector('.chat-fab'), chat = document.getElementById('chat');
if (fab && chat) {
  const log = chat.querySelector('.chat-log');
  const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const PHONE = '+998 78 140-35-05';
  const answers = {};
  let started = false;

  const el = (tag, cls, text) => { const e = document.createElement(tag); if (cls) e.className = cls; if (text != null) e.textContent = text; return e; };
  const scroll = () => { log.scrollTop = log.scrollHeight; };
  const add = node => { log.append(node); scroll(); return node; };
  const user = text => add(el('p', 'msg msg-me', text));
  // «Печатает…» перед ответом бота — без задержки при «уменьшить движение».
  const bot = text => new Promise(done => {
    const dots = add(el('p', 'msg msg-bot is-typing', 'Печатает…'));
    setTimeout(() => { dots.classList.remove('is-typing'); dots.textContent = text; scroll(); done(dots); }, calm ? 0 : 550);
  });
  // Фокус на кнопки и поля переводим только там, где есть мышь: на телефоне фокус на поле сразу открыл бы клавиатуру.
  const fine = matchMedia('(hover: hover)').matches;
  const focus = node => { if (fine) node.focus({ preventScroll: true }); };
  const choose = (opts, pick) => {
    const box = add(el('div', 'chat-opts'));
    opts.forEach(o => {
      const b = box.appendChild(el('button', 'chat-opt', o));
      b.type = 'button';
      b.addEventListener('click', () => { box.remove(); user(o); pick(o); });
    });
    focus(box.firstChild);
  };

  const ask = async i => {
    if (i === STEPS.length) return offers();
    const s = STEPS[i];
    await bot(s.q);
    choose(s.opts, v => { answers[s.key] = v; ask(i + 1); });
  };

  const offers = async () => {
    const list = OFFERS[answers['Формат']];
    if (!list) { answers['Вариант'] = 'индивидуальный'; return contact(); }
    const intro = await bot(`Варианты для формата «${answers['Формат'].toLowerCase()}». Выберите подходящий, а меню и цену менеджер пришлёт отдельно.`);
    const box = add(el('div', 'chat-offers'));
    const pick = v => { box.remove(); user(v); answers['Вариант'] = v; contact(); };
    list.forEach(o => {
      const c = box.appendChild(el('div', 'offer'));
      c.append(el('p', 'offer-ttl', o.title), el('p', 'offer-txt', o.text), el('p', 'offer-price', o.price));
      const b = c.appendChild(el('button', 'chat-opt', 'Выбрать'));
      b.type = 'button'; b.setAttribute('aria-label', 'Выбрать: ' + o.title);
      b.addEventListener('click', () => pick(o.title));
    });
    const own = box.appendChild(el('button', 'chat-opt', 'Нужен свой вариант'));
    own.type = 'button';
    own.addEventListener('click', () => pick('Нужен свой вариант'));
    log.scrollTop = intro.offsetTop - 18; // карточки длинные: показываем их с начала, а не с конца
    focus(box.querySelector('button'));
  };

  const contact = async () => {
    await bot('Куда прислать предложение? Оставьте имя и телефон.');
    const f = add(el('form', 'chat-form'));
    f.noValidate = true;
    f.innerHTML = `
      <input class="hp" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
      <input name="name" placeholder="Ваше имя" aria-label="Ваше имя" autocomplete="name" maxlength="100">
      <input name="phone" type="tel" placeholder="Телефон" aria-label="Телефон" autocomplete="tel" maxlength="30">
      <fieldset class="chat-via"><legend>Как удобнее получить</legend>
        <label><input type="radio" name="via" value="Telegram" checked><span>Telegram</span></label>
        <label><input type="radio" name="via" value="WhatsApp"><span>WhatsApp</span></label>
        <label><input type="radio" name="via" value="Звонок"><span>Звонок</span></label>
      </fieldset>
      <input name="comment" placeholder="Пожелания (необязательно)" aria-label="Пожелания" maxlength="500">
      <button type="submit" class="btn btn-red">Отправить</button>
      <p class="chat-status" role="status"></p>`;
    const st = f.querySelector('.chat-status'), send = f.querySelector('[type="submit"]');
    const say = (t, kind = '') => { st.textContent = t; st.dataset.kind = kind; scroll(); };
    focus(f.elements.name);

    f.addEventListener('submit', async e => {
      e.preventDefault();
      if (send.disabled) return;
      const { name, phone } = f.elements, bad = [];
      if (name.value.trim().length < 2) bad.push([name, 'имя']);
      if (phone.value.replace(/\D/g, '').length < 9) bad.push([phone, 'телефон (не меньше 9 цифр)']);
      f.querySelectorAll('[aria-invalid]').forEach(i => i.removeAttribute('aria-invalid'));
      if (bad.length) {
        bad.forEach(([i]) => i.setAttribute('aria-invalid', 'true'));
        bad[0][0].focus();
        return say('Укажите ' + bad.map(b => b[1]).join(' и ') + '.', 'error');
      }
      const endpoint = document.querySelector('[data-form]')?.dataset.endpoint;
      if (!endpoint) return say(`Это превью сайта, заявка не отправлена. Позвоните нам: ${PHONE}`, 'error');

      const data = new FormData(f);
      const brief = Object.entries(answers).map(([k, v]) => `${k}: ${v}`).concat(`Связаться: ${data.get('via')}`);
      if (data.get('comment')) brief.push('Пожелания: ' + data.get('comment'));
      data.set('comment', brief.join('\n'));
      data.set('source', 'chat');
      send.disabled = true; send.setAttribute('aria-busy', 'true'); say('Отправляем…');
      try {
        const r = await fetch(endpoint, { method: 'POST', body: data, signal: AbortSignal.timeout(15000) });
        if (!r.ok) throw new Error(r.status);
        const res = await r.json().catch(() => ({}));
        f.remove();
        const via = data.get('via');
        if (via === 'Telegram' && res.tg) { // ссылка с кодом заявки: по «Старт» бот узнаёт клиента и пришлёт предложение
          await bot('Спасибо! Заявку передали менеджеру. Откройте наш бот в Telegram и нажмите «Старт», предложение придёт туда.');
          const a = add(el('a', 'chat-opt chat-link', 'Открыть бот в Telegram'));
          Object.assign(a, { href: res.tg, target: '_blank', rel: 'noopener' });
        } else await bot(`Спасибо! Заявку передали менеджеру. ${via === 'Звонок' ? 'Он позвонит вам' : 'Предложение пришлём в ' + via}.`);
      } catch {
        say(`Не получилось отправить. Проверьте интернет и попробуйте ещё раз или позвоните: ${PHONE}`, 'error');
      } finally {
        send.disabled = false; send.removeAttribute('aria-busy');
      }
    });
  };

  // Мультикнопка: круглая кнопка раскрывает список (чат, Telegram, телефоны).
  const list = document.getElementById('mbtn-list');
  const tg = list.querySelector('[data-tg]');
  if (tg.getAttribute('href')) tg.parentElement.hidden = false; // пустой href = бот ещё не создан
  const menu = on => {
    list.hidden = !on;
    fab.setAttribute('aria-expanded', on);
    if (on) focus(list.querySelector('.mbtn-item'));
  };
  fab.addEventListener('click', () => menu(list.hidden));
  list.addEventListener('click', e => { if (e.target.closest('a')) menu(false); });
  document.addEventListener('click', e => { if (!list.hidden && !e.target.closest('.mbtn')) menu(false); });
  document.addEventListener('keydown', e => { if (e.key === 'Escape' && !list.hidden) { menu(false); fab.focus(); } });

  const open = on => {
    chat.hidden = !on;
    document.documentElement.classList.toggle('chat-open', on);
    if (!on) return fab.focus();
    menu(false);
    if (!started) { started = true; ask(0); }
    else (chat.querySelector('.chat-log button, .chat-log input') || chat.querySelector('.chat-x')).focus({ preventScroll: true });
  };
  list.querySelector('[data-chat-open]').addEventListener('click', () => open(true));
  chat.querySelector('.chat-x').addEventListener('click', () => open(false));
  chat.addEventListener('keydown', e => { if (e.key === 'Escape') open(false); });
}
