// Плавный скролл (Lenis) и появление блоков при прокрутке (GSAP + ScrollTrigger).
// Если библиотеки не загрузились или включено «уменьшить движение» — сайт работает как раньше, всё видно сразу.
(() => {
  if (!window.gsap || !window.ScrollTrigger || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  gsap.registerPlugin(ScrollTrigger);
  gsap.config({ nullTargetWarn: false }); // на внутренних страницах есть не все блоки главной
  const root = document.documentElement;
  const ease = 'expo.out';

  // Плавный скролл колесом мыши; на тач-экранах остаётся родная прокрутка.
  let lenis = null;
  if (window.Lenis) {
    lenis = new Lenis({ anchors: { offset: innerWidth < 1280 ? -76 : 0 } }); // -76: высота липкой шапки на планшете и телефоне
    lenis.on('scroll', ScrollTrigger.update);
    gsap.ticker.add(t => lenis.raf(t * 1000));
    gsap.ticker.lagSmoothing(0);
    if (root.classList.contains('is-loading')) lenis.stop();
  }

  // Первый экран: стартует вместе с растворением заставки.
  const intro = gsap.timeline({ paused: true, defaults: { ease, duration: 1.3 } })
    .from('.hero-img img', { scale: 1.12, duration: 2.4 }, 0)
    .from('.hdr', { y: -24, autoAlpha: 0, duration: 1 }, 0.15)
    .from(['.eyebrow', '.hero h1', '.lead', '.hero-act'], { y: 40, autoAlpha: 0, stagger: 0.12 }, 0.25);
  const start = () => { lenis?.start(); intro.play(); };
  if (root.classList.contains('is-loading')) document.addEventListener('hls:ready', start, { once: true });
  else start();

  // Появление при прокрутке: один раз, когда верх блока доходит до 85% высоты экрана.
  // opacity, а не autoAlpha: visibility: hidden убирает ссылки и поля из обхода клавишей Tab.
  const reveal = (targets, vars = {}, trigger) => {
    const els = gsap.utils.toArray(targets);
    if (!els.length) return;
    gsap.from(els, { y: 48, opacity: 0, duration: 1.2, ease, stagger: 0.1, ...vars,
      scrollTrigger: { trigger: trigger || els[0], start: 'top 85%', once: true } });
  };

  gsap.utils.toArray('main .ttl, main .sub').forEach(el => { if (!el.closest('.about')) reveal(el, { y: 28 }); });
  reveal('.cards .card', { y: 80, stagger: 0.12 }, '.cards');
  reveal('.about-txt > *', { stagger: 0.1 }, '.about-txt');
  reveal('.stat', { x: 40, y: 0, stagger: 0.12 }, '.stats');
  reveal('.dishes .track img', { y: 60, stagger: 0.1 }, '.dishes');
  reveal('.adv-row > div', { y: 40, stagger: 0.1 }, '.adv-row');
  reveal('.projects .track img', { y: 60, stagger: 0.08 }, '.projects .track');
  reveal('.rv', { x: -50, y: 0 });
  reveal(['.insta-grid .ig', '.insta-btn'], { y: 30, stagger: 0.06 }, '.insta-grid');
  reveal('.cta', { y: 60, scale: 0.97 });
  // Внутренние страницы: дети [data-rise] появляются по очереди.
  gsap.utils.toArray('[data-rise]').forEach(el => reveal([...el.children].filter(c => !c.matches('.ttl')), { y: 40 }, el));
  reveal('.svc-grid .card', { y: 60, stagger: 0.1 }, '.svc-grid');

  // Фото «О компании» раскрывается шторкой слева направо.
  if (document.querySelector('.about')) {
    gsap.fromTo('.about-img', { clipPath: 'inset(0 100% 0 0)' }, { clipPath: 'inset(0 0% 0 0)', duration: 1.6, ease: 'expo.inOut',
      scrollTrigger: { trigger: '.about', start: 'top 80%', once: true }, clearProps: 'clipPath' });
    gsap.set('.about-img img', { scale: 1.12 }); // запас по краям под параллакс ниже
    gsap.from('.about-img img', { scale: 1.3, duration: 2, ease, scrollTrigger: { trigger: '.about', start: 'top 80%', once: true } });
  }

  // Счётчики: 15+, 8+, 1000+ набираются от нуля.
  document.querySelectorAll('.stat b').forEach(b => {
    const [, num, rest] = b.textContent.match(/^(\d+)(.*)$/) || [];
    if (!num) return;
    const o = { v: 0 };
    gsap.to(o, { v: +num, duration: 2, ease: 'power2.out', onUpdate: () => { b.textContent = Math.round(o.v) + rest; },
      scrollTrigger: { trigger: '.stats', start: 'top 85%', once: true } });
  });

  // Параллакс: фото и декор отстают от прокрутки. decor-flowers и decor-satin не двигаем:
  // в них запечены карточки и стрелки из макета, при сдвиге они вылезут из-под настоящих.
  const drift = (target, trigger, from, to, start = 'top bottom') => document.querySelector(trigger) && gsap.fromTo(target, from, { ...to, ease: 'none',
    scrollTrigger: { trigger, start, end: 'bottom top', scrub: true } });
  drift('.hero-img img', '.hero', { yPercent: 0 }, { yPercent: 12 }, 'top top'); // уходит вниз медленнее страницы; зазор сверху всегда за экраном
  drift('.about-img img', '.about', { yPercent: -4.5 }, { yPercent: 4.5 }); // в пределах запаса scale 1.12
  if (innerWidth >= 1280) drift('.reviews-flowers', '.reviews', { y: -24 }, { y: 24 }); // ниже 1280 букет скрыт
  addEventListener('load', () => ScrollTrigger.refresh());
})();
