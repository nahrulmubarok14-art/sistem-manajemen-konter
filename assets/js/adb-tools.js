/* assets/js/adb-tools.js — antarmuka halaman ADB Tools */
(function () {
  'use strict';
  var $ = function (id) { return document.getElementById(id); };
  var esc = function (s) {
    return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; });
  };
  var daftarPaket = [];

  function catat(teks, ok) {
    var k = $('konsol');
    var w = new Date().toLocaleTimeString('id-ID');
    k.innerHTML += '<div style="color:' + (ok === false ? '#fca5a5' : ok === true ? '#86efac' : 'inherit') + ';">[' + w + '] ' + esc(teks) + '</div>';
    k.scrollTop = k.scrollHeight;
  }

  function serial() {
    var s = $('selPerangkat').value;
    if (!s) { alert('Pilih perangkat terlebih dahulu (colok HP, aktifkan USB debugging, lalu klik Segarkan).'); return null; }
    return s;
  }

  function tombol(btn, sibuk, teks) { btn.disabled = sibuk; if (teks) btn.textContent = teks; }

  // ---------- Agen & perangkat ----------
  function periksaAgen() {
    var el = $('statusAgen');
    el.className = 'badge'; el.textContent = 'Memeriksa…';
    return adbClient.ping().then(function (r) {
      if (r.ok) {
        el.className = 'badge badge-success';
        el.textContent = r.mode === 'local' ? 'Mode lokal' : 'Agen terhubung' + (r.adb ? '' : ' (adb.exe tidak ditemukan)');
        if (r.kunci_valid === false) { el.className = 'badge badge-warning'; el.textContent = 'Agen aktif, ADB_SECRET belum diganti'; }
      } else {
        el.className = 'badge badge-danger'; el.textContent = 'Agen tidak aktif';
        catat(r.pesan || 'Agen tidak aktif.', false);
      }
      return r;
    });
  }

  function muatPerangkat() {
    var sel = $('selPerangkat'); var lama = sel.value;
    return adbClient.jalankan('devices').then(function (r) {
      if (!r.ok) { catat(r.pesan || 'Gagal membaca perangkat.', false); return; }
      sel.innerHTML = '';
      if (!r.data.length) { sel.innerHTML = '<option value="">Tidak ada perangkat terdeteksi</option>'; return; }
      r.data.forEach(function (d) {
        var o = document.createElement('option');
        o.value = d.status === 'device' ? d.serial : '';
        o.textContent = (d.model || 'Perangkat') + ' — ' + d.serial + ' [' + d.status + ']';
        if (d.status !== 'device') { o.disabled = true; o.textContent += ' (izinkan USB debugging di HP)'; }
        if (d.serial === lama) o.selected = true;
        sel.appendChild(o);
      });
      catat(r.data.length + ' perangkat terdeteksi.', true);
    });
  }

  // ---------- Info ----------
  function muatInfo() {
    var s = serial(); if (!s) return;
    var b = $('btnInfo'); tombol(b, true, 'Memuat…');
    adbClient.jalankan('info', { serial: s }).then(function (r) {
      tombol(b, false, 'Muat Info Perangkat');
      if (!r.ok) { catat(r.pesan, false); return; }
      var h = '';
      Object.keys(r.data).forEach(function (k) {
        h += '<div class="summary-row"><span>' + esc(k) + '</span><strong>' + esc(r.data[k]) + '</strong></div>';
      });
      $('hasilInfo').innerHTML = h;
    });
  }

  // ---------- Aplikasi ----------
  function renderPaket() {
    var kata = $('cariPaket').value.trim().toLowerCase();
    var bisaHapus = $('filterPaket').value === 'user';
    var box = $('daftarPaket'); box.innerHTML = '';
    var tampil = daftarPaket.filter(function (p) { return kata === '' || p.toLowerCase().indexOf(kata) !== -1; });
    $('jmlPaket').textContent = tampil.length + ' aplikasi';
    if (!tampil.length) { box.innerHTML = '<div class="empty">Tidak ada aplikasi.</div>'; return; }
    tampil.slice(0, 300).forEach(function (p) {
      var row = document.createElement('div'); row.className = 'list-row';
      var nama = document.createElement('div'); nama.className = 'list-main'; nama.textContent = p;
      row.appendChild(nama);
      if (bisaHapus) {
        var b = document.createElement('button'); b.type = 'button'; b.className = 'btn btn-sm btn-danger'; b.textContent = 'Hapus';
        b.addEventListener('click', function () { hapusPaket(p); });
        row.appendChild(b);
      }
      box.appendChild(row);
    });
  }

  function muatPaket() {
    var s = serial(); if (!s) return;
    var b = $('btnPaket'); tombol(b, true, 'Memuat…');
    adbClient.jalankan('packages', { serial: s, params: { filter: $('filterPaket').value } }).then(function (r) {
      tombol(b, false, 'Muat Daftar');
      if (!r.ok) { catat(r.pesan, false); return; }
      daftarPaket = r.data; renderPaket();
    });
  }

  function hapusPaket(paket) {
    var s = serial(); if (!s) return;
    if (!confirm('HAPUS aplikasi ini dari perangkat?\n\n' + paket + '\n\nTindakan ini dicatat di log dan tidak dapat dibatalkan.')) return;
    var simpan = confirm('Simpan data aplikasi (opsi -k)?\nOK = simpan data, Batal = hapus data juga.');
    adbClient.jalankan('uninstall', { serial: s, params: { paket: paket, simpan_data: simpan }, konfirmasi: true }).then(function (r) {
      catat(r.pesan || 'Selesai.', !!r.ok);
      if (r.ok) { daftarPaket = daftarPaket.filter(function (x) { return x !== paket; }); renderPaket(); }
    });
  }

  function pasangApk() {
    var s = serial(); if (!s) return;
    var f = $('berkasApk').files[0];
    if (!f) { alert('Pilih berkas .apk terlebih dahulu.'); return; }
    if (!/\.apk$/i.test(f.name)) { alert('Berkas harus berekstensi .apk'); return; }
    var b = $('btnPasang'); tombol(b, true, 'Memasang…');
    catat('Memasang ' + f.name + ' …');
    adbClient.sha256(f).then(function (hash) {
      return adbClient.jalankan('install', { serial: s, file: f, params: { nama_file: f.name, ukuran: f.size, sha256: hash } });
    }).then(function (r) {
      tombol(b, false, 'Pasang APK');
      catat((r.pesan || 'Selesai.') + (r.data && r.data.output ? ' ' + r.data.output : ''), !!r.ok);
    }).catch(function (e) { tombol(b, false, 'Pasang APK'); catat(e.message, false); });
  }

  // ---------- Reboot ----------
  function reboot(mode, label) {
    var s = serial(); if (!s) return;
    if (!confirm('Perangkat akan di-' + label + '.\nSimpan pekerjaan di HP dulu. Lanjutkan?\n\n(Tindakan ini dicatat di log.)')) return;
    adbClient.jalankan('reboot', { serial: s, params: { mode: mode }, konfirmasi: true }).then(function (r) {
      catat(r.pesan || 'Selesai.', !!r.ok);
    });
  }

  // ---------- Tab ----------
  function pilihTab(nama) {
    document.querySelectorAll('[data-tab]').forEach(function (b) {
      var t = b.getAttribute('data-tab');
      $('tab-' + t).style.display = t === nama ? '' : 'none';
      b.className = 'btn ' + (t === nama ? 'btn-primary' : 'btn-secondary');
    });
  }

  // Dipakai oleh adb-tools-lanjut.js
  window.adbUI = { catat: catat, serial: serial, esc: esc, tombol: tombol };

  document.addEventListener('DOMContentLoaded', function () {
    if (!$('selPerangkat')) return;
    document.querySelectorAll('[data-tab]').forEach(function (b) {
      b.addEventListener('click', function () { pilihTab(b.getAttribute('data-tab')); });
    });
    $('btnAgen').addEventListener('click', function () { periksaAgen().then(function (r) { if (r.ok) muatPerangkat(); }); });
    $('btnPerangkat').addEventListener('click', muatPerangkat);
    $('btnInfo').addEventListener('click', muatInfo);
    $('btnPaket').addEventListener('click', muatPaket);
    $('filterPaket').addEventListener('change', function () { daftarPaket = []; renderPaket(); });
    $('cariPaket').addEventListener('input', renderPaket);
    $('btnPasang').addEventListener('click', pasangApk);
    $('rbNormal').addEventListener('click', function () { reboot('normal', 'reboot'); });
    $('rbRecovery').addEventListener('click', function () { reboot('recovery', 'reboot ke mode Recovery'); });
    $('rbBootloader').addEventListener('click', function () { reboot('bootloader', 'reboot ke mode Bootloader'); });
    $('rbFastboot').addEventListener('click', function () { reboot('fastboot', 'reboot ke mode Fastboot'); });
    $('btnBersih').addEventListener('click', function () { $('konsol').innerHTML = ''; });

    pilihTab('info');
    periksaAgen().then(function (r) { if (r.ok) muatPerangkat(); });
  });
})();