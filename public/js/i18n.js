/*
 * CargoTrace UI language switcher (EN | ID).
 * Client-side only: it swaps static interface text using the dictionary below.
 * Domain terms (status codes, exception types, shipment numbers) and user data are left untouched.
 * The chosen language is remembered in localStorage; English is the default.
 */
(function () {
  'use strict';

  var KEY = 'cargotrace_lang';

  var DICT = {
    // Sidebar & layout
    'Dashboard': 'Dasbor', 'Shipments': 'Pengiriman', 'Tracking': 'Pelacakan', 'Map View': 'Peta',
    'Exceptions': 'Pengecualian', 'MASTER DATA': 'DATA MASTER', 'Carriers': 'Kurir', 'Locations': 'Lokasi',
    'SYSTEM': 'SISTEM', 'Notifications': 'Notifikasi', 'Audit Log': 'Log Audit', 'Users': 'Pengguna',
    'Logout': 'Keluar', '☰ Menu': '☰ Menu', 'Menu': 'Menu',

    // Headings / subheadings
    'Operations Dashboard': 'Dasbor Operasional', 'Global Operations Dashboard': 'Dasbor Operasional Global', 'Group scenario': 'Skenario kelompok', 'Group A · Southeast Asia → Europe': 'Kelompok A · Asia Tenggara → Eropa', 'Group B · Asia → North America': 'Kelompok B · Asia → Amerika Utara', 'Group C · Southeast Asia → Australia': 'Kelompok C · Asia Tenggara → Australia', 'Regional / Domestic Operations': 'Operasional Regional / Domestik', 'Tracking Center': 'Pusat Pelacakan', 'New Shipment': 'Pengiriman Baru',
    'New shipment': 'Pengiriman baru',
    'Find a shipment by number and follow the latest events across all shipments.': 'Cari pengiriman berdasarkan nomor dan ikuti peristiwa terbaru dari semua pengiriman.',
    'Logistics carriers available for shipments': 'Kurir logistik yang tersedia untuk pengiriman',
    'Manage accounts and roles': 'Kelola akun dan peran',
    'Origin, destination and tracking points of recent shipments (Leaflet + OpenStreetMap).': 'Asal, tujuan, dan titik pelacakan pengiriman terbaru (Leaflet + OpenStreetMap).',
    'Origins, destinations and checkpoints with coordinates': 'Asal, tujuan, dan titik pemeriksaan beserta koordinat',
    'Status starts as CREATED and changes only through tracking events.': 'Status dimulai sebagai CREATED dan hanya berubah melalui tracking event.',
    'Who did what, when, and to which entity': 'Siapa melakukan apa, kapan, dan pada entitas mana',

    // Common
    'Search': 'Cari', 'Filter': 'Saring', 'Reset': 'Atur ulang', 'Clear': 'Bersihkan', 'Edit': 'Ubah', 'Delete': 'Hapus',
    'Save': 'Simpan', 'Cancel': 'Batal', 'View': 'Lihat', 'Open': 'Buka', 'Remove': 'Hapus', 'Update': 'Perbarui',
    'All': 'Semua', 'Status': 'Status', 'Type': 'Jenis', 'Name': 'Nama', 'Email': 'Email', 'Password': 'Kata sandi',
    'Role': 'Peran', 'Company': 'Perusahaan', 'Description': 'Deskripsi', 'Action': 'Aksi', 'Time': 'Waktu',
    'Actor': 'Pelaku', 'Entity': 'Entitas', 'Changes': 'Perubahan', 'IP': 'IP', 'Code': 'Kode', 'Contact': 'Kontak',
    'Mode': 'Moda', 'City': 'Kota', 'Country': 'Negara', 'Currency': 'Mata uang', 'Global': 'Global', 'Region': 'Wilayah', 'ISO country code': 'Kode negara ISO', 'Continent / region': 'Benua / wilayah', 'IANA timezone': 'Zona waktu IANA', 'Active': 'Aktif', 'Severity': 'Tingkat keparahan',
    'All roles': 'Semua peran', 'Select…': 'Pilih…', '— custom / none —': '— kustom / tidak ada —',
    '← Back': '← Kembali', '+ Add item': '+ Tambah barang', '+ New Shipment': '+ Pengiriman Baru',
    '« Prev': '« Sebelumnya', 'Next »': 'Berikutnya »',

    // Auth
    'Sign in': 'Masuk', 'Remember me': 'Ingat saya', 'No account?': 'Belum punya akun?',
    'Register as customer': 'Daftar sebagai customer', 'Demo accounts': 'Akun demo', 'Create customer account': 'Buat akun customer',
    'Company (optional)': 'Perusahaan (opsional)', 'Password (min 8 characters)': 'Kata sandi (min. 8 karakter)',
    'Confirm password': 'Konfirmasi kata sandi', 'Register': 'Daftar', 'Already registered?': 'Sudah punya akun?',
    'Global shipment visibility': 'Visibilitas pengiriman global', '& tracking platform': '& platform pelacakan',
    'Follow every shipment from origin to destination, spot delays early and resolve exceptions before customers notice.': 'Ikuti setiap pengiriman dari asal hingga tujuan, deteksi keterlambatan lebih awal, dan selesaikan pengecualian sebelum customer menyadarinya.',

    // Dashboard
    'Total Shipments': 'Total Pengiriman', 'all time': 'sepanjang waktu', 'In Transit': 'In Transit', 'Delivered': 'Delivered',
    'Delayed': 'Terlambat', 'Open Exceptions': 'Pengecualian Terbuka', 'On-time Delivery Rate': 'Tingkat Ketepatan Waktu',
    'Shipments by Status': 'Pengiriman per Status', 'Shipments by Carrier': 'Pengiriman per Kurir', 'top 5': '5 teratas',
    'Delay & Exception Rate': 'Tingkat Keterlambatan & Pengecualian', 'last 8 weeks': '8 minggu terakhir',
    'Priority Follow-up': 'Tindak Lanjut Prioritas', 'active delayed shipments · longest delay first': 'pengiriman aktif yang terlambat · keterlambatan terlama dahulu',
    'No delayed shipments right now.': 'Tidak ada pengiriman terlambat saat ini.', 'Shipment': 'Pengiriman', 'Route': 'Rute',
    'Carrier': 'Kurir', 'Delay': 'Keterlambatan', 'Exception': 'Pengecualian', 'Live Shipment Map': 'Peta Pengiriman Langsung',
    'active routes': 'rute aktif', 'Origin': 'Asal', 'Destination': 'Tujuan', 'Current': 'Posisi saat ini',

    // Shipments
    'Shipment / reference no.': 'Pengiriman / no. referensi', 'Expected arrival from': 'Perkiraan tiba dari', 'to': 'sampai',
    'More filters': 'Filter lainnya', 'Delayed only': 'Hanya yang terlambat', 'On time only': 'Hanya yang tepat waktu', 'No shipments match your filters.': 'Tidak ada pengiriman yang cocok dengan filter.',
    'on time': 'tepat waktu', 'CT-2611-…': 'CT-2611-…', 'Customer': 'Customer', 'Cargo type': 'Jenis barang',
    'Weight (kg)': 'Berat (kg)', 'Volume (CBM)': 'Volume (CBM)', 'Expected departure': 'Perkiraan berangkat',
    'Expected arrival': 'Perkiraan tiba', 'Estimated arrival (ETA)': 'Estimasi tiba (ETA)',
    'Leave empty to use the expected arrival. A later ETA triggers the delay rule.': 'Kosongkan untuk memakai perkiraan tiba. ETA yang lebih lambat memicu aturan keterlambatan.',
    'Cargo items': 'Barang kiriman', 'Qty': 'Jml', 'Remove ': 'Hapus', 'Save changes': 'Simpan perubahan', 'Create shipment': 'Buat pengiriman',
    'Transport mode': 'Moda transportasi', 'Transport': 'Transportasi', 'Shipment details': 'Detail pengiriman', 'Cargo': 'Barang',
    'Estimated arrival': 'Estimasi tiba', 'Actual arrival': 'Waktu tiba aktual', 'On time': 'Tepat waktu',
    'Current location': 'Lokasi saat ini', 'Weather there': 'Cuaca di sana', 'Loading…': 'Memuat…', 'Delay calculation:': 'Perhitungan keterlambatan:',
    'Weight': 'Berat', 'Route map': 'Peta rute', 'No exceptions reported.': 'Belum ada pengecualian.',
    'Tracking timeline': 'Linimasa pelacakan', 'No events yet.': 'Belum ada event.', 'Add tracking event': 'Tambah tracking event',
    'Event / new status': 'Event / status baru', 'Only valid next steps are listed; the server validates the transition.': 'Hanya langkah berikutnya yang valid ditampilkan; server memvalidasi transisinya.',
    'Occurred at': 'Terjadi pada', 'Location (master data)': 'Lokasi (data master)', 'Place name': 'Nama tempat',
    'New ETA (optional)': 'ETA baru (opsional)', 'Add event': 'Tambah event', 'Report exception': 'Laporkan pengecualian',

    // Tracking
    'Shipment number': 'Nomor pengiriman', 'Track': 'Lacak', 'Search results': 'Hasil pencarian', 'ETA': 'ETA',
    'Open timeline': 'Buka linimasa', 'Latest tracking events': 'Tracking event terbaru', 'newest first': 'terbaru dahulu',
    'No tracking events yet.': 'Belum ada tracking event.', 'Event': 'Event', 'Location': 'Lokasi', 'EXCEPTION': 'EXCEPTION',
    'e.g. CT-2611-0412': 'mis. CT-2611-0412',

    // Map
    'All (except cancelled)': 'Semua (kecuali dibatalkan)', 'Current position': 'Posisi saat ini',

    // Exceptions
    'Resolution note (optional)': 'Catatan penyelesaian (opsional)', 'No exceptions found.': 'Pengecualian tidak ditemukan.',
    'Detected': 'Terdeteksi', 'Resolved': 'Selesai', 'Time to resolve': 'Waktu penyelesaian',

    // Carriers / locations / users
    'No carriers found.': 'Kurir tidak ditemukan.', 'Search name or code': 'Cari nama atau kode', 'Code (unique)': 'Kode (unik)',
    'Contact email': 'Email kontak', 'No locations found.': 'Lokasi tidak ditemukan.', 'Lat, Lng': 'Lat, Lng',
    'Look up coordinates (geocoding API)': 'Cari koordinat (API geocoding)', 'Latitude': 'Lintang', 'Longitude': 'Bujur',
    'Search name, city or country': 'Cari nama, kota, atau negara', 'Search name or email': 'Cari nama atau email',
    '(leave blank to keep)': '(kosongkan jika tidak diubah)',

    // Notifications & audit
    'Mark all as read': 'Tandai semua sudah dibaca', 'You have no notifications.': 'Anda belum punya notifikasi.',
    'Mark read': 'Tandai dibaca', 'No audit entries.': 'Belum ada catatan audit.', 'Action starts with': 'Aksi diawali dengan',

    // Flash messages
    'All notifications marked as read.': 'Semua notifikasi ditandai sudah dibaca.', 'Carrier created.': 'Kurir dibuat.',
    'Carrier deleted.': 'Kurir dihapus.', 'Carrier updated.': 'Kurir diperbarui.', 'Exception reported.': 'Pengecualian dilaporkan.',
    'Exception updated.': 'Pengecualian diperbarui.', 'Location created.': 'Lokasi dibuat.', 'Location deleted.': 'Lokasi dihapus.',
    'Location updated.': 'Lokasi diperbarui.', 'Shipment deleted.': 'Pengiriman dihapus.', 'Shipment updated.': 'Pengiriman diperbarui.',
    'Tracking event added.': 'Tracking event ditambahkan.', 'User created.': 'Pengguna dibuat.', 'User deleted.': 'Pengguna dihapus.',
    'User updated.': 'Pengguna diperbarui.',
    'These credentials do not match our records.': 'Email atau kata sandi tidak cocok.',

    // Landing page
    'Know where every shipment is,': 'Ketahui di mana setiap pengiriman berada,', 'and when it will really arrive.': 'dan kapan akan benar-benar tiba.',
    'CargoTrace gives logistics teams and their customers a live timeline, a route map and automatic delay detection, so exceptions get resolved before anyone has to ask.': 'CargoTrace memberi tim logistik dan customer mereka linimasa langsung, peta rute, dan deteksi keterlambatan otomatis, sehingga pengecualian terselesaikan sebelum ada yang bertanya.',
    'Try the demo': 'Coba demo', 'Everything needed to follow a shipment': 'Semua yang dibutuhkan untuk memantau pengiriman',
    'Shipment lifecycle': 'Siklus hidup pengiriman', 'Timeline & map': 'Linimasa & peta', 'Delay detection': 'Deteksi keterlambatan',
    'Exception management': 'Manajemen pengecualian', 'Operations dashboard': 'Dasbor operasional', 'REST API': 'REST API',
    'Created → Booked → Picked up → In transit → Delivered, with every status change validated on the server.': 'Created → Booked → Picked up → In transit → Delivered, dengan setiap perubahan status divalidasi di server.',
    'A chronological history of events and a Leaflet / OpenStreetMap route with origin, destination and tracking points.': 'Riwayat event berurutan waktu dan rute Leaflet / OpenStreetMap dengan titik asal, tujuan, dan pelacakan.',
    'ETA is compared with the expected arrival. Delays are classified LOW, MEDIUM or HIGH with the reason and values shown.': 'ETA dibandingkan dengan perkiraan tiba. Keterlambatan digolongkan LOW, MEDIUM, atau HIGH lengkap dengan alasan dan nilainya.',
    'Customs holds, weather delays, port congestion and more, tracked from OPEN to RESOLVED with timestamps.': 'Penahanan bea cukai, keterlambatan cuaca, kepadatan pelabuhan, dan lainnya, dilacak dari OPEN hingga RESOLVED beserta waktunya.',
    'Totals, in transit, delayed, open exceptions, on-time rate, charts by status and carrier, and a priority follow-up list.': 'Total, in transit, terlambat, pengecualian terbuka, tingkat ketepatan waktu, grafik per status dan kurir, serta daftar tindak lanjut prioritas.',
    'Token-secured JSON API with validation, pagination and consistent errors, plus a ready-made Postman collection.': 'API JSON dengan token, validasi, paginasi, dan format error konsisten, plus koleksi Postman siap pakai.',
    'Built for three kinds of users': 'Dibuat untuk tiga jenis pengguna', 'Administrator': 'Administrator', 'Logistics operator': 'Operator logistik',
    'Customer ': 'Customer',
    'Manages users, carriers and locations, sees every shipment and the audit log.': 'Mengelola pengguna, kurir, dan lokasi, serta melihat semua pengiriman dan log audit.',
    'Creates shipments, adds tracking events and manages exceptions.': 'Membuat pengiriman, menambah tracking event, dan mengelola pengecualian.',
    'Sees only their own shipments: status, ETA, timeline, route and notifications.': 'Hanya melihat pengiriman miliknya: status, ETA, linimasa, rute, dan notifikasi.',
    'Engineering you can inspect': 'Rekayasa yang bisa diperiksa',
    'Laravel 12 with a service layer, MySQL, policies and form requests for authorization and validation, Sanctum tokens, automated PHPUnit tests, an English README, ERD and API documentation. Source code is available on GitHub.': 'Laravel 12 dengan service layer, MySQL, policy dan form request untuk otorisasi dan validasi, token Sanctum, tes otomatis PHPUnit, README berbahasa Inggris, ERD, dan dokumentasi API. Kode sumber tersedia di GitHub.',
    'Features': 'Fitur', 'Roles': 'Peran', 'Tech': 'Teknologi',
    'CargoTrace · Web Programming 2 final project': 'CargoTrace · Proyek akhir Web Programming 2',
    'Built with Laravel · Leaflet · OpenStreetMap · Chart.js · Open-Meteo': 'Dibangun dengan Laravel · Leaflet · OpenStreetMap · Chart.js · Open-Meteo'
  };
  // "Customer" appears both as a role label and a form label; keep it as-is in both languages.
  delete DICT['Customer '];
  delete DICT['Remove '];

  // Patterns for strings that contain numbers or data.
  var PATTERNS = [
    [/^(\d+) shipments found$/, '$1 pengiriman ditemukan'],
    [/^(\d+) exceptions · open and investigating first$/, '$1 pengecualian · yang terbuka dan diselidiki dahulu'],
    [/^(\d+) events$/, '$1 event'],
    [/^(\d+) total$/, '$1 total'],
    [/^(\d+) found$/, '$1 ditemukan'],
    [/^Edit (CT-[\w-]+)$/, 'Ubah $1'],
    [/^Shipment (CT-[\w-]+) created\.$/, 'Pengiriman $1 dibuat.'],
    [/^([\d.,]+)% of total$/, '$1% dari total'],
    [/^([\d.,]+)% delay rate$/, '$1% tingkat keterlambatan'],
    [/^(\d+) high severity$/, '$1 tingkat tinggi'],
    [/^avg delay ([\d.,]+) h$/, 'rata-rata keterlambatan $1 jam'],
    [/^Live figures from the database · delay bands: (.*)$/, 'Data langsung dari database · batas keterlambatan: $1'],
    [/^Showing (\d+) to (\d+) of (\d+) results$/, 'Menampilkan $1–$2 dari $3 hasil'],
    [/^No shipment matches “(.*)”\.?$/, 'Tidak ada pengiriman yang cocok dengan “$1”.']
  ];

  var originals = new WeakMap();
  var current = 'en';

  function translate(text) {
    var core = text.replace(/\s+/g, ' ').trim();
    if (!core) return null;
    if (Object.prototype.hasOwnProperty.call(DICT, core)) return DICT[core];
    for (var i = 0; i < PATTERNS.length; i++) {
      if (PATTERNS[i][0].test(core)) return core.replace(PATTERNS[i][0], PATTERNS[i][1]);
    }
    return null;
  }

  function applyText(node) {
    var orig = originals.has(node) ? originals.get(node) : node.nodeValue;
    if (current === 'en') {
      if (originals.has(node)) node.nodeValue = originals.get(node);
      return;
    }
    var t = translate(orig);
    if (t === null) return;
    originals.set(node, orig);
    var lead = orig.match(/^\s*/)[0], trail = orig.match(/\s*$/)[0];
    node.nodeValue = lead + t + trail;
  }

  var ATTRS = ['placeholder', 'title', 'aria-label'];
  function applyAttrs(el) {
    ATTRS.forEach(function (a) {
      if (!el.hasAttribute || !el.hasAttribute(a)) return;
      var key = 'data-i18n-' + a;
      var orig = el.hasAttribute(key) ? el.getAttribute(key) : el.getAttribute(a);
      if (current === 'en') {
        if (el.hasAttribute(key)) el.setAttribute(a, el.getAttribute(key));
        return;
      }
      var t = translate(orig);
      if (t === null) return;
      el.setAttribute(key, orig);
      el.setAttribute(a, t);
    });
  }

  function walk(root) {
    if (root.nodeType === 3) { applyText(root); return; }
    if (root.nodeType !== 1) return;
    var tag = root.tagName;
    if (tag === 'SCRIPT' || tag === 'STYLE' || tag === 'CANVAS' || root.hasAttribute('data-no-i18n')) return;
    applyAttrs(root);
    for (var c = root.firstChild; c; c = c.nextSibling) walk(c);
  }

  function translateTitle() {
    var parts = document.title.split(' · ');
    if (!document.documentElement.hasAttribute('data-title-en')) document.documentElement.setAttribute('data-title-en', document.title);
    var en = document.documentElement.getAttribute('data-title-en').split(' · ');
    document.title = (current === 'en' ? en : en.map(function (p) { return DICT[p] || p; })).join(' · ');
    void parts;
  }

  function setLang(lang) {
    current = lang === 'id' ? 'id' : 'en';
    try { localStorage.setItem(KEY, current); } catch (e) { /* storage may be blocked */ }
    document.documentElement.setAttribute('lang', current);
    walk(document.body);
    translateTitle();
    renderToggle();
  }

  var toggle;
  function renderToggle() {
    if (!toggle) {
      toggle = document.createElement('button');
      toggle.type = 'button';
      toggle.setAttribute('data-no-i18n', '');
      toggle.setAttribute('aria-label', 'Language / Bahasa');
      // Inside the app the button lives in the sidebar, under the user block; elsewhere it floats bottom-right.
      var slot = document.getElementById('lang-slot');
      var base = 'display:flex;gap:0;padding:0;border:1px solid #2f6b4f;border-radius:999px;overflow:hidden;font:600 12px/1 system-ui,sans-serif;cursor:pointer;background:#fff;';
      toggle.style.cssText = slot ? base : base + 'position:fixed;right:14px;bottom:14px;z-index:9999;box-shadow:0 2px 8px rgba(0,0,0,.15)';
      toggle.addEventListener('click', function () { setLang(current === 'en' ? 'id' : 'en'); });
      (slot || document.body).appendChild(toggle);
    }
    function seg(label, on) {
      return '<span style="padding:8px 12px;' + (on ? 'background:#2f6b4f;color:#fff' : 'color:#2f6b4f') + '">' + label + '</span>';
    }
    toggle.innerHTML = seg('EN', current === 'en') + seg('ID', current === 'id');
  }

  function init() {
    var saved = 'en';
    try { saved = localStorage.getItem(KEY) || 'en'; } catch (e) { /* ignore */ }
    renderToggle();
    setLang(saved);

    // Translate content that other scripts insert later (e.g. weather, map popups are excluded).
    if (window.MutationObserver) {
      new MutationObserver(function (muts) {
        if (current !== 'id') return;
        muts.forEach(function (m) { m.addedNodes.forEach(function (n) { if (n !== toggle) walk(n); }); });
      }).observe(document.body, { childList: true, subtree: true });
    }
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
