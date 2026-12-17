/* assets/js/adb-tools-lanjut.js — Berkas, Shell & Log, Nirkabel, Layar & Aplikasi (Fase 3B) */
(function () {
  'use strict';
  var $ = function (id) { return document.getElementById(id); };
  var U = window.adbUI;
  var pathSekarang = '/sdcard';

  function unduh(blob, nama) {
    var url = URL.createObjectURL(blob);
    var a = document.createElement('a');
    a.href = url; a.download = nama;
    document.body.appendChild(a); a.click(); a.remove();
    setTimeout(function () { URL.revokeObjectURL(url); }, 4000);
  }
  function ukuranTeks(n) {
    if (n >= 1048576) return (n / 1048576).toFixed(1) + ' MB';
    if (n >= 1024) return Math.round(n / 1024) + ' KB';
    return n + ' B';
  }
  function gabung(dir, nama) { return (dir === '/' ? '' : dir.replace(/\/$/, '')) + '/' + nama; }

  // ---------- Berkas ----------
  function bukaFolder(path) {
    var s = U.serial(); if (!s) return;
    path = (path || '/sdcard').trim().replace(/\/+$/, '') || '/sdcard';
    var b = $('btnLs'); U.tombol(b, true, 'Membuka…');
    adbClient.jalankan('ls', { serial: s, params: { path: path } }).then(function (r) {
      U.tombol(b, false, 'Buka Folder');
      if (!r.ok) { U.catat(r.pesan, false); return; }
      pathSekarang = r.data.path; $('pathBerkas').value = pathSekarang;
      var box = $('daftarBerkas'); box.innerHTML = '';
      if (!r.data.item.length) {
        box.innerHTML = '<div class="empty">Folder kosong atau format daftar tidak dikenali.</div>';
        if (r.data.mentah) U.catat('Keluaran mentah: ' + r.data.mentah);
        return;
      }
      r.data.item.forEach(function (it) {
        var row = document.createElement('div'); row.className = 'list-row';
        var nama = document.createElement('div'); nama.className = 'list-main';
        var teks = document.createElement(it.tipe === 'dir' ? 'a' : 'span');
        teks.textContent = (it.tipe === 'dir' ? '📁 ' : '📄 ') + it.nama + (it.tipe === 'file' ? '  (' + ukuranTeks(it.ukuran) + ')' : '');
        if (it.tipe === 'dir') { teks.href = '#'; teks.addEventListener('click', function (ev) { ev.preventDefault(); bukaFolder(gabung(pathSekarang, it.nama)); }); }
        nama.appendChild(teks); row.appendChild(nama);
        if (it.tipe === 'file') {
          var d = document.createElement('button'); d.type = 'button'; d.className = 'btn btn-sm btn-secondary'; d.textContent = 'Unduh';
          d.addEventListener('click', function () { ambilBerkas(gabung(pathSekarang, it.nama), it.nama); });
          row.appendChild(d);
        }
        box.appendChild(row);
      });
    });
  }

  function ambilBerkas(path, nama) {
    var s = U.serial(); if (!s) return;
    if (!confirm('Ambil berkas dari HP pelanggan?\n\n' + path + '\n\nTindakan ini dicatat di log.')) return;
    U.catat('Mengambil ' + path + ' …');
    adbClient.jalankan('pull', { serial: s, params: { path: path }, konfirmasi: true }).then(function (r) {
      if (r.ok && r.blob) { unduh(r.blob, nama); U.catat('Berkas diunduh: ' + nama, true); }
      else U.catat(r.pesan || 'Gagal mengambil berkas.', false);
    });
  }

  function kirimBerkas() {
    var s = U.serial(); if (!s) return;
    var f = $('berkasPush').files[0];
    if (!f) { alert('Pilih berkas yang akan dikirim.'); return; }
    if (!confirm('Kirim berkas ke HP?\n\n' + f.name + '\nTujuan: ' + pathSekarang + '\n\nBerkas dengan nama sama akan ditimpa. Tindakan ini dicatat di log.')) return;
    var b = $('btnPush'); U.tombol(b, true, 'Mengirim…');
    adbClient.sha256(f).then(function (hash) {
      return adbClient.jalankan('push', { serial: s, file: f, konfirmasi: true, params: { nama_file: f.name, ukuran: f.size, sha256: hash, tujuan: pathSekarang } });
    }).then(function (r) {
      U.tombol(b, false, 'Kirim ke Folder Ini');
      U.catat(r.pesan || 'Selesai.', !!r.ok);
      if (r.ok) bukaFolder(pathSekarang);
    }).catch(function (e) { U.tombol(b, false, 'Kirim ke Folder Ini'); U.catat(e.message, false); });
  }

  // ---------- Shell & Logcat ----------
  function jalankanShell() {
    var s = U.serial(); if (!s) return;
    var cmd = $('perintahShell').value.trim();
    if (!cmd) { alert('Isi perintah terlebih dahulu.'); return; }
    var b = $('btnShell'); U.tombol(b, true, 'Menjalankan…');
    adbClient.jalankan('shell', { serial: s, params: { perintah: cmd } }).then(function (r) {
      U.tombol(b, false, 'Jalankan');
      if (r.data && typeof r.data.output === 'string') $('hasilShell').textContent = r.data.output || '(tidak ada keluaran)';
      else $('hasilShell').textContent = r.pesan || '';
      if (!r.ok) U.catat(r.pesan, false);
    });
  }

  function ambilLog() {
    var s = U.serial(); if (!s) return;
    var b = $('btnLog'); U.tombol(b, true, 'Mengambil…');
    adbClient.jalankan('logcat', { serial: s, params: {
      baris: parseInt($('logBaris').value, 10) || 300, level: $('logLevel').value, buffer: $('logBuffer').value, cari: $('logCari').value.trim()
    } }).then(function (r) {
      U.tombol(b, false, 'Ambil Log');
      if (!r.ok) { U.catat(r.pesan, false); return; }
      $('hasilLog').textContent = r.data.teks || '(tidak ada baris yang cocok)';
      $('infoLog').textContent = r.data.baris + ' baris';
    });
  }

  function simpanLog() {
    var t = $('hasilLog').textContent;
    if (!t) { alert('Ambil log terlebih dahulu.'); return; }
    unduh(new Blob([t], { type: 'text/plain;charset=utf-8' }), 'logcat-' + new Date().toISOString().slice(0, 19).replace(/[:T]/g, '-') + '.txt');
  }

  // ---------- Nirkabel ----------
  function nirkabel(aksi, params, opsi, label) {
    opsi = opsi || {};
    var s = opsi.butuhSerial ? U.serial() : null;
    if (opsi.butuhSerial && !s) return;
    if (opsi.konfirmasi && !confirm(opsi.konfirmasi)) return;
    adbClient.jalankan(aksi, { serial: s, params: params, konfirmasi: !!opsi.konfirmasi }).then(function (r) {
      U.catat((label ? label + ': ' : '') + (r.pesan || 'Selesai.'), !!r.ok);
      if (r.ok && opsi.segarkan) $('btnPerangkat').click();
    });
  }

  // ---------- Layar & Aplikasi ----------
  function ambilLayar() {
    var s = U.serial(); if (!s) return;
    var b = $('btnLayar'); U.tombol(b, true, 'Mengambil…');
    adbClient.jalankan('screenshot', { serial: s }).then(function (r) {
      U.tombol(b, false, 'Ambil Screenshot');
      if (r.ok && r.blob) {
        var url = URL.createObjectURL(r.blob);
        $('imgLayar').src = url; $('imgLayar').style.display = '';
        $('lnkLayar').href = url; $('lnkLayar').style.display = '';
        U.catat('Screenshot diambil.', true);
      } else U.catat(r.pesan || 'Screenshot gagal.', false);
    });
  }

  function hentikanApp() {
    var s = U.serial(); if (!s) return;
    var p = $('fsPaket').value.trim();
    if (!p) { alert('Isi nama paket aplikasi (mis. com.whatsapp).'); return; }
    adbClient.jalankan('force_stop', { serial: s, params: { paket: p } }).then(function (r) { U.catat(r.pesan || 'Selesai.', !!r.ok); });
  }

  document.addEventListener('DOMContentLoaded', function () {
    if (!U || !$('btnLs')) return;
    $('btnLs').addEventListener('click', function () { bukaFolder($('pathBerkas').value); });
    $('btnNaik').addEventListener('click', function () {
      var p = pathSekarang.replace(/\/[^\/]+$/, '');
      bukaFolder(p.indexOf('/sdcard') === 0 ? p : '/sdcard');
    });
    $('btnPush').addEventListener('click', kirimBerkas);
    $('btnShell').addEventListener('click', jalankanShell);
    $('perintahShell').addEventListener('keydown', function (e) { if (e.key === 'Enter') jalankanShell(); });
    $('btnLog').addEventListener('click', ambilLog);
    $('btnSimpanLog').addEventListener('click', simpanLog);
    document.querySelectorAll('[data-cmd]').forEach(function (b) {
      b.addEventListener('click', function () { $('perintahShell').value = b.getAttribute('data-cmd'); });
    });

    $('btnPair').addEventListener('click', function () {
      nirkabel('wifi_pair', { host: $('wfPair').value.trim(), kode: $('wfKode').value.trim() }, {}, 'Pairing');
    });
    $('btnConnect').addEventListener('click', function () {
      nirkabel('wifi_connect', { host: $('wfHost').value.trim() }, { segarkan: true }, 'Sambung');
    });
    $('btnDisconnect').addEventListener('click', function () {
      nirkabel('wifi_disconnect', { host: $('wfHost').value.trim() }, { segarkan: true }, 'Putus');
    });
    $('btnWfIp').addEventListener('click', function () {
      var s = U.serial(); if (!s) return;
      adbClient.jalankan('wifi_ip', { serial: s }).then(function (r) {
        U.catat(r.pesan, !!r.ok);
        if (r.ok && r.data.ip) $('wfHost').value = r.data.ip + ':5555';
      });
    });
    $('btnTcpip').addEventListener('click', function () {
      nirkabel('wifi_tcpip', {}, { butuhSerial: true, konfirmasi: 'Aktifkan mode TCP/IP port 5555 pada HP?\nKoneksi USB akan di-restart. Tindakan ini dicatat di log.' }, 'TCP/IP');
    });

    $('btnLayar').addEventListener('click', ambilLayar);
    $('btnFs').addEventListener('click', hentikanApp);
  });
})();