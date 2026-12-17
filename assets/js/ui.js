/* assets/js/ui.js — animasi antarmuka: kotak muncul saat dimuat/di-scroll, dan tombol yang "muncul"
   ketika kursor mendekat. Aman bila JS gagal: tanpa skrip ini halaman tetap tampil normal. */
(function () {
  'use strict';
  if (window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches) return;

  // ---------- 1) Kotak muncul (pop-up) saat dimuat dan saat di-scroll ----------
  var SEL = '.page-header, .stats-grid > *, .page .card, .page .table-wrap, .page .info-bar, .page .toolbar, .split > *, .dash-grid > *';

  function mulai() {
    var semua = Array.prototype.slice.call(document.querySelectorAll(SEL));
    var set = new Set(semua);
    // hindari animasi ganda: abaikan elemen yang induknya sudah dianimasikan
    var els = semua.filter(function (el) {
      for (var p = el.parentElement; p; p = p.parentElement) { if (set.has(p)) return false; }
      return true;
    });

    var tinggi = window.innerHeight || document.documentElement.clientHeight;
    var io = 'IntersectionObserver' in window ? new IntersectionObserver(function (entri) {
      entri.forEach(function (en) {
        if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); }
      });
    }, { threshold: 0.08, rootMargin: '0px 0px -6% 0px' }) : null;

    els.forEach(function (el, i) {
      el.style.setProperty('--d', (i % 5) * 70 + 'ms');
      var r = el.getBoundingClientRect();
      if (r.top < tinggi * 0.92) {
        el.classList.add('pop');
        el.addEventListener('animationend', function h(e) {
          if (e.target !== el) return;
          el.classList.remove('pop'); el.style.removeProperty('--d'); el.removeEventListener('animationend', h);
        });
      } else if (io) {
        el.classList.add('reveal');
        io.observe(el);
        el.addEventListener('transitionend', function h(e) {
          if (e.target !== el || e.propertyName !== 'transform') return;
          el.classList.remove('reveal', 'in'); el.style.removeProperty('--d'); el.removeEventListener('transitionend', h);
        });
      }
    });
  }

  // ---------- 2) Tombol "muncul" saat kursor mendekat + sorotan mengikuti kursor ----------
  function tombol() {
    if (!(window.matchMedia && matchMedia('(hover: hover) and (pointer: fine)').matches)) return;
    var TARGET = '.btn, button, .nav-pill, .icon-btn, .user-btn, .quick-link, .subnav a';
    var JARAK = 90;
    var x = -9999, y = -9999, menunggu = false, daftar = [], timer = null;

    function ambil() { daftar = Array.prototype.slice.call(document.querySelectorAll(TARGET)); }
    ambil();
    new MutationObserver(function () { clearTimeout(timer); timer = setTimeout(ambil, 200); })
      .observe(document.body, { childList: true, subtree: true });

    function hitung() {
      menunggu = false;
      if (daftar.length > 500) return;                       // halaman sangat padat: lewati agar tetap ringan
      var tinggi = window.innerHeight;
      for (var i = 0; i < daftar.length; i++) {
        var el = daftar[i];
        if (el.disabled) continue;
        var r = el.getBoundingClientRect();
        if (r.width === 0 || r.bottom < -120 || r.top > tinggi + 120) {
          if (el._near) { el._near = 0; el.style.removeProperty('--near'); }
          continue;
        }
        var dx = Math.max(r.left - x, 0, x - r.right);
        var dy = Math.max(r.top - y, 0, y - r.bottom);
        var d = Math.sqrt(dx * dx + dy * dy);
        var n = d >= JARAK ? 0 : Math.round((1 - d / JARAK) * 100) / 100;
        if (n !== el._near) { el._near = n; el.style.setProperty('--near', n); }
        if (n === 1) { el.style.setProperty('--mx', (x - r.left) + 'px'); el.style.setProperty('--my', (y - r.top) + 'px'); }
      }
    }

    document.addEventListener('pointermove', function (e) {
      x = e.clientX; y = e.clientY;
      if (!menunggu) { menunggu = true; requestAnimationFrame(hitung); }
    }, { passive: true });
    document.documentElement.addEventListener('mouseleave', function () { x = y = -9999; hitung(); });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () { mulai(); tombol(); });
  } else { mulai(); tombol(); }
})();