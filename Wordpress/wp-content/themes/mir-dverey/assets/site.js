(() => {
  'use strict';
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const behavior = reducedMotion ? 'instant' : 'smooth';

  const hero = document.querySelector('.md-hero');
  if (hero) {
    const slides = [...hero.querySelectorAll('.md-slide')];
    let current = 0;
    let timer;
    const show = (index) => {
      current = (index + slides.length) % slides.length;
      slides.forEach((slide, i) => {
        slide.classList.toggle('is-active', i === current);
        slide.setAttribute('aria-hidden', String(i !== current));
      });
    };
    const stop = () => window.clearInterval(timer);
    const start = () => { stop(); if (!reducedMotion) timer = window.setInterval(() => show(current + 1), 5000); };
    hero.querySelector('.md-slide-prev')?.addEventListener('click', () => { show(current - 1); start(); });
    hero.querySelector('.md-slide-next')?.addEventListener('click', () => { show(current + 1); start(); });
    hero.addEventListener('mouseenter', stop);
    hero.addEventListener('mouseleave', start);
    hero.addEventListener('focusin', stop);
    hero.addEventListener('focusout', start);
    let touchX;
    hero.addEventListener('touchstart', (event) => { touchX = event.changedTouches[0].clientX; }, { passive: true });
    hero.addEventListener('touchend', (event) => {
      const distance = event.changedTouches[0].clientX - touchX;
      if (Math.abs(distance) > 40) { show(current + (distance < 0 ? 1 : -1)); start(); }
    }, { passive: true });
    start();
  }

  document.querySelectorAll('.vmslider.product-wrap, .manufacturer-slider').forEach((track) => {
    const wrapper = document.createElement('div');
    wrapper.className = 'md-carousel';
    track.before(wrapper);
    wrapper.append(track);
    track.setAttribute('tabindex', '0');
    track.setAttribute('aria-label', track.classList.contains('manufacturer-slider') ? 'Производители' : 'Рекомендуемые товары');
    [-1, 1].forEach((direction) => {
      const button = document.createElement('button');
      button.type = 'button';
      button.className = `md-carousel-arrow ${direction < 0 ? 'prev' : 'next'}`;
      button.setAttribute('aria-label', direction < 0 ? 'Прокрутить назад' : 'Прокрутить вперёд');
      button.textContent = direction < 0 ? '‹' : '›';
      button.addEventListener('click', () => {
        const end = track.scrollWidth - track.clientWidth;
        if (direction > 0 && track.scrollLeft >= end - 2) track.scrollTo({ left: 0, behavior });
        else if (direction < 0 && track.scrollLeft <= 2) track.scrollTo({ left: end, behavior });
        else track.scrollBy({ left: direction * track.clientWidth, behavior });
      });
      wrapper.append(button);
    });
  });

  document.querySelectorAll('.vmcat-menu .toggler').forEach((oldToggle) => {
    const toggle = document.createElement('button');
    toggle.type = 'button';
    toggle.className = oldToggle.className;
    toggle.setAttribute('aria-label', `Подразделы: ${oldToggle.previousElementSibling?.textContent || ''}`);
    toggle.setAttribute('aria-expanded', String(oldToggle.parentElement.classList.contains('open')));
    oldToggle.replaceWith(toggle);
    toggle.addEventListener('click', () => {
      const expanded = toggle.parentElement.classList.toggle('open');
      toggle.setAttribute('aria-expanded', String(expanded));
    });
  });

  const menu = document.querySelector('.offcanvas-menu');
  const opener = document.querySelector('#offcanvas-toggler');
  if (menu && opener) {
    menu.id = 'md-mobile-menu';
    opener.setAttribute('aria-controls', menu.id);
    opener.setAttribute('aria-expanded', 'false');
    const pages = document.querySelector('#sp-vmtop nav')?.cloneNode(true);
    if (pages) {
      pages.classList.add('md-mobile-pages');
      pages.querySelectorAll('[id]').forEach((node) => node.removeAttribute('id'));
      menu.querySelector('.offcanvas-inner')?.prepend(pages);
    }
    const close = () => {
      document.body.classList.remove('offcanvas-active');
      opener.setAttribute('aria-expanded', 'false');
      opener.focus();
    };
    opener.addEventListener('click', (event) => {
      event.preventDefault();
      document.body.classList.add('offcanvas-active');
      opener.setAttribute('aria-expanded', 'true');
      menu.querySelector('a')?.focus();
    });
    document.querySelector('.offcanvas-overlay')?.addEventListener('click', close);
    menu.querySelector('.close-offcanvas')?.addEventListener('click', (event) => { event.preventDefault(); close(); });
    menu.addEventListener('keydown', (event) => {
      if (event.key === 'Escape') close();
      if (event.key !== 'Tab') return;
      const focusable = [...menu.querySelectorAll('a, button')].filter((node) => node.getClientRects().length);
      const first = focusable[0];
      const last = focusable[focusable.length - 1];
      if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
      else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
    });
  }

  const images = [...document.querySelectorAll('a[data-md-lightbox]')];
  if (images.length) {
    const dialog = document.createElement('dialog');
    dialog.className = 'md-lightbox';
    dialog.setAttribute('aria-label', 'Просмотр фотографии');
    dialog.innerHTML = '<button class="close" type="button" aria-label="Закрыть">×</button><button class="prev" type="button" aria-label="Предыдущее фото">‹</button><img alt=""><button class="next" type="button" aria-label="Следующее фото">›</button>';
    document.body.append(dialog);
    let current = 0;
    const show = (index) => {
      current = (index + images.length) % images.length;
      dialog.querySelector('img').src = images[current].href;
      dialog.querySelector('img').alt = images[current].title || images[current].querySelector('img')?.alt || '';
    };
    images.forEach((link, index) => link.addEventListener('click', (event) => {
      event.preventDefault(); show(index); dialog.showModal();
    }));
    dialog.querySelector('.close').addEventListener('click', () => dialog.close());
    dialog.querySelector('.prev').addEventListener('click', () => show(current - 1));
    dialog.querySelector('.next').addEventListener('click', () => show(current + 1));
    dialog.addEventListener('click', (event) => { if (event.target === dialog) dialog.close(); });
    dialog.addEventListener('keydown', (event) => {
      if (event.key === 'ArrowLeft') show(current - 1);
      if (event.key === 'ArrowRight') show(current + 1);
    });
  }

  const cookie = document.querySelector('.md-cookie');
  try {
    if (cookie && localStorage.getItem('md-cookie-notice') !== 'accepted') cookie.hidden = false;
    cookie?.querySelector('button').addEventListener('click', () => {
      cookie.hidden = true;
      try { localStorage.setItem('md-cookie-notice', 'accepted'); } catch { /* Storage can be disabled. */ }
    });
  } catch { /* Keep the page usable when browser storage is disabled. */ }

  document.querySelector('.sp-scroll-up')?.addEventListener('click', (event) => {
    event.preventDefault(); window.scrollTo({ top: 0, behavior });
  });
})();
