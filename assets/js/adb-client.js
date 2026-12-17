/* assets/js/adb-client.js — klien ADB di browser kasir.
   Alur tiap aksi: (1) minta izin bertanda tangan ke server web (dan dicatat di log),
   (2) kirim izin ke Agen ADB di PC ini (mode agent) atau ke server (mode local),
   (3) laporkan hasil ke server agar log lengkap. */
window.adbClient = (function () {
  'use strict';
  var cfg = window.ADB_CFG || {};

  function api(body) {
    return fetch(cfg.api, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': cfg.csrf },
      body: JSON.stringify(body)
    }).then(function (r) { return r.json(); })
      .catch(function () { return { ok: false, pesan: 'Respons server tidak valid. Muat ulang halaman.' }; });
  }

  // Memeriksa apakah agen aktif di PC ini
  function ping() {
    if (cfg.mode === 'off') return Promise.resolve({ ok: false, pesan: 'Fitur ADB dimatikan di config/adb.php.' });
    if (cfg.mode === 'local') return Promise.resolve({ ok: true, mode: 'local' });
    return fetch(String(cfg.agent).replace(/\/$/, '') + '/ping', { cache: 'no-store' })
      .then(function (r) { return r.json(); })
      .catch(function () { return { ok: false, pesan: 'Agen ADB tidak aktif. Jalankan adb-agent\\mulai-agent.bat di komputer ini.' }; });
  }

  function sha256(file) {
    if (!window.crypto || !crypto.subtle) return Promise.reject(new Error('Browser tidak mendukung SHA-256 (butuh HTTPS).'));
    return file.arrayBuffer().then(function (buf) { return crypto.subtle.digest('SHA-256', buf); })
      .then(function (h) {
        return Array.prototype.map.call(new Uint8Array(h), function (b) { return ('0' + b.toString(16)).slice(-2); }).join('');
      });
  }

  // opsi: { serial, params, konfirmasi, file }
  function jalankan(aksi, opsi) {
    opsi = opsi || {};
    return api({ op: 'authorize', aksi: aksi, serial: opsi.serial || null, params: opsi.params || {}, konfirmasi: !!opsi.konfirmasi })
      .then(function (izin) {
        if (!izin.ok) return { ok: false, pesan: izin.pesan || 'Ditolak server.' };

        var init;
        if (opsi.file) {
          var fd = new FormData();
          fd.append('payload', izin.payload);
          fd.append('sig', izin.sig);
          fd.append('file', opsi.file);
          init = { method: 'POST', body: fd, headers: {} };
        } else {
          init = { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ payload: izin.payload, sig: izin.sig }) };
        }
        if (cfg.mode === 'local') init.headers['X-CSRF-Token'] = cfg.csrf;

          return fetch(izin.url, init)
          .then(function (r) {
            var ct = r.headers.get('Content-Type') || '';
            if (r.ok && ct.indexOf('application/json') === -1) {   // berkas biner (ambil berkas, screenshot)
              return r.blob().then(function (b) { return { ok: true, pesan: 'Berkas diterima.', blob: b }; });
            }
            return r.json();
          })
          .catch(function () { return { ok: false, pesan: 'Tidak dapat menghubungi agen ADB. Pastikan agen berjalan di komputer ini.' }; })
          .then(function (hasil) {
            var sukses = (typeof hasil.ok === 'boolean') ? hasil.ok : (hasil.mode === 'nyata');
            if (izin.log_id) api({ op: 'finish', log_id: izin.log_id, ok: sukses, ringkasan: hasil.pesan || '' });
            return hasil;
          });
      });
  }

  // Scan diagnostik (dipakai wizard); hasil berformat sama dengan scan_adb.php
  function scan() {
    return jalankan('scan').then(function (h) {
      if (h && h.mode) return h;
      return { mode: 'gagal', pesan: (h && h.pesan) || 'Scan gagal.' };
    });
  }

  return { ping: ping, jalankan: jalankan, scan: scan, sha256: sha256, cfg: cfg };
})();