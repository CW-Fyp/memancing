/* Memancing — app.js
 * Tab 1 Cari: jana pautan carian Google / Maps / TikTok / YouTube
 * Tab 2 Kira Kos: jumlah kos ÷ bilangan orang
 * Tab 3 Rekod: simpan trip dalam localStorage (dalam telefon sahaja)
 */
(function () {
  'use strict';

  var KUNCI = 'memancing.rekod.v1';
  var KUNCI_PILIHAN = 'memancing.pilihan.v1';

  var JENIS = {
    kelong: { nama: 'Kelong', cari: 'kelong memancing', ikon: '🏠' },
    rakit:  { nama: 'Rumah Rakit', cari: 'rumah rakit memancing', ikon: '🛖' },
    bot:    { nama: 'Bot', cari: 'sewa bot memancing', ikon: '🚤' },
    pulau:  { nama: 'Pulau', cari: 'trip memancing pulau', ikon: '🏝️' }
  };

  var $ = function (id) { return document.getElementById(id); };
  var $$ = function (sel) { return Array.prototype.slice.call(document.querySelectorAll(sel)); };

  // ---------- Storan selamat ----------
  function baca(kunci, lalai) {
    try {
      var v = localStorage.getItem(kunci);
      return v ? JSON.parse(v) : lalai;
    } catch (e) { return lalai; }
  }
  function tulis(kunci, nilai) {
    try { localStorage.setItem(kunci, JSON.stringify(nilai)); return true; }
    catch (e) { toast('Gagal simpan dalam telefon'); return false; }
  }

  // ---------- Util ----------
  function rm(n, dp) {
    n = Number(n) || 0;
    return 'RM ' + n.toLocaleString('ms-MY', { minimumFractionDigits: dp, maximumFractionDigits: dp });
  }
  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  function hariIni() {
    var d = new Date();
    d.setMinutes(d.getMinutes() - d.getTimezoneOffset());
    return d.toISOString().slice(0, 10);
  }
  function tarikhCantik(iso) {
    if (!iso) return '';
    var p = iso.split('-');
    var bulan = ['Jan','Feb','Mac','Apr','Mei','Jun','Jul','Ogo','Sep','Okt','Nov','Dis'];
    return Number(p[2]) + ' ' + bulan[Number(p[1]) - 1] + ' ' + p[0];
  }
  var toastTimer;
  function toast(msg) {
    var t = $('toast');
    t.textContent = msg;
    t.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { t.classList.remove('show'); }, 2200);
  }

  // ---------- Tab ----------
  function bukaTab(nama) {
    $$('.tab').forEach(function (s) {
      var aktif = s.id === 'tab-' + nama;
      s.hidden = !aktif;
      s.classList.toggle('active', aktif);
    });
    $$('.bottomnav button').forEach(function (b) {
      var aktif = b.dataset.tab === nama;
      b.classList.toggle('active', aktif);
      b.setAttribute('aria-selected', aktif ? 'true' : 'false');
    });
    window.scrollTo(0, 0);
  }
  $$('.bottomnav button').forEach(function (b) {
    b.addEventListener('click', function () { bukaTab(b.dataset.tab); });
  });

  // ================= TAB 1: CARI =================
  var pilihan = baca(KUNCI_PILIHAN, { orang: 5, jenis: '', negeri: '', kawasan: '' });
  var kataManual = false;

  function simpanPilihan() { tulis(KUNCI_PILIHAN, pilihan); }

  function setOrang(n) {
    n = Math.max(1, Math.min(100, Math.round(Number(n) || 1)));
    pilihan.orang = n;
    $('orang').textContent = n;
    $$('#orangCepat .chip').forEach(function (c) { c.classList.toggle('on', Number(c.dataset.n) === n); });
    $('kOrang').value = n;
    kiraKos();
    kemaskiniCarian();
  }

  $$('.step').forEach(function (b) {
    b.addEventListener('click', function () { setOrang(pilihan.orang + Number(b.dataset.step)); });
  });
  $$('#orangCepat .chip').forEach(function (c) {
    c.addEventListener('click', function () { setOrang(c.dataset.n); });
  });
  $$('#jenisPilih .opt').forEach(function (b) {
    b.addEventListener('click', function () {
      pilihan.jenis = b.dataset.jenis;
      kataManual = false;
      paparPilihan();
    });
  });
  $$('#negeriPilih .chip').forEach(function (c) {
    c.addEventListener('click', function () {
      pilihan.negeri = c.dataset.negeri;
      kataManual = false;
      paparPilihan();
    });
  });
  $('kawasan').addEventListener('input', function () {
    pilihan.kawasan = this.value.trim();
    kataManual = false;
    kemaskiniCarian();
  });
  $('kataCarian').addEventListener('input', function () {
    kataManual = true;
    kemaskiniPautan();
  });

  function paparPilihan() {
    $$('#jenisPilih .opt').forEach(function (b) { b.classList.toggle('on', b.dataset.jenis === pilihan.jenis); });
    $$('#negeriPilih .chip').forEach(function (c) { c.classList.toggle('on', c.dataset.negeri === pilihan.negeri); });
    kemaskiniCarian();
  }

  function lokasi() {
    return [pilihan.kawasan, pilihan.negeri].filter(Boolean).join(' ');
  }

  function kemaskiniCarian() {
    simpanPilihan();
    paparTempat();
    if (!kataManual) {
      var j = JENIS[pilihan.jenis];
      var kata = j ? [j.cari, lokasi(), pilihan.orang + ' orang', 'harga'].filter(Boolean).join(' ') : '';
      $('kataCarian').value = kata;
    }
    kemaskiniPautan();
  }

  function kemaskiniPautan() {
    var kata = $('kataCarian').value.trim();
    var j = JENIS[pilihan.jenis];
    var siap = kata.length > 0;
    // Maps/TikTok/YouTube: tanpa "N orang harga" (carian pendek beri hasil lebih banyak)
    var kataPendek = kataManual ? kata : (j ? [j.cari, lokasi()].filter(Boolean).join(' ') : kata);
    var q = encodeURIComponent(kata);
    var qp = encodeURIComponent(kataPendek);
    var pautan = {
      cGoogle: 'https://www.google.com/search?q=' + q,
      cMaps: 'https://www.google.com/maps/search/?api=1&query=' + qp,
      cTiktok: 'https://www.tiktok.com/search?q=' + qp,
      cYoutube: 'https://www.youtube.com/results?search_query=' + qp
    };
    Object.keys(pautan).forEach(function (id) {
      var a = $(id);
      if (siap) { a.href = pautan[id]; a.classList.remove('off'); a.removeAttribute('aria-disabled'); }
      else { a.removeAttribute('href'); a.classList.add('off'); a.setAttribute('aria-disabled', 'true'); }
    });
    var hint;
    if (!pilihan.jenis && !pilihan.negeri) hint = 'Pilih jenis tempat dan negeri dahulu.';
    else if (!pilihan.jenis) hint = 'Pilih jenis tempat (kelong, rakit, bot atau pulau).';
    else if (!pilihan.negeri) hint = 'Pilih negeri supaya carian lebih tepat.';
    else hint = 'Tekan butang di bawah. Kata carian boleh diubah sendiri.';
    $('cariHint').textContent = hint;
  }

  // ---------- Direktori tempat (data/tempat.js) ----------
  function telIntl(no) {
    var d = String(no).replace(/\D/g, '');
    if (d.indexOf('60') === 0) return d;
    if (d.charAt(0) === '0') return '6' + d;
    return d;
  }
  function paparTempat() {
    var semua = Array.isArray(window.TEMPAT) ? window.TEMPAT : [];
    var j = JENIS[pilihan.jenis];
    var info = $('tempatInfo');
    var kosong = $('tempatKosong');
    if (!j || !pilihan.negeri) {
      $('tempatTajuk').textContent = 'Tempat ditemui';
      info.textContent = 'Pilih jenis tempat dan negeri untuk lihat senarai tempat beserta nombor kontak.';
      $('tempatSenarai').innerHTML = '';
      kosong.hidden = true;
      return;
    }
    var hasil = semua.filter(function (t) { return t.jenis === pilihan.jenis && t.negeri === pilihan.negeri; })
      .sort(function (a, b) { return (b.tahun || 0) - (a.tahun || 0); });
    $('tempatTajuk').textContent = j.nama + ' di ' + pilihan.negeri + ' (' + hasil.length + ')';
    info.textContent = 'Disemak ' + tarikhCantik(window.DISEMAK) + '. Nombor diambil dari sumber awam. Tekan "Sumber" untuk semak, dan sahkan dengan pemilik sebelum bayar deposit.';
    kosong.hidden = hasil.length > 0;
    kosong.textContent = 'Tiada ' + j.nama.toLowerCase() + ' di ' + pilihan.negeri + ' ditemui semasa carian. Cuba butang Google / TikTok di atas.';
    $('tempatSenarai').innerHTML = hasil.map(function (t) {
      var tel = t.telefon || [];
      var lama = t.tahun && t.tahun < 2020;
      var btn = [];
      if (tel.length) {
        btn.push('<a class="call" href="tel:+' + telIntl(tel[0]) + '">📞 Call</a>');
        var mob = tel.filter(function (n) { return /^0?1/.test(String(n).replace(/\D/g, '')); })[0];
        if (mob) btn.push('<a class="wa" target="_blank" rel="noopener" href="https://wa.me/' + telIntl(mob) + '">💬 WhatsApp</a>');
      }
      (t.sumber || []).forEach(function (s) {
        btn.push('<a class="src" target="_blank" rel="noopener" href="' + esc(s.url) + '">🔗 ' + esc(s.label) + '</a>');
      });
      return '<li>' +
        '<div class="tp-nama">' + j.ikon + ' ' + esc(t.nama) + '</div>' +
        '<div class="tp-kaw">📍 ' + esc(t.kawasan) + '</div>' +
        (tel.length ? '<div class="tp-tel">☎️ ' + tel.map(function (n) { return '<span class="nw">' + esc(n) + '</span>'; }).join(' · ') + '</div>' : '<div class="tp-nota">☎️ Tiada nombor dalam sumber</div>') +
        (t.harga ? '<div class="tp-harga">💰 ' + esc(t.harga) + '</div>' : '') +
        (t.nota ? '<div class="tp-nota">' + esc(t.nota) + '</div>' : '') +
        (lama ? '<span class="tp-lama">Sumber ' + t.tahun + ': nombor mungkin dah tak aktif</span>' : '') +
        '<div class="tp-btn">' + btn.join('') + '</div>' +
        '</li>';
    }).join('');
  }

  $('keKira').addEventListener('click', function () {
    $('kOrang').value = pilihan.orang;
    kiraKos();
    bukaTab('kira');
  });

  // ================= TAB 2: KIRA KOS =================
  function jumlahKos() {
    return $$('.kos').reduce(function (s, el) { return s + (parseFloat(el.value) || 0); }, 0);
  }
  function kiraKos() {
    var n = Math.max(1, parseInt($('kOrang').value, 10) || 1);
    var jum = jumlahKos();
    $('kJumlah').textContent = rm(jum, 2);
    $('kSeorang').textContent = rm(jum / n, 2);
  }
  $$('#tab-kira input').forEach(function (el) { el.addEventListener('input', kiraKos); });

  $('kSimpan').addEventListener('click', function () {
    var jum = jumlahKos();
    if (jum <= 0) { toast('Masukkan kos dahulu'); return; }
    resetBorang();
    $('rOrang').value = Math.max(1, parseInt($('kOrang').value, 10) || 1);
    $('rKos').value = jum.toFixed(2);
    if (pilihan.jenis) $('rJenis').value = pilihan.jenis;
    if (pilihan.negeri) $('rNegeri').value = pilihan.negeri;
    if (pilihan.kawasan) $('rTempat').value = pilihan.kawasan;
    bukaTab('rekod');
    $('rTempat').focus();
    toast('Lengkapkan butiran & tekan Simpan');
  });

  // ================= TAB 3: REKOD =================
  var rekod = baca(KUNCI, []);
  if (!Array.isArray(rekod)) rekod = [];

  function resetBorang() {
    $('formRekod').reset();
    $('rId').value = '';
    $('rTarikh').value = hariIni();
    $('rOrang').value = pilihan.orang || 5;
    if (pilihan.jenis) $('rJenis').value = pilihan.jenis;
    if (pilihan.negeri) $('rNegeri').value = pilihan.negeri;
    $('formTajuk').textContent = 'Tambah rekod trip';
    $('rSimpan').textContent = 'Simpan';
    $('rBatal').hidden = true;
  }

  $('formRekod').addEventListener('submit', function (e) {
    e.preventDefault();
    var id = $('rId').value;
    var data = {
      id: id || String(Date.now()),
      tarikh: $('rTarikh').value || hariIni(),
      orang: Math.max(1, parseInt($('rOrang').value, 10) || 1),
      jenis: $('rJenis').value,
      negeri: $('rNegeri').value,
      tempat: $('rTempat').value.trim(),
      kos: Math.max(0, parseFloat($('rKos').value) || 0),
      ikan: $('rIkan').value.trim(),
      catatan: $('rCatatan').value.trim()
    };
    if (id) {
      rekod = rekod.map(function (r) { return r.id === id ? data : r; });
    } else {
      rekod.push(data);
    }
    if (tulis(KUNCI, rekod)) {
      toast(id ? 'Rekod dikemas kini' : 'Rekod disimpan');
      resetBorang();
      paparRekod();
    }
  });

  $('rBatal').addEventListener('click', resetBorang);

  function paparRekod() {
    var senarai = rekod.slice().sort(function (a, b) {
      return (b.tarikh || '').localeCompare(a.tarikh || '') || Number(b.id) - Number(a.id);
    });
    $('kosong').hidden = senarai.length > 0;
    $('senarai').innerHTML = senarai.map(function (r) {
      var j = JENIS[r.jenis] || { nama: r.jenis, ikon: '🎣' };
      var seorang = r.orang ? r.kos / r.orang : 0;
      return '<li data-id="' + esc(r.id) + '">' +
        '<div class="li-top"><b>' + j.ikon + ' ' + esc(r.tempat || j.nama) + '</b><span>' + esc(tarikhCantik(r.tarikh)) + '</span></div>' +
        '<div class="li-meta">' + esc(j.nama) + ' · ' + esc(r.negeri) + ' · ' + r.orang + ' orang · ' +
          rm(r.kos, 2) + ' (' + rm(seorang, 2) + '/orang)</div>' +
        (r.ikan ? '<div class="li-ikan">🐟 ' + esc(r.ikan) + '</div>' : '') +
        (r.catatan ? '<div class="li-cat">' + esc(r.catatan) + '</div>' : '') +
        '<div class="li-act"><button type="button" class="edit">✏️ Ubah</button>' +
        '<button type="button" class="del">🗑️ Padam</button></div>' +
        '</li>';
    }).join('');

    var jumBelanja = rekod.reduce(function (s, r) { return s + (Number(r.kos) || 0); }, 0);
    var jumOrang = rekod.reduce(function (s, r) { return s + (Number(r.orang) || 0); }, 0);
    $('sTrip').textContent = rekod.length;
    $('sBelanja').textContent = rm(jumBelanja, 0);
    $('sPurata').textContent = rm(jumOrang ? jumBelanja / jumOrang : 0, 0);
  }

  $('senarai').addEventListener('click', function (e) {
    var btn = e.target.closest('button');
    if (!btn) return;
    var id = btn.closest('li').dataset.id;
    var r = rekod.find(function (x) { return x.id === id; });
    if (!r) return;
    if (btn.classList.contains('del')) {
      if (!window.confirm('Padam rekod "' + (r.tempat || JENIS[r.jenis].nama) + '"?')) return;
      rekod = rekod.filter(function (x) { return x.id !== id; });
      tulis(KUNCI, rekod);
      if ($('rId').value === id) resetBorang();
      paparRekod();
      toast('Rekod dipadam');
    } else if (btn.classList.contains('edit')) {
      $('rId').value = r.id;
      $('rTarikh').value = r.tarikh;
      $('rOrang').value = r.orang;
      $('rJenis').value = r.jenis;
      $('rNegeri').value = r.negeri;
      $('rTempat').value = r.tempat;
      $('rKos').value = r.kos;
      $('rIkan').value = r.ikan;
      $('rCatatan').value = r.catatan;
      $('formTajuk').textContent = 'Ubah rekod trip';
      $('rSimpan').textContent = 'Kemas kini';
      $('rBatal').hidden = false;
      $('formRekod').scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
  });

  // ---------- Mula ----------
  $('kawasan').value = pilihan.kawasan || '';
  setOrang(pilihan.orang || 5);
  paparPilihan();
  resetBorang();
  paparRekod();
  kiraKos();

  // ---------- PWA ----------
  if ('serviceWorker' in navigator && location.protocol !== 'file:') {
    window.addEventListener('load', function () {
      navigator.serviceWorker.register('sw.js').catch(function () {});
    });
  }
})();
