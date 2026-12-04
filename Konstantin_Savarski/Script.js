document.addEventListener('DOMContentLoaded', function () {
  const hamburger = document.getElementById('hamburger');
  const mainNav = document.getElementById('mainNav');
  const themeToggle = document.getElementById('themeToggle');
  const yearEl = document.getElementById('year');

  if (yearEl) yearEl.textContent = new Date().getFullYear();

  // Hamburger
  hamburger.addEventListener('click', function () {
    const expanded = this.getAttribute('aria-expanded') === 'true';
    this.setAttribute('aria-expanded', String(!expanded));
    mainNav.classList.toggle('open');
  });

  // Theme toggle
  const userPref = localStorage.getItem('theme');
  if (userPref === 'dark') {
    document.documentElement.setAttribute('data-theme', 'dark');
    themeToggle.textContent = '☀️';
  } else {
    themeToggle.textContent = '🌙';
  }
  themeToggle.addEventListener('click', function () {
    const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
    if (isDark) {
      document.documentElement.removeAttribute('data-theme');
      localStorage.setItem('theme', 'light');
      themeToggle.textContent = '🌙';
    } else {
      document.documentElement.setAttribute('data-theme', 'dark');
      localStorage.setItem('theme', 'dark');
      themeToggle.textContent = '☀️';
    }
  });

  // Close mobile nav when clicking outside
  document.addEventListener('click', function (e) {
    if (!mainNav.contains(e.target) && !hamburger.contains(e.target) && mainNav.classList.contains('open')) {
      mainNav.classList.remove('open');
      hamburger.setAttribute('aria-expanded', 'false');
    }
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && mainNav.classList.contains('open')) {
      mainNav.classList.remove('open');
      hamburger.setAttribute('aria-expanded', 'false');
      hamburger.focus();
    }
  });

  // Animated gallery reveal
  const revealGallery = () => {
    const galleries = document.querySelectorAll('.brand-gallery');
    galleries.forEach(gallery => {
      const imgs = Array.from(gallery.querySelectorAll('img'));
      imgs.forEach((img, i) => {
        // staggered reveal
        setTimeout(() => img.classList.add('visible'), i * 80);
      });
    });
  };
  revealGallery();

  //  Lightbox 
  const lightbox = document.getElementById('lightbox');
  const lightboxImg = document.querySelector('.lightbox-img');
  const lightboxCaption = document.querySelector('.lightbox-caption');
  const lightboxClose = document.querySelector('.lightbox-close');
  const lightboxPrev = document.querySelector('.lightbox-prev');
  const lightboxNext = document.querySelector('.lightbox-next');

  function collectGalleryImages() {
    const imgs = Array.from(document.querySelectorAll('img')).filter(img => img.closest('.card-media') || img.closest('.brand-gallery'));
    return imgs.map(i => ({src: i.src, alt: i.alt || '', el: i}));
  }

  let gallery = collectGalleryImages();
  let currentIndex = 0;

  function openLightbox(index) {
    gallery = collectGalleryImages();
    currentIndex = index;
    lightboxImg.src = gallery[currentIndex].src;
    lightboxImg.alt = gallery[currentIndex].alt;
    lightboxCaption.textContent = gallery[currentIndex].alt || '';
    lightbox.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
  }
  function closeLightbox() {
    lightbox.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';
  }
  function prevLightbox() {
    currentIndex = (currentIndex - 1 + gallery.length) % gallery.length;
    openLightbox(currentIndex);
  }
  function nextLightbox() {
    currentIndex = (currentIndex + 1) % gallery.length;
    openLightbox(currentIndex);
  }

  // Attach click to gallery images
  document.addEventListener('click', function (e) {
    const img = e.target.closest('img');
    if (!img) return;
    if (img.closest('.card-media') || img.closest('.brand-gallery')) {
      const imgs = collectGalleryImages();
      const idx = imgs.findIndex(g => g.src === img.src);
      if (idx >= 0) openLightbox(idx);
    }
  });

  lightboxClose.addEventListener('click', closeLightbox);
  lightboxPrev.addEventListener('click', prevLightbox);
  lightboxNext.addEventListener('click', nextLightbox);
  lightbox.addEventListener('click', (e) => { if (e.target === lightbox) closeLightbox(); });
  document.addEventListener('keydown', (e) => {
    if (lightbox.getAttribute('aria-hidden') === 'false') {
      if (e.key === 'ArrowLeft') prevLightbox();
      if (e.key === 'ArrowRight') nextLightbox();
      if (e.key === 'Escape') closeLightbox();
    }
  });

  // Interactive comparison
  const compareBtns = document.querySelectorAll('.compare-btn');
  const compareSelected = document.getElementById('compareSelected');
  const compareTableWrap = document.getElementById('compareTableWrap');

  const modelData = {
    "Bugatti|Chiron": {power: "1500 PS", top: "420 km/h", acc: "2.4 s", weight: "1995 kg", price: "€3 000 000"},
    "Porsche|911 GT3": {power: "510 PS", top: "320 km/h", acc: "3.4 s", weight: "1430 kg", price: "€180 000"},
    "McLaren|720S": {power: "710 PS", top: "341 km/h", acc: "2.9 s", weight: "1419 kg", price: "€250 000"},
    "Lamborghini|Aventador": {power: "770 PS", top: "350 km/h", acc: "2.8 s", weight: "1575 kg", price: "€350 000"},
    "Ferrari|488": {power: "670 PS", top: "330 km/h", acc: "3.0 s", weight: "1475 kg", price: "€250 000"},
    "Pagani|Huayra": {power: "840 PS", top: "370 km/h", acc: "2.8 s", weight: "1350 kg", price: "€2 000 000"}
  };

  let selected = [];

  function renderSelected() {
    compareSelected.innerHTML = '';
    selected.forEach((s, idx) => {
      const chip = document.createElement('div');
      chip.className = 'compare-chip';
      chip.innerHTML = `<strong>${s.brand}</strong> ${s.model} <button data-idx="${idx}" aria-label="Odebrat">✕</button>`;
      chip.querySelector('button').addEventListener('click', (e) => {
        const i = Number(e.target.dataset.idx);
        selected.splice(i,1);
        updateCompare();
      });
      compareSelected.appendChild(chip);
    });
    updateCompareTable();
  }

  function updateCompareTable() {
    if (selected.length === 0) {
      compareTableWrap.hidden = true;
      return;
    }
    compareTableWrap.hidden = false;
    const a = selected[0];
    const b = selected[1] || null;

    document.getElementById('modelA').textContent = a ? `${a.brand} ${a.model}` : '-';
    document.getElementById('powerA').textContent = a ? modelData[`${a.brand}|${a.model}`]?.power || '-' : '-';
    document.getElementById('topA').textContent = a ? modelData[`${a.brand}|${a.model}`]?.top || '-' : '-';
    document.getElementById('accA').textContent = a ? modelData[`${a.brand}|${a.model}`]?.acc || '-' : '-';
    document.getElementById('weightA').textContent = a ? modelData[`${a.brand}|${a.model}`]?.weight || '-' : '-';
    document.getElementById('priceA').textContent = a ? modelData[`${a.brand}|${a.model}`]?.price || '-' : '-';

    document.getElementById('modelB').textContent = b ? `${b.brand} ${b.model}` : '-';
    document.getElementById('powerB').textContent = b ? modelData[`${b.brand}|${b.model}`]?.power || '-' : '-';
    document.getElementById('topB').textContent = b ? modelData[`${b.brand}|${b.model}`]?.top || '-' : '-';
    document.getElementById('accB').textContent = b ? modelData[`${b.brand}|${b.model}`]?.acc || '-' : '-';
    document.getElementById('weightB').textContent = b ? modelData[`${b.brand}|${b.model}`]?.weight || '-' : '-';
    document.getElementById('priceB').textContent = b ? modelData[`${b.brand}|${b.model}`]?.price || '-' : '-';
  }

  function updateCompare() { renderSelected(); }

  compareBtns.forEach(btn => {
    btn.addEventListener('click', () => {
      const model = btn.dataset.model;
      const brand = btn.dataset.brand;
      if (selected.find(s => s.brand === brand && s.model === model)) return;
      if (selected.length >= 2) selected.shift();
      selected.push({brand, model});
      updateCompare();
    });
  });

  const clearCompare = document.getElementById('clearCompare');
  clearCompare.addEventListener('click', () => { selected = []; updateCompare(); });

  updateCompare();
});

// Timeline scroll animation (show + hide)
const timelineItems = document.querySelectorAll('.timeline-item');

function updateTimeline() {
  const trigger = window.innerHeight * 0.85;

  timelineItems.forEach(item => {
    const rect = item.getBoundingClientRect();

    // Pokud je prvek v zorném poli → zobrazit
    if (rect.top < trigger && rect.bottom > 0) {
      item.classList.add('visible');
    } 
    // Pokud prvek vyjede nahoru nebo dolů → skrýt
    else {
      item.classList.remove('visible');
    }
  });
}

window.addEventListener('scroll', updateTimeline);
window.addEventListener('load', updateTimeline);
