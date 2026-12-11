/*
 * Phoca Lightbox
 * https://www.phoca.cz
 *
 * Copyright (C) 2026 Jan Pavelka www.phoca.cz
 *
 * Licensed under the GNU General Public License version 2 or later; see LICENSE.txt
 */
let phocaLightboxInitialized = false;
let phocaLightboxInitObserver = null;

const initPhocaLightbox = () => {
  if (phocaLightboxInitialized) return;

  const imageBox = document.querySelector('#phImageBox');
  if (!imageBox) {
    if (!phocaLightboxInitObserver) {
      phocaLightboxInitObserver = new MutationObserver(() => {
        if (!document.querySelector('#phImageBox')) return;
        phocaLightboxInitObserver.disconnect();
        phocaLightboxInitObserver = null;
        initPhocaLightbox();
      });
      phocaLightboxInitObserver.observe(document.documentElement, { childList: true, subtree: true });
    }
    return;
  }

  phocaLightboxInitialized = true;

  const labels = {
    close: Joomla.Text._('COM_PHOCACART_CLOSE'),
    previous: Joomla.Text._('COM_PHOCACART_PREVIOUS'),
    next: Joomla.Text._('COM_PHOCACART_NEXT'),
  };
  const overlay = document.createElement('div');
  overlay.className = 'phoca-lightbox';
  overlay.setAttribute('role', 'dialog');
  overlay.setAttribute('aria-modal', 'true');
  overlay.setAttribute('aria-hidden', 'true');
  overlay.innerHTML = `
    <button class="phoca-lightbox__close" type="button"></button>
    <span class="phoca-lightbox__counter" aria-live="polite"></span>
    <button class="phoca-lightbox__previous" type="button"></button>
    <figure class="phoca-lightbox__figure">
      <div class="phoca-lightbox__stage">
        <img class="phoca-lightbox__image" alt="">
      </div>
      <figcaption class="phoca-lightbox__caption"></figcaption>
    </figure>
    <button class="phoca-lightbox__next" type="button"></button>
  `;
  document.body.appendChild(overlay);

  const image = overlay.querySelector('.phoca-lightbox__image');
  const caption = overlay.querySelector('.phoca-lightbox__caption');
  const counter = overlay.querySelector('.phoca-lightbox__counter');
  const closeButton = overlay.querySelector('.phoca-lightbox__close');
  const previousButton = overlay.querySelector('.phoca-lightbox__previous');
  const nextButton = overlay.querySelector('.phoca-lightbox__next');
  [
    [closeButton, labels.close],
    [previousButton, labels.previous],
    [nextButton, labels.next],
  ].forEach(([button, label]) => {
    button.setAttribute('aria-label', label);
    button.setAttribute('title', label);
  });

  let gallery = [];
  let currentIndex = 0;
  let originalHash = '';
  let touchStartX = 0;
  let isDragging = false;
  let slideTimer = null;

  function hashWithoutLightboxParams(hash) {
    return hash.replace(/^#/, '').split('&').filter((part) => {
      if (!part) return false;
      const key = part.split('=')[0];
      return key !== 'gid' && key !== 'pid';
    }).join('&');
  }

  function imageHash(index) {
    const baseHash = hashWithoutLightboxParams(originalHash);
    return `#${baseHash}&gid=1&pid=${index + 1}`;
  }

  function updateUrl(index) {
    const url = `${window.location.pathname}${window.location.search}${imageHash(index)}`;
    window.history.replaceState(window.history.state, '', url);
  }

  function getImageIndexFromUrl() {
    const params = new URLSearchParams(window.location.hash.substring(1).replace(/^&/, ''));
    const gid = Number.parseInt(params.get('gid'), 10);
    const pid = Number.parseInt(params.get('pid'), 10);
    return (gid === 1 || Number.isNaN(gid)) && Number.isInteger(pid) && pid > 0 ? pid - 1 : -1;
  }

  function showImage(index, updateHistory = true) {
    currentIndex = (index + gallery.length) % gallery.length;
    const link = gallery[currentIndex];
    const thumbnail = link.querySelector('img');

    image.style.transition = 'none';
    image.style.transform = 'translateX(0)';
    image.src = link.href;
    image.alt = thumbnail ? thumbnail.alt : '';
    caption.textContent = image.alt;
    caption.hidden = !caption.textContent;
    counter.textContent = `${currentIndex + 1}/${gallery.length}`;
    previousButton.hidden = gallery.length < 2;
    nextButton.hidden = gallery.length < 2;

    if (updateHistory && overlay.classList.contains('is-open')) {
      updateUrl(currentIndex);
    }
  }

  function openLightbox(index) {
    gallery = Array.from(imageBox.querySelectorAll('a.phoca-lightbox-trigger'));
    if (!gallery.length) return;

    const imageIndex = Number.isInteger(index) && index >= 0 && index < gallery.length ? index : 0;

    originalHash = `#${hashWithoutLightboxParams(window.location.hash)}`;
    if (originalHash === '#') originalHash = '';
    showImage(imageIndex, false);
    overlay.classList.add('is-open');
    overlay.setAttribute('aria-hidden', 'false');
    closeButton.focus({ preventScroll: true });
    updateUrl(currentIndex);
  }

  function closeLightbox(fromHistory = false) {
    overlay.classList.remove('is-open');
    overlay.setAttribute('aria-hidden', 'true');
    image.style.transition = 'none';
    image.style.transform = 'translateX(0)';
    if (slideTimer) window.clearTimeout(slideTimer);
    slideTimer = null;
    window.setTimeout(() => {
      if (!overlay.classList.contains('is-open')) image.removeAttribute('src');
    }, 260);
    if (fromHistory) return;

    const url = `${window.location.pathname}${window.location.search}${originalHash}`;
    window.history.replaceState(window.history.state, '', url);
  }

  overlay.addEventListener('transitionend', (event) => {
    if (event.target === overlay && event.propertyName === 'opacity' && !overlay.classList.contains('is-open')) {
      image.removeAttribute('src');
    }
  });

  function slideToImage(direction) {
    if (gallery.length < 2 || slideTimer) return;
    const nextIndex = (currentIndex + direction + gallery.length) % gallery.length;
    image.style.transition = 'transform 220ms ease-out';
    image.style.transform = `translateX(${-direction * window.innerWidth}px)`;

    slideTimer = window.setTimeout(() => {
      showImage(nextIndex);
      image.style.transition = 'none';
      image.style.transform = `translateX(${direction * window.innerWidth}px)`;
      image.offsetWidth;
      window.requestAnimationFrame(() => {
        image.style.transition = 'transform 220ms ease-out';
        image.style.transform = 'translateX(0)';
        slideTimer = null;
      });
    }, 220);
  }

  imageBox.addEventListener('click', (event) => {
    const link = event.target.closest('a.phoca-lightbox-trigger');
    if (!link || !imageBox.contains(link)) return;
    event.preventDefault();
    const links = Array.from(imageBox.querySelectorAll('a.phoca-lightbox-trigger'));
    openLightbox(links.indexOf(link));
  });

  closeButton.addEventListener('click', () => closeLightbox());
  previousButton.addEventListener('click', () => showImage(currentIndex - 1));
  nextButton.addEventListener('click', () => showImage(currentIndex + 1));
  overlay.addEventListener('click', (event) => {
    if (event.target === overlay) closeLightbox();
  });
  overlay.addEventListener('wheel', (event) => event.preventDefault(), { passive: false });

  document.addEventListener('keydown', (event) => {
    if (!overlay.classList.contains('is-open')) return;
    if (event.key === 'Escape') closeLightbox();
    if (event.key === 'ArrowLeft' && gallery.length > 1) showImage(currentIndex - 1);
    if (event.key === 'ArrowRight' && gallery.length > 1) showImage(currentIndex + 1);
  });

  overlay.addEventListener('touchstart', (event) => {
    if (slideTimer || !event.target.closest('.phoca-lightbox__stage')) return;
    touchStartX = event.changedTouches[0].screenX;
    isDragging = true;
    image.style.transition = 'none';
  }, { passive: true });

  overlay.addEventListener('touchmove', (event) => {
    if (!isDragging) return;
    const deltaX = event.changedTouches[0].screenX - touchStartX;
    image.style.transform = `translateX(${deltaX}px)`;
  }, { passive: true });

  overlay.addEventListener('touchend', (event) => {
    if (!isDragging) return;
    isDragging = false;
    const deltaX = event.changedTouches[0].screenX - touchStartX;
    if (Math.abs(deltaX) < 50 || gallery.length < 2) {
      image.style.transition = 'transform 180ms ease-out';
      image.style.transform = 'translateX(0)';
      return;
    }
    slideToImage(deltaX < 0 ? 1 : -1);
  }, { passive: true });

  overlay.addEventListener('touchcancel', () => {
    if (!isDragging) return;
    isDragging = false;
    image.style.transition = 'transform 180ms ease-out';
    image.style.transform = 'translateX(0)';
  }, { passive: true });

  window.addEventListener('popstate', () => {
    if (overlay.classList.contains('is-open') && getImageIndexFromUrl() === -1) {
      closeLightbox(true);
    }
  });

  let deepLinkObserver = null;
  const hasLightboxHash = () => /(?:^|[&#])(gid|pid)=/.test(window.location.hash);

  function openDeepLinkFromUrl() {
    if (!hasLightboxHash()) {
      if (deepLinkObserver) {
        deepLinkObserver.disconnect();
        deepLinkObserver = null;
      }
      return;
    }

    if (imageBox.querySelector('a.phoca-lightbox-trigger')) {
      if (deepLinkObserver) {
        deepLinkObserver.disconnect();
        deepLinkObserver = null;
      }
      openLightbox(getImageIndexFromUrl());
      return;
    }

    if (!deepLinkObserver) {
      deepLinkObserver = new MutationObserver(() => {
        if (!hasLightboxHash()) {
          deepLinkObserver.disconnect();
          deepLinkObserver = null;
          return;
        }
        if (imageBox.querySelector('a.phoca-lightbox-trigger')) {
          deepLinkObserver.disconnect();
          deepLinkObserver = null;
          openLightbox(getImageIndexFromUrl());
        }
      });
      deepLinkObserver.observe(imageBox, { childList: true, subtree: true });
    }
  }

  openDeepLinkFromUrl();
  window.addEventListener('hashchange', openDeepLinkFromUrl);
};

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', initPhocaLightbox, { once: true });
} else {
  initPhocaLightbox();
}
