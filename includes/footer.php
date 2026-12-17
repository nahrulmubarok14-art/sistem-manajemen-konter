</main>

<script>
// Dropdown (notifikasi, akun, menu) — klik di luar untuk menutup
(function () {
  var dropdowns = document.querySelectorAll('.dropdown');
  dropdowns.forEach(function (dd) {
    var tombol = dd.querySelector('[data-dropdown]');
    if (!tombol) return;
    tombol.addEventListener('click', function (ev) {
      ev.stopPropagation();
      var buka = !dd.classList.contains('open');
      dropdowns.forEach(function (x) { x.classList.remove('open'); });
      if (buka) dd.classList.add('open');
    });
  });
  document.addEventListener('click', function (ev) {
    dropdowns.forEach(function (dd) { if (!dd.contains(ev.target)) dd.classList.remove('open'); });
  });
  document.addEventListener('keydown', function (ev) {
    if (ev.key === 'Escape') dropdowns.forEach(function (dd) { dd.classList.remove('open'); });
  });
})();
</script>
<script src="<?= BASE_URL ?>/assets/js/ui.js" defer></script>
</body>
</html>
